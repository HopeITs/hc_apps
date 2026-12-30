<?php

namespace App\Models;

use App\Support\Identity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Person extends Model
{
    use HasUuids;

    protected $table = 'persons';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['birth_date' => 'date:Y-m-d', 'birth_year_only' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::created(fn (Person $p) => $p->households()->syncWithoutDetaching([$p->household_id => ['relation' => $p->relation, 'is_head' => ! $p->household->persons()->exists()]]));
        static::saving(function (Person $p) {
            $p->search_name = Identity::name("{$p->first_name} {$p->father_name} {$p->last_name}");
            $p->national_key = Identity::national($p->national_number);
        });
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** Every family this person appears in: a married son can be in two. */
    public function households(): BelongsToMany
    {
        return $this->belongsToMany(Household::class, 'household_person')->withPivot('relation', 'is_head');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(SourcePerson::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'person_program')->withPivot('external_ref')->orderBy('position');
    }

    public function birthText(): ?string
    {
        return $this->birth_date?->format($this->birth_year_only ? 'Y' : 'Y-m-d');
    }
}
