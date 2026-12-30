<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Two records that may be the same family or person: a human decides. */
class MatchReview extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['moved' => 'array', 'decided_at' => 'datetime'];
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
