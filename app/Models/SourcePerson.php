<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A person as one program holds them. */
class SourcePerson extends Model
{
    protected $table = 'source_persons';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['birth_date' => 'date:Y-m-d', 'birth_year_only' => 'boolean'];
    }
}
