<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLES = ['director', 'board', 'program'];

    protected $fillable = ['username', 'name', 'role', 'password', 'locale', 'theme', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class)->withPivot('role', 'city', 'account')->orderBy('position');
    }

    public function seesBoard(): bool
    {
        return in_array($this->role, ['director', 'board'], true);
    }

    /** Names of people: never for board members. */
    public function seesNames(): bool
    {
        return in_array($this->role, ['director', 'program'], true);
    }

    /** Ids of this account's programs that may act for a family of the given city. */
    public function programIdsFor(string $city): array
    {
        return $this->programs->filter(fn (Program $p) => $p->pivot->city === null || $p->pivot->city === $city)->pluck('id')->all();
    }
}
