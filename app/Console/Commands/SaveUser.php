<?php

namespace App\Console\Commands;

use App\Models\Program;
use App\Models\User;
use Illuminate\Console\Command;

class SaveUser extends Command
{
    protected $signature = 'user:save {username} {name} {--role=program : director, board or program}
        {--program=* : key:manager or key:entry, optionally :city, for example relief:entry:حلب} {--account=* : key:username, the same person\'s account inside the program, for one sign-in} {--inactive}';

    protected $description = 'Create or change an account; the password is asked for and never shown';

    public function handle(): int
    {
        if (! in_array($this->option('role'), User::ROLES, true)) {
            $this->error('Unknown role.');

            return self::FAILURE;
        }
        $links = [];
        foreach ($this->option('program') as $text) {
            [$key, $role, $city] = array_pad(explode(':', $text, 3), 3, null);
            $program = Program::where('key', $key)->first();
            if (! $program || ! in_array($role, ['manager', 'entry'], true)) {
                $this->error("Not understood: $text");

                return self::FAILURE;
            }
            $links[$program->id] = ['role' => $role, 'city' => $city];
        }
        foreach ($this->option('account') as $text) {
            [$key, $account] = array_pad(explode(':', $text, 2), 2, '');
            $id = Program::where('key', $key)->value('id');
            if (! isset($links[$id]) || $account === '') {
                $this->error("Not understood, or its --program is missing: $text");

                return self::FAILURE;
            }
            $links[$id]['account'] = $account;
        }
        $user = User::firstOrNew(['username' => $this->argument('username')]);
        $password = (string) $this->secret($user->exists ? 'New password (empty keeps the current one)' : 'Password, 12 characters or more');
        if (($password !== '' || ! $user->exists) && mb_strlen($password) < 12) {
            $this->error('The password needs 12 characters or more.');

            return self::FAILURE;
        }
        $user->fill(['name' => $this->argument('name'), 'role' => $this->option('role'), 'is_active' => ! $this->option('inactive')] + ($password === '' ? [] : ['password' => $password]))->save();
        $user->programs()->sync($links);
        $this->info("Saved: {$user->username}");

        return self::SUCCESS;
    }
}
