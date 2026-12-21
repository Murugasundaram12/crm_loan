<?php

namespace App\Console\Commands;

use App\Services\AiCallAnalysisService;
use Illuminate\Console\Command;

class AnalyzeCallQualityCommand extends Command
{
    protected $signature = 'calls:analyze-quality {--limit=50 : Maximum recordings to analyze in one batch} {--date= : Optional YYYY-MM-DD date filter}';

    protected $description = 'Transcribe and analyze uploaded call recordings for quality leads using OpenAI.';

    public function handle(AiCallAnalysisService $service): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $date = $this->option('date') ?: null;

        $result = $service->analyzePendingBatch($limit, $date);

        if (!$result['enabled']) {
            $this->info('AI Call Quality Filtration is currently disabled in General Settings.');
            return self::SUCCESS;
        }

        $this->info("Processed: {$result['processed']} | Quality: {$result['quality']} | Skipped: {$result['skipped']} | Failed: {$result['failed']}");
        return self::SUCCESS;
    }
}
