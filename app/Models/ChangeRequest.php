<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChangeRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_instant' => 'boolean', 'decided_at' => 'datetime'];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ChangeComment::class)->orderBy('id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class)->orderBy('id');
    }

    public function subject(): Person|Household
    {
        return $this->person ?? $this->household;
    }

    /** Programs linked to what is being changed: the person's own, or the whole family's. */
    public function linkedProgramIds(): array
    {
        return ($this->person ? $this->person->programs : $this->household->holders())->pluck('id')->all();
    }
}
