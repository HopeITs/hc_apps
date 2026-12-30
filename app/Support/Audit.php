<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Audit
{
    /** Who did what to which record. Never the values: those stay in change_requests. */
    public static function log(string $action, ?Model $subject = null, ?int $userId = null): void
    {
        DB::table('audit_events')->insert([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'created_at' => now(),
        ]);
    }
}
