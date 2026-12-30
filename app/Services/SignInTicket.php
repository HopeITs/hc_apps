<?php

namespace App\Services;

use App\Models\Program;
use App\Models\User;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Str;

/**
 * One sign-in: a ticket for a program, encrypted with a secret only that program shares, valid for one minute and once.
 * It says who is entering. What they may do inside is still decided by the program.
 */
class SignInTicket
{
    public function ready(User $user, Program $program): bool
    {
        return $program->pivot?->account && $this->secret($program) !== null;
    }

    /** Where "Enter" leads: straight in, or the program's own login page while the two are not linked. */
    public function url(User $user, string $key): string
    {
        $program = $user->programs->firstWhere('key', $key) ?? Program::where('key', $key)->firstOrFail();
        $base = rtrim(config("hope.urls.$key") ?: (string) $program->url, '/');
        abort_if($base === '', 404);
        if (! $this->ready($user, $program)) {
            return $base;
        }
        $ticket = ['for' => $key, 'account' => $program->pivot->account, 'at' => now()->getTimestamp(), 'id' => Str::random(40)];

        return $base.'/hope-sign-in?'.http_build_query(['ticket' => (new Encrypter($this->secret($program), 'aes-256-gcm'))->encryptString(json_encode($ticket)), 'lang' => app()->getLocale()]);
    }

    private function secret(Program $program): ?string
    {
        $secret = base64_decode((string) config("hope.sso.$program->key"), true);

        return $secret !== false && strlen($secret) === 32 ? $secret : null;
    }
}
