<?php

namespace App\Services\Programs;

use App\Models\ChangeRequest;
use App\Models\Delivery;
use App\Services\Registry\Records;
use App\Support\Identity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Takes an accepted change to every program that keeps the field.
 * The list is saved with the change itself, so a program that is down receives it later.
 */
class Outbox
{
    private const TABLES = ['mobile' => ['source_persons', 'mobile_ref'], 'address' => ['source_families', 'head_ref'], 'booklet_number' => ['source_families', 'ref']];

    /** Inside the transaction of the change. */
    public function queue(ChangeRequest $request, ?string $value): void
    {
        [$table, $column] = self::TABLES[$request->field] ?? ['source_persons', 'ref'];
        $rows = DB::table("$table as s")->join('programs as p', 'p.id', '=', 's.program_id')
            ->where($table === 'source_persons' ? 's.person_id' : 's.household_id', $table === 'source_persons' ? $request->person_id : $request->household_id)
            ->whereNotNull("s.$column")->orderBy('s.id')->get(['s.*', 'p.key']);
        $seen = [];
        foreach ($rows as $row) {
            $class = config("hope.sources.$row->key");
            $ref = $row->$column;
            if (isset($seen["$row->program_id:$ref"]) || ! $class || ! app($class)->keeps($request->field, $ref)) {
                continue;
            }
            $seen["$row->program_id:$ref"] = true;
            $old = $request->field === 'birth_date' && $row->birth_date ? substr($row->birth_date, 0, $row->birth_year_only ? 4 : 10) : $row->{$request->field};
            if ($old !== $value) {
                $this->add($request, $row->program_id, $ref, $old, $value);
            }
        }
    }

    /** Undo: each program gets back the value it had, which may differ from one program to another. */
    public function reverse(ChangeRequest $request): void
    {
        foreach (Delivery::where('change_request_id', $request->id)->whereIn('status', ['waiting', 'done'])->lockForUpdate()->get() as $d) {
            if ($d->status === 'waiting') {
                $d->update(['status' => 'cancelled']);
                $this->mirror($d->program_id, $d->field, $d->ref, $d->old_value);
            } else {
                $this->add($request, $d->program_id, $d->ref, $d->new_value, $d->old_value);
            }
        }
    }

    /** After the transaction. A failure stays in the list and never breaks the page. */
    public function send(?ChangeRequest $request = null): array
    {
        $count = ['done' => 0, 'conflict' => 0, 'refused' => 0, 'waiting' => 0];
        if (! config('hope.push')) {
            return $count;
        }
        $down = [];
        foreach (Delivery::with('program')->where('status', 'waiting')->when($request, fn ($q) => $q->where('change_request_id', $request->id))->orderBy('id')->get() as $d) {
            $key = $d->program->key;
            $source = app(config("hope.sources.$key"));
            if (isset($down[$key]) || ! $source->isLinked()) {
                $count['waiting']++;

                continue;
            }
            try {
                [$status, $now] = $source->write($d->field, $d->ref, $d->old_value, $d->new_value);
            } catch (\Throwable $e) {
                $state = $e instanceof QueryException ? substr((string) $e->getCode(), 0, 2) : '';
                [$status, $now] = in_array($state, ['22', '23'], true) ? ['refused', $d->old_value] : ['waiting', null];
                // Never the message: it carries the value.
                Log::warning('delivery.failed', ['delivery' => $d->id, 'program' => $key, 'code' => $e->getCode()]);
                if ($status === 'waiting') {
                    $down[$key] = true;
                }
            }
            $d->update(['status' => $status, 'attempts' => $d->attempts + 1]);
            $count[$status]++;
            if (in_array($status, ['conflict', 'refused'], true)) {
                $this->mirror($d->program_id, $d->field, $d->ref, $now);
                $this->recompute($d);
            }
        }

        return $count;
    }

    private function add(ChangeRequest $request, int $program, string $ref, ?string $old, ?string $new): void
    {
        Delivery::create(['change_request_id' => $request->id, 'program_id' => $program, 'field' => $request->field, 'ref' => $ref, 'old_value' => $old, 'new_value' => $new]);
        $this->mirror($program, $request->field, $ref, $new);
    }

    private function rows(int $program, string $field, string $ref)
    {
        [$table, $column] = self::TABLES[$field] ?? ['source_persons', 'ref'];

        return DB::table($table)->where('program_id', $program)->where($column, $ref);
    }

    /** Our copy of the program's row follows, so the next reading does not bring the old value back. */
    private function mirror(int $program, string $field, string $ref, ?string $value): void
    {
        $set = [$field => $value];
        if ($field === 'birth_date') {
            $year = $value !== null && strlen($value) === 4;
            $set = ['birth_date' => $year ? "$value-01-01" : $value, 'birth_year_only' => $year];
        } elseif ($field === 'booklet_number') {
            $set['booklet_key'] = Identity::booklet($value);
        }
        $this->rows($program, $field, $ref)->update($set);
    }

    private function recompute(Delivery $d): void
    {
        $homes = isset(self::TABLES[$d->field]) && $d->field !== 'mobile';
        $ids = $this->rows($d->program_id, $d->field, $d->ref)->pluck($homes ? 'household_id' : 'person_id')->filter()->all();
        Records::refresh($homes ? [] : $ids, $homes ? $ids : []);
    }
}
