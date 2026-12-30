<?php

namespace App\Services;

use App\Models\CallQualityAnalysis;
use App\Models\CallRecording;
use App\Models\FinanceBank;
use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AiCallAnalysisService
{
    public const DEFAULT_QUALITY_PROMPT = <<<'PROMPT'
You are a Bank Vehicle Loan Call Quality Analyst.
Analyze the following telecalling conversation transcript (which may be in Tamil, English, or Tanglish).
A call is a QUALITY CALL (is_quality_call = true) if the customer shows genuine interest in a vehicle/car loan:
- Asks about loan eligibility, finance/bank options, or interest rates
- Agrees to share KYC/loan documents (Aadhaar, PAN, bank statements, RC)
- Gives a specific follow-up callback date/time or asks for a quote/callback
A call is NOT a quality call (is_quality_call = false) if it is wrong number, not interested, immediate hangup, or busy/no response.

Respond ONLY in valid JSON with keys:
- is_quality_call (boolean)
- quality_score (integer 0 to 100)
- summary (concise 1-2 sentence summary of what the customer asked or agreed to)
- recommended_action (short next follow-up step for tomorrow, e.g. "Collect Aadhaar/PAN & share TVS Finance quote")
PROMPT;

    public static function parseDurationSeconds(?string $duration): int
    {
        $raw = trim((string) $duration);
        if ($raw === '') {
            return 0;
        }

        if (is_numeric($raw)) {
            return max(0, (int) $raw);
        }

        $parts = array_map('intval', explode(':', $raw));
        if (count($parts) === 2) {
            return ($parts[0] * 60) + $parts[1];
        }
        if (count($parts) === 3) {
            return ($parts[0] * 3600) + ($parts[1] * 60) + $parts[2];
        }

        return 0;
    }

    public function resolveApiKey(): string
    {
        $settings = GeneralSetting::getSettings();
        $key = trim((string) ($settings->openai_api_key ?? ''));
        if ($key !== '') {
            return $key;
        }

        return trim((string) config('services.openai.api_key', env('OPENAI_API_KEY', '')));
    }

    public function analyzeRecording(CallRecording $recording, bool $force = false): CallQualityAnalysis
    {
        $settings = GeneralSetting::getSettings();
        $durationSec = self::parseDurationSeconds($recording->duration);
        $minDuration = max(0, (int) ($settings->ai_min_call_duration ?? 15));

        $analysis = CallQualityAnalysis::firstOrNew([
            'call_recording_id' => $recording->call_id,
        ]);

        if (!$force && in_array($analysis->status, [CallQualityAnalysis::STATUS_COMPLETED, CallQualityAnalysis::STATUS_SKIPPED], true)) {
            return $analysis;
        }

        $analysis->fill([
            'user_id'          => $recording->created_by,
            'lead_id'          => $recording->lead_id,
            'dealer_id'        => $recording->dealer_id,
            'customer_id'      => $recording->customer_id,
            'duration_seconds' => $durationSec,
        ]);

        if ($minDuration > 0 && $durationSec > 0 && $durationSec < $minDuration) {
            $analysis->fill([
                'status'             => CallQualityAnalysis::STATUS_SKIPPED,
                'is_quality_call'    => false,
                'quality_score'      => 0,
                'ai_summary'         => "Skipped: call duration ({$durationSec}s) is below minimum threshold ({$minDuration}s).",
                'recommended_action' => null,
                'error_message'      => null,
                'analyzed_at'        => now(),
            ])->save();

            return $analysis;
        }

        $apiKey = $this->resolveApiKey();
        if ($apiKey === '') {
            $analysis->fill([
                'status'        => CallQualityAnalysis::STATUS_FAILED,
                'error_message' => 'OpenAI API key is not configured in General Settings.',
            ])->save();

            return $analysis;
        }

        $relativePath = ltrim(str_replace('\\', '/', (string) $recording->recording_file), '/');
        $fullPath = public_path($relativePath);
        if ($relativePath === '' || !is_file($fullPath)) {
            $analysis->fill([
                'status'        => CallQualityAnalysis::STATUS_FAILED,
                'error_message' => 'Audio file missing on disk.',
            ])->save();

            return $analysis;
        }

        try {
            // Step 1: Transcribe audio via OpenAI Whisper
            $transcribeResp = Http::withToken($apiKey)
                ->timeout(60)
                ->attach('file', file_get_contents($fullPath), basename($fullPath))
                ->post('https://api.openai.com/v1/audio/transcriptions', [
                    'model' => 'whisper-1',
                ]);

            if (!$transcribeResp->successful()) {
                throw new \RuntimeException('Transcription failed: HTTP ' . $transcribeResp->status() . ' - ' . $transcribeResp->body());
            }

            $transcript = trim((string) $transcribeResp->json('text', ''));
            if ($transcript === '') {
                $analysis->fill([
                    'status'             => CallQualityAnalysis::STATUS_SKIPPED,
                    'is_quality_call'    => false,
                    'quality_score'      => 0,
                    'transcript'         => '',
                    'ai_summary'         => 'No clear speech detected in recording.',
                    'recommended_action' => null,
                    'error_message'      => null,
                    'analyzed_at'        => now(),
                ])->save();

                return $analysis;
            }

            // Step 2: Evaluate quality criteria using ChatGPT model
            $systemPrompt = trim((string) ($settings->ai_quality_prompt ?? '')) ?: self::DEFAULT_QUALITY_PROMPT;
            if (Schema::hasTable('finance_banks')) {
                $activeBanks = FinanceBank::active()->orderBy('name')->pluck('name')->filter()->values();
                if ($activeBanks->isNotEmpty()) {
                    $systemPrompt .= "\n\nActive Partner Finance / Banks in CRM: " . $activeBanks->implode(', ');
                }
            }
            if (!empty($recording->dealer_id)) {
                $dealerName = $recording->dealer?->name ?? 'Car Dealer';
                $systemPrompt .= "\n\nCall Context: This call is with a Car Dealer ({$dealerName}). Check if the dealer has new/used car loan enquiries or customer cases to refer.";
            }
            $systemPrompt .= "\n\nClassify into 3 tiers via JSON key `quality_tier`:\n"
                . "- \"quality\": Clear interest in car loan/finance, asks about rates/banks/documents, commits documents/callback, or dealer offers leads.\n"
                . "- \"medium\": Partial/mixed engagement, asks to send details on WhatsApp or call back later without firm commitment or rejection.\n"
                . "- \"failed\": Wrong number, not interested, already bought with cash, immediate hangup, or unrelated talk.\n"
                . "Always include `quality_tier` (\"quality\"|\"medium\"|\"failed\"), `is_quality_call` (true only when quality_tier is \"quality\"), `quality_score` (0-100), `summary`, and `recommended_action`.";
            $model = trim((string) ($settings->openai_model ?? '')) ?: 'gpt-4o-mini';

            $chatResp = Http::withToken($apiKey)
                ->timeout(45)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model'           => $model,
                    'temperature'     => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages'        => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => "Transcript:\n" . $transcript],
                    ],
                ]);

            if (!$chatResp->successful()) {
                throw new \RuntimeException('Quality analysis failed: HTTP ' . $chatResp->status() . ' - ' . $chatResp->body());
            }

            $rawContent = (string) $chatResp->json('choices.0.message.content', '{}');
            $parsed = json_decode($rawContent, true) ?: [];
            $score = max(0, min(100, (int) ($parsed['quality_score'] ?? 0)));
            $rawTier = strtolower(trim((string) ($parsed['quality_tier'] ?? '')));
            if (!in_array($rawTier, [CallQualityAnalysis::TIER_QUALITY, CallQualityAnalysis::TIER_MEDIUM, CallQualityAnalysis::TIER_FAILED], true)) {
                if (!empty($parsed['is_quality_call']) || $score >= 70) {
                    $rawTier = CallQualityAnalysis::TIER_QUALITY;
                } elseif ($score >= 40) {
                    $rawTier = CallQualityAnalysis::TIER_MEDIUM;
                } else {
                    $rawTier = CallQualityAnalysis::TIER_FAILED;
                }
            }

            $analysis->fill([
                'status'             => CallQualityAnalysis::STATUS_COMPLETED,
                'is_quality_call'    => $rawTier === CallQualityAnalysis::TIER_QUALITY,
                'quality_tier'       => $rawTier,
                'quality_score'      => $score,
                'transcript'         => $transcript,
                'ai_summary'         => trim((string) ($parsed['summary'] ?? '')),
                'recommended_action' => trim((string) ($parsed['recommended_action'] ?? '')),
                'error_message'      => null,
                'analyzed_at'        => now(),
            ])->save();

            return $analysis;
        } catch (\Throwable $e) {
            Log::warning('AI Call Quality analysis error for recording #' . $recording->call_id . ': ' . $e->getMessage());
            $analysis->fill([
                'status'        => CallQualityAnalysis::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ])->save();

            return $analysis;
        }
    }

    public function analyzePendingBatch(int $limit = 50, ?string $date = null): array
    {
        $settings = GeneralSetting::getSettings();
        if (isset($settings->ai_quality_enabled) && !$settings->ai_quality_enabled) {
            return ['enabled' => false, 'processed' => 0, 'quality' => 0, 'skipped' => 0, 'failed' => 0];
        }

        $recordings = CallRecording::query()
            ->when($date, fn ($q) => $q->whereDate('created_at', $date))
            ->whereDoesntHave('qualityAnalysis', function ($q) {
                $q->whereIn('status', [CallQualityAnalysis::STATUS_COMPLETED, CallQualityAnalysis::STATUS_SKIPPED]);
            })
            ->orderBy('call_id', 'desc')
            ->limit($limit)
            ->get();

        $summary = ['enabled' => true, 'processed' => 0, 'quality' => 0, 'skipped' => 0, 'failed' => 0];

        foreach ($recordings as $rec) {
            $res = $this->analyzeRecording($rec);
            $summary['processed']++;
            if ($res->status === CallQualityAnalysis::STATUS_COMPLETED && $res->is_quality_call) {
                $summary['quality']++;
            } elseif ($res->status === CallQualityAnalysis::STATUS_SKIPPED) {
                $summary['skipped']++;
            } elseif ($res->status === CallQualityAnalysis::STATUS_FAILED) {
                $summary['failed']++;
            }
        }

        return $summary;
    }
}
