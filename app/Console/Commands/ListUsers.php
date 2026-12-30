<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ListUsers extends Command
{
    protected $signature = 'user:list {--director : only the active directors}';

    protected $description = 'Show the accounts; fails when there is none';

    public function handle(): int
    {
        $users = User::orderBy('username')->when($this->option('director'), fn ($q) => $q->where(['role' => 'director', 'is_active' => true]))->get();
        $this->table(['User name', 'Role', 'Active'], $users->map(fn (User $u) => [$u->username, $u->role, $u->is_active ? 'yes' : 'no']));

        return $users->isEmpty() ? self::FAILURE : self::SUCCESS;
    }
}
