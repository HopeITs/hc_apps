<?php

namespace App\Services\Programs;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/** One program's database: how to read its families and people, and which cell holds each shared field. */
abstract class Source
{
    abstract public function key(): string;

    /** Rows of [ref, head_ref, booklet_number, city, address]. */
    abstract public function families(): iterable;

    /** Rows of [ref, mobile_ref, first_name, father_name, last_name, birth_date, national_number, mobile]. */
    abstract public function persons(): iterable;

    /** Rows of [family_ref, person_ref, relation, is_head]. */
    abstract public function members(): iterable;

    /** [table, column] of a shared field; null when the program does not keep it. The mobile and address are found by their own ref. */
    abstract protected function cell(string $field): ?array;

    /** Does the program keep this field for this record? */
    public function keeps(string $field, string $ref): bool
    {
        return $this->cell($field) !== null;
    }

    public function isLinked(): bool
    {
        return (bool) config("database.connections.{$this->key()}.database");
    }

    public function db(): Connection
    {
        return DB::connection($this->key());
    }

    /**
     * Returns [status, what the program holds afterwards]. Writes one value, only if the program still holds the value we knew.
     * A newer value typed inside the program is never erased: that is a conflict, shown to the one who asked.
     */
    public function write(string $field, string $ref, ?string $old, ?string $new): array
    {
        [$table, $column] = $this->cell($field) ?? [null, null];
        if (! $table) {
            return ['refused', $old];
        }

        return $this->db()->transaction(function () use ($table, $column, $ref, $field, $old, $new) {
            $row = $this->db()->table($table)->where('id', $ref)->lockForUpdate()->first([$column]);
            if (! $row) {
                return ['conflict', $old];
            }
            $now = $this->shown($field, $row->$column);
            if ($now === $new) {
                return ['done', $new];
            }
            if ($now !== $old) {
                return ['conflict', $now];
            }
            $this->db()->table($table)->where('id', $ref)->update([$column => $this->stored($field, $new), 'updated_at' => now()]);

            return ['done', $new];
        });
    }

    /** The programs write "1 January" when only the year is known. */
    public static function shown(string $field, mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($field === 'birth_date') {
            $value = substr($value, 0, 10);

            return $value === '' || str_starts_with($value, '0000') ? null : (str_ends_with($value, '-01-01') ? substr($value, 0, 4) : $value);
        }

        return $value === '' ? null : $value;
    }

    private function stored(string $field, ?string $value): ?string
    {
        return $field === 'birth_date' && $value !== null && strlen($value) === 4 ? "$value-01-01" : $value;
    }
}
