<?php

namespace App\Services;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/** Runs the counting scripts in tools/metrics. They read the program databases and give back totals only. */
class Metrics
{
    public function isLinked(): bool
    {
        return collect(['micro', 'relief', 'study'])->every(fn ($key) => filled(config("database.connections.$key.database")));
    }

    public function run(string $script, string ...$arguments): ?ProcessResult
    {
        // One server account reads the three databases.
        $db = fn (string $key) => config("database.connections.$key");
        $run = Process::timeout(240)->env([
            'MICRO_DB' => $db('micro')['database'], 'RELIEF_DB' => $db('relief')['database'], 'STUDY_DB' => $db('study')['database'],
            'DB_HOST' => $db('micro')['host'], 'DB_PORT' => (string) $db('micro')['port'], 'DB_USERNAME' => $db('micro')['username'],
            'MYSQL_PWD' => (string) $db('micro')['password'], 'MYSQL_BIN' => config('hope.mysql'), 'PYTHONUTF8' => '1',
            // Windows opens no network connection without it, and the local web server does not pass it on.
            ...(PHP_OS_FAMILY === 'Windows' ? ['SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows'] : []),
        ])->run([config('hope.python'), base_path("tools/metrics/$script"), ...$arguments]);
        if ($run->failed()) {
            Log::error('metrics.failed', ['script' => $script, 'exit' => $run->exitCode(), 'error' => mb_substr($run->errorOutput(), -400)]);

            return null;
        }

        return $run;
    }

    /** The figures of a run of months (2026-03 to 2026-05). Counted once, then kept until the board is refreshed. */
    public function span(int $snapshot, string $from, string $to): ?object
    {
        $key = "span:$snapshot:$from:$to";
        if ($kept = Cache::get($key)) {
            return json_decode($kept);
        }
        if (! $this->isLinked() || ! $run = $this->run('span.py', $from, $to)) {
            return null;
        }
        Cache::put($key, $run->output(), now()->addDays(2));

        return json_decode($run->output());
    }
}
