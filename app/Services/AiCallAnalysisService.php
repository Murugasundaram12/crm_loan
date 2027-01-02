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

    public const DEFAULT_DEALER_QUALITY_PROMPT = <<<'PROMPT'
You are a B2B Car Dealer Loan Call Quality Analyst for Shri Agalyadevi Associates.
Analyze the following telecalling conversation transcript between our staff and a Car Showroom / Used Car Dealer (in Tamil, English, or Tanglish).

Context / Dealer Offer Pitch:
- 90% to 100% used car finance, interest starting 70 paise, processing/doc charges 0.5% to 1%.
- 19+ partner banks/NBFCs (TVS Credit, M&M Finance, HDFC, IndusInd, Tata Capital, Hero FinCorp, Cholamandalam, IDFC, Indo-Star, IKF, Jana Small Bank, Equitas, Piramal, Bajaj FinServ, ESAF, Bandhan, Kotak Mahindra, Hinduja, RBL Bank).
- Tough/negative profiles accepted (Police, Politician, Lawyers, Real Estate, Finance, Housewife, Student, Driver, Single lady applicant, CIBIL 650+, overdue up to 50K, DPT 30-90%).
- 24x7 RTGS instant payout (even on holidays) and 2-3 account split settlement.

A dealer call is a QUALITY CALL (is_quality_call = true) if the dealer shows genuine B2B interest:
- Shares or promises to refer used car customer loan cases/leads
- Asks about dealer payout/commission %, 24x7 RTGS split settlement, interest rate, or partner bank options
- Agrees to send customer RC/Aadhaar/PAN/KYC documents or asks for a specific follow-up/callback to move cases.

A dealer call is NOT a quality call if the dealer already has exclusive tie-ups, refuses to work together, says wrong number, or it is unrelated talk.

