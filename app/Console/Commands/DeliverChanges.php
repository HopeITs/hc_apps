<?php

namespace App\Console\Commands;

use App\Services\Programs\Outbox;
use Illuminate\Console\Command;

class DeliverChanges extends Command
{
    protected $signature = 'registry:deliver';

    protected $description = 'Write accepted changes that are still waiting for a program';

    public function handle(Outbox $outbox): int
    {
        if (! config('hope.push')) {
            $this->warn('Writing in the programs is off (PROGRAMS_PUSH).');
        }
        $this->line(json_encode($outbox->send()));

        return self::SUCCESS;
    }
}
