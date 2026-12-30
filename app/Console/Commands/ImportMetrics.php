<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportMetrics extends Command
{
    /** What the board reads. A file without one of these is refused, so the board never opens half empty. */
    public const KEYS = ['year', 'dates', 'span', 'fund', 'fundM', 'relief', 'alive', 'repay', 'wait', 'visits', 'cover', 'risk', 'apply', 'sub', 'meet', 'chal', 'sz', 'szC', 'szS', 'szY', 'szc', 'szh', 'szd', 'asOf', 'facts', 'relFam', 'journey', 'overlap', 'youth', 'pay'];

    protected $signature = 'metrics:import {file : JSON of totals, made by tools/metrics/collect.py}';

    protected $description = 'Store a new snapshot of the board figures (totals only, no names)';

    public function handle(): int
    {
        $file = $this->argument('file');
        $data = is_file($file) ? json_decode(file_get_contents($file), true) : null;
        if (! is_array($data)) {
            $this->error('The file is missing or is not JSON.');

            return self::FAILURE;
        }
        if ($missing = array_diff(self::KEYS, array_keys($data))) {
            $this->error('Missing: '.implode(', ', $missing));

            return self::FAILURE;
        }
        DB::table('metric_snapshots')->insert(['payload' => json_encode($data, JSON_UNESCAPED_UNICODE), 'created_at' => now()]);
        $this->info('Snapshot stored. The board shows it now.');

        return self::SUCCESS;
    }
}