Respond ONLY in valid JSON with keys:
- is_quality_call (boolean)
- quality_score (integer 0 to 100)
- summary (concise 1-2 sentence summary of what the dealer discussed or promised)
- recommended_action (short next follow-up step for tomorrow, e.g. "Share payout & 19-bank list on WhatsApp and collect customer RC/KYC")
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

        $tempAudioPath = null;
        try {
            // Step 1: Prepare audio format & transcribe via OpenAI Whisper
            $prepared = $this->prepareAudioForWhisper($fullPath);
            if ($prepared['temp']) {
                $tempAudioPath = $prepared['path'];
            }

            $transcribePrompt = 'Transcribe verbatim in Tamil, Tanglish, or English. Used car loan telecalling: Shri Agalyadevi Associates, i20, Swift, lakh, CIBIL score, interest rate, TVS Credit, HDFC Bank, Mahindra Finance, Aadhaar, PAN, WhatsApp, callback.';
            $whisperPayload = [
                'model'  => 'gpt-4o-transcribe',
                'prompt' => $transcribePrompt,
            ];

            $transcribeResp = Http::withToken($apiKey)
                ->timeout(60)
                ->attach('file', file_get_contents($prepared['path']), $prepared['filename'])
                ->post('https://api.openai.com/v1/audio/transcriptions', $whisperPayload);

            // Fallback to whisper-1 if gpt-4o-transcribe fails (except invalid file format which is handled below)
            if (!$transcribeResp->successful() && !($transcribeResp->status() === 400 && str_contains($transcribeResp->body(), 'Invalid file format'))) {
                $whisperPayload['model'] = 'whisper-1';
                $transcribeResp = Http::withToken($apiKey)
                    ->timeout(60)
                    ->attach('file', file_get_contents($prepared['path']), $prepared['filename'])
                    ->post('https://api.openai.com/v1/audio/transcriptions', $whisperPayload);
            }

            // Fallback: if transcription says "Invalid file format" (e.g. Android saved AAC/AMR with .mp3/.m4a extension), try ffmpeg re-encode
            if ($transcribeResp->status() === 400 && str_contains($transcribeResp->body(), 'Invalid file format') && !$prepared['temp']) {
                $converted = $this->convertWithFfmpeg($fullPath, pathinfo($fullPath, PATHINFO_FILENAME) ?: 'recording');
                if ($converted !== null) {
                    $tempAudioPath = $converted['path'];
                    $whisperPayload['model'] = 'gpt-4o-transcribe';
                    $transcribeResp = Http::withToken($apiKey)
                        ->timeout(60)
                        ->attach('file', file_get_contents($converted['path']), $converted['filename'])
                        ->post('https://api.openai.com/v1/audio/transcriptions', $whisperPayload);
                }
            }

            if (!$transcribeResp->successful()) {
                $mime = function_exists('mime_content_type') ? (@mime_content_type($fullPath) ?: 'unknown') : 'unknown';
                $size = @filesize($fullPath);
                throw new \RuntimeException(
                    'Transcription failed: HTTP ' . $transcribeResp->status()
                    . " (file: " . basename($fullPath) . ", mime: {$mime}, size: {$size}B) - "
                    . $transcribeResp->body()
                );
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

            // Step 2: Evaluate quality criteria using ChatGPT model (separate prompt for Dealer vs Customer calls)
            $isDealerCall = !empty($recording->dealer_id);
            if ($isDealerCall) {
                $systemPrompt = trim((string) ($settings->ai_dealer_quality_prompt ?? '')) ?: self::DEFAULT_DEALER_QUALITY_PROMPT;
            } else {
                $systemPrompt = trim((string) ($settings->ai_quality_prompt ?? '')) ?: self::DEFAULT_QUALITY_PROMPT;
            }
            if (Schema::hasTable('finance_banks')) {
                $activeBanks = FinanceBank::active()->orderBy('name')->pluck('name')->filter()->values();
                if ($activeBanks->isNotEmpty()) {
                    $systemPrompt .= "\n\nActive Partner Finance / Banks in CRM: " . $activeBanks->implode(', ');
                }
            }
            if ($isDealerCall) {
                $dealerName = $recording->dealer?->name ?? 'Car Dealer';
                $systemPrompt .= "\n\nCall Context: This call is with Car Dealer ({$dealerName}). Evaluate B2B dealer engagement, payout/bank queries, and customer lead referrals.";
            }
            $systemPrompt .= "\n\nClassify into 3 tiers via JSON key `quality_tier` with matching `quality_score`:\n"
                . "- \"quality\" (quality_score 70-100): Clear interest in car loan/finance, asks about rates/banks/documents, commits documents/callback, or dealer offers leads.\n"
                . "- \"medium\" (quality_score 40-69): Customer is busy/driving or has partial interest, asks to send details on WhatsApp or follow up later/next week, without firm commitment or explicit rejection.\n"
                . "- \"failed\" (quality_score 0-39): Wrong number, explicitly not interested, already bought with cash, immediate hangup, or unrelated talk.\n"
                . "Always include `quality_tier` (\"quality\"|\"medium\"|\"failed\"), `is_quality_call` (true only when quality_tier is \"quality\"), `quality_score` (0-100 matching the tier range), `summary`, and `recommended_action`.";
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
        } finally {
            if ($tempAudioPath && is_file($tempAudioPath)) {
                @unlink($tempAudioPath);
            }
        }
    }

    /**
     * Normalize/convert audio file into a format accepted by OpenAI Whisper.
     *
     * @return array{path: string, filename: string, temp: bool}
     */
    protected function prepareAudioForWhisper(string $fullPath): array
    {
        $supported = ['flac', 'm4a', 'mp3', 'mp4', 'mpeg', 'mpga', 'oga', 'ogg', 'wav', 'webm'];
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $baseName = pathinfo($fullPath, PATHINFO_FILENAME) ?: 'recording';

        if ($ext === 'opus') {
            return [
                'path'     => $fullPath,
                'filename' => $baseName . '.ogg',
                'temp'     => false,
            ];
        }

        if (in_array($ext, $supported, true)) {
            return [
                'path'     => $fullPath,
                'filename' => $baseName . '.' . $ext,
                'temp'     => false,
            ];
        }

        // Try converting unsupported formats (.aac, .3gp, .amr, etc.) to .mp3 if ffmpeg is installed
        $converted = $this->convertWithFfmpeg($fullPath, $baseName);
        if ($converted !== null) {
            return $converted;
        }

        $extLabel = $ext !== '' ? ".{$ext}" : 'unknown';
        throw new \RuntimeException("Unsupported audio format ({$extLabel}). Supported formats: mp3, m4a, wav, ogg, webm, mp4, flac.");
    }

    /**
     * Re-encode an audio file to MP3 using ffmpeg if available on the server.
     *
     * @return array{path: string, filename: string, temp: bool}|null
     */
    protected function convertWithFfmpeg(string $fullPath, string $baseName): ?array
    {
        if (!function_exists('exec')) {
            return null;
        }

        $ffmpegCheckOut = [];
        $ffmpegCode = 1;
        @exec('ffmpeg -version 2>&1', $ffmpegCheckOut, $ffmpegCode);
        if ($ffmpegCode !== 0) {
            return null;
        }

        $tmpMp3 = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'whisper_' . uniqid('', true) . '.mp3';
        $cmd = 'ffmpeg -y -i ' . escapeshellarg($fullPath) . ' -vn -acodec libmp3lame -q:a 4 ' . escapeshellarg($tmpMp3) . ' 2>&1';
        $convOut = [];
        $convCode = 1;
        @exec($cmd, $convOut, $convCode);

        if ($convCode === 0 && is_file($tmpMp3) && filesize($tmpMp3) > 0) {
            return [
                'path'     => $tmpMp3,
                'filename' => $baseName . '.mp3',
                'temp'     => true,
            ];
        }

        if (is_file($tmpMp3)) {
            @unlink($tmpMp3);
        }

        return null;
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
