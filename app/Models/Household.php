<?php

namespace App\Models;

use App\Support\Identity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Household extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(fn (Household $h) => $h->booklet_key = Identity::booklet($h->booklet_number));
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function persons(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'household_person')->withPivot('relation', 'is_head')->orderByPivot('is_head', 'desc')->orderBy('persons.id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(SourceFamily::class);
    }

    /** Programs that keep the family itself (booklet, address); a program that knows only one member is not asked about them. */
    public function holders(): Collection
    {
        $ids = $this->sources->pluck('program_id');

        return $ids->isEmpty() ? $this->programs() : $this->programs()->whereIn('id', $ids)->values();
    }

    /** Every program that knows at least one member. */
    public function programs(): Collection
    {
        return $this->persons->flatMap->programs->unique('id')->sortBy('position')->values();
    }

    public function title(): string
    {
        $head = $this->persons->first();

        return trim($head?->first_name.' '.$head?->last_name);
    }
}
