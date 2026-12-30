<?php

namespace App\Console\Commands;

use App\Models\Program;
use App\Services\Registry\Linker;
use App\Services\Registry\Mirror;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SyncRegistry extends Command
{
    protected $signature = 'registry:sync';

    protected $description = 'Read the linked programs and update the shared records';

    public function handle(Mirror $mirror, Linker $linker): int
    {
        if (config('hope.data_notice') === 'synthetic') {
            $this->error('This database holds invented families. Real records need a database of their own (APP_DATA_NOTICE=copy or real).');

            return self::FAILURE;
        }
        $lock = Cache::lock('registry', 900);
        if (! $lock->get()) {
            $this->warn('Another run is working.');

            return self::SUCCESS;
        }
        $run = DB::table('sync_runs')->insertGetId(['started_at' => now()]);
        try {
            $totals = [];
            $programs = Program::pluck('id', 'key');
            foreach (config('hope.sources') as $key => $class) {
                $source = app($class);
                if ($source->isLinked() && isset($programs[$key])) {
                    $totals[$key] = $mirror->run($source, $programs[$key]);
                    $this->line("$key: ".json_encode($totals[$key]));
                }
            }
            if ($totals === []) {
                $this->error('No program is linked. Set MICRO_DB_DATABASE, RELIEF_DB_DATABASE or STUDY_DB_DATABASE.');

                return self::FAILURE;
            }
            $totals['links'] = $linker->run(array_keys($mirror->persons), array_keys($mirror->households));
            $this->line('links: '.json_encode($totals['links']));
            DB::table('sync_runs')->where('id', $run)->update(['totals' => json_encode($totals), 'finished_at' => now()]);
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }
}
