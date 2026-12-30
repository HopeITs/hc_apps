<?php

namespace App\Services\Registry;

use App\Support\Identity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The shared record: made from what the programs hold, in the programs' order. The first one that has a value wins. */
class Records
{
    /** @param array<object> $rows one person's source rows, in the programs' order */
    public static function person(array $rows): array
    {
        $first = function (string $field) use ($rows) {
            foreach ($rows as $r) {
                if (($r->$field ?? '') !== '') {
                    return $r->$field;
                }
            }

            return null;
        };
        // A full birth date beats a year alone, when both speak of about the same year.
        $birth = null;
        foreach ($rows as $r) {
            if ($r->birth_date && (! $birth || ($birth->birth_year_only && ! $r->birth_year_only && abs((int) substr($r->birth_date, 0, 4) - (int) substr($birth->birth_date, 0, 4)) <= 1))) {
                $birth = $r;
            }
        }
        $number = null;
        foreach ($rows as $r) {
            $number ??= Identity::national($r->national_number) ? $r->national_number : null;
        }
        $v = ['first_name' => $first('first_name') ?? '', 'father_name' => $first('father_name'), 'last_name' => $first('last_name') ?? '',
            'birth_date' => $birth ? substr($birth->birth_date, 0, 10) : null, 'birth_year_only' => $birth ? (int) $birth->birth_year_only : 0,
            'national_number' => $number ?? $first('national_number'), 'mobile' => $first('mobile')];
        $v['search_name'] = Identity::name("{$v['first_name']} {$v['father_name']} {$v['last_name']}");
        $v['national_key'] = Identity::national($v['national_number']);

        return $v;
    }

    /** @param array<object> $rows */
    public static function household(array $rows): array
    {
        $v = ['booklet_number' => null, 'city' => null, 'address' => null];
        foreach ($rows as $r) {
            $v['booklet_number'] ??= ($r->booklet_number ?? '') !== '' ? $r->booklet_number : null;
            $v['city'] ??= $r->city !== 'غير محدد' ? $r->city : null;
            $v['address'] ??= ($r->address ?? '') !== '' ? $r->address : null;
        }
        $v['city'] ??= 'غير محدد';

        return $v + ['booklet_key' => Identity::booklet($v['booklet_number'])];
    }

    /** Recomputes the shared records from the programs' rows and rewrites only those that changed. Null = all. */
    public static function refresh(?array $personIds = null, ?array $householdIds = null): int
    {
        return self::table('persons', 'source_persons', 'person_id', self::person(...), $personIds) + self::table('households', 'source_families', 'household_id', self::household(...), $householdIds);
    }

    private static function table(string $table, string $sources, string $key, callable $make, ?array $ids): int
    {
        if ($ids === []) {
            return 0;
        }
        $changed = 0;
        DB::table($table)->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('id')->chunkById(2000, function ($rows) use ($table, $sources, $key, $make, &$changed) {
            $have = $rows->keyBy('id');
            $by = [];
            foreach (DB::table("$sources as s")->join('programs as p', 'p.id', '=', 's.program_id')->whereIn("s.$key", $have->keys())->orderBy('p.position')->orderBy('s.id')->get(['s.*']) as $s) {
                $by[$s->$key][] = $s;
            }
            foreach ($by as $id => $list) {
                $new = $make($list);
                $old = $have[$id];
                foreach ($new as $k => $v) {
                    if ((string) $old->$k !== (string) $v) {
                        DB::table($table)->where('id', $id)->update($new + ['updated_at' => now()]);
                        $changed++;
                        break;
                    }
                }
            }
        });

        return $changed;
    }

    /** Which programs know a person, and which families they are in, follow from the programs' rows. */
    public static function links(?array $personIds = null): void
    {
        if ($personIds === []) {
            return;
        }
        $only = fn ($q, string $column) => $personIds === null ? $q : $q->whereIn($column, $personIds);
        $sources = DB::table('source_persons as s')->whereNotNull('s.person_id')->when($personIds !== null, fn ($q) => $q->whereIn('s.person_id', $personIds));
        $only(DB::table('person_program'), 'person_id')->delete();
        DB::table('person_program')->insertUsing(['person_id', 'program_id', 'external_ref'], (clone $sources)->groupBy('s.person_id', 's.program_id')->selectRaw('s.person_id, s.program_id, min(s.ref)'));
        $only(DB::table('household_person'), 'person_id')->delete();
        DB::table('household_person')->insertUsing(['household_id', 'person_id', 'relation', 'is_head'], (clone $sources)
            ->join('source_members as m', 'm.source_person_id', '=', 's.id')->join('source_families as f', 'f.id', '=', 'm.source_family_id')->whereNotNull('f.household_id')
            ->groupBy('f.household_id', 's.person_id')->selectRaw('f.household_id, s.person_id, max(m.relation), max(m.is_head)'));
    }

    public static function uuid(): string
    {
        return (string) Str::uuid7();
    }
}
