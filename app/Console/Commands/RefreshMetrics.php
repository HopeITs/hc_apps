<?php

namespace App\Console\Commands;

use App\Services\Metrics;
use App\Support\Months;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RefreshMetrics extends Command
{
    protected $signature = 'metrics:refresh';

    protected $description = 'Count the board figures again from the program databases (totals only)';

    public function handle(Metrics $metrics): int
    {
        if (! $metrics->isLinked()) {
            $this->error('The board needs the three program databases: MICRO_DB_DATABASE, RELIEF_DB_DATABASE, STUDY_DB_DATABASE.');

            return self::FAILURE;
        }
        if (! $run = $metrics->run('collect.py')) {
            $this->error('Counting failed; the board keeps its last figures. The reason is in the log (metrics.failed).');

            return self::FAILURE;
        }
        $this->line(trim($run->output()));

        if ($this->call('metrics:import', ['file' => storage_path('app/private/metrics/board.json')]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        // The filter's ready choices are counted now, so they open at once.
        $snapshot = DB::table('metric_snapshots')->latest('id')->first();
        $figures = json_decode($snapshot->payload);
        foreach (Months::choices($figures->year, $figures->span->known->micro) as $key => $months) {
            if ($key !== '') {
                $metrics->span($snapshot->id, ...$months->query());
            }
        }

        return self::SUCCESS;
    }
}
