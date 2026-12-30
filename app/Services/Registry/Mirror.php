<?php

namespace App\Services\Registry;

use App\Services\Programs\Source;
use App\Support\Identity;
use Illuminate\Support\Facades\DB;

/** Copies what one program holds into our tables. Reads the program, never writes in it. */
class Mirror
{
    private const PERSON = ['first_name', 'father_name', 'last_name', 'birth_date', 'national_number', 'mobile'];

    /** @var array<int, true> shared records whose rows changed in this run */
    public array $persons = [];

    /** @var array<int, true> */
    public array $households = [];

    /** @return array{families:int, persons:int, changed:int, gone:int} */
    public function run(Source $source, int $program): array
    {
        // A change accepted here and not yet written there must not be undone by reading the old value again.
        $waiting = [];
        foreach (DB::table('deliveries')->where(['program_id' => $program, 'status' => 'waiting'])->orderBy('id')->get(['field', 'ref', 'new_value']) as $d) {
            $waiting["$d->field:$d->ref"] = $d->new_value;
        }
        $value = fn (string $field, ?string $ref, mixed $read) => array_key_exists($k = "$field:$ref", $waiting) ? $waiting[$k] : Source::shown($field, $read);

        $families = $this->table('source_families', $program, $source->families(), function (object $r) use ($value) {
            $booklet = $value('booklet_number', $r->ref, $r->booklet_number);

            return ['head_ref' => $r->head_ref, 'booklet_number' => $booklet === null ? null : mb_substr($booklet, 0, 60), 'booklet_key' => Identity::booklet($booklet), 'city' => $r->city, 'address' => $value('address', $r->head_ref, $r->address)];
        });
        $persons = $this->table('source_persons', $program, $source->persons(), function (object $r) use ($value) {
            $v = ['mobile_ref' => $r->mobile_ref];
            foreach (self::PERSON as $f) {
                $text = $value($f, $f === 'mobile' ? $r->mobile_ref : $r->ref, $r->$f);
                $v[$f] = $text === null ? null : mb_substr($text, 0, in_array($f, ['mobile', 'national_number'], true) ? 60 : 100);
            }
            $v['birth_year_only'] = (int) ($v['birth_date'] !== null && strlen($v['birth_date']) === 4);
            $v['birth_date'] = $v['birth_year_only'] ? "{$v['birth_date']}-01-01" : $v['birth_date'];

            return $v;
        });
        $this->members($source, $program);

        return ['families' => $families[0], 'persons' => $persons[0], 'changed' => $families[1] + $persons[1], 'gone' => $families[2] + $persons[2]];
    }

    private function table(string $table, int $program, iterable $rows, callable $values): array
    {
        $have = DB::table($table)->where('program_id', $program)->pluck('hash', 'ref')->all();
        $batch = $seen = $touched = [];
        $changed = 0;
        $save = function () use (&$batch, $table) {
            if ($batch) {
                DB::table($table)->upsert($batch, ['program_id', 'ref'], array_diff(array_keys($batch[0]), ['program_id', 'ref']));
                $batch = [];
            }
        };
        foreach ($rows as $r) {
            $ref = (string) $r->ref;
            $v = $values($r);
            $hash = md5(json_encode($v));
            $seen[$ref] = true;
            if (($have[$ref] ?? null) !== $hash) {
                $batch[] = ['program_id' => $program, 'ref' => $ref] + $v + ['hash' => $hash];
                $changed++;
                if (isset($have[$ref])) {
                    $touched[] = $ref;
                }
                count($batch) < 1000 || $save();
            }
        }
        $gone = array_diff_key($have, $seen);
        $touched = array_merge($touched, array_keys($gone));
        if (count($gone) > 100 && count($gone) > count($have) / 10) {
            throw new \RuntimeException("$table: ".count($gone).' of '.count($have).' records disappeared. Is this the right database? Nothing was removed.');
        }
        $save();
        [$key, $list] = $table === 'source_persons' ? ['person_id', 'persons'] : ['household_id', 'households'];
        foreach (array_chunk($touched, 1000) as $refs) {
            $this->$list += DB::table($table)->where('program_id', $program)->whereIn('ref', array_map('strval', $refs))->whereNotNull($key)->pluck('id', $key)->all();
        }
        foreach (array_chunk(array_keys($gone), 500) as $refs) {
            DB::table($table)->where('program_id', $program)->whereIn('ref', array_map('strval', $refs))->delete();
        }

        return [count($seen), $changed, count($gone)];
    }

    private function members(Source $source, int $program): void
    {
        $family = DB::table('source_families')->where('program_id', $program)->pluck('id', 'ref')->all();
        $person = DB::table('source_persons')->where('program_id', $program)->pluck('id', 'ref')->all();
        $new = [];
        foreach ($source->members() as $r) {
            $f = $family[$r->family_ref] ?? null;
            $p = $person[$r->person_ref] ?? null;
            if ($f && $p) {
                $new["$f-$p"] = ['source_family_id' => $f, 'source_person_id' => $p, 'relation' => $r->relation, 'is_head' => (int) $r->is_head];
            }
        }
        $old = [];
        foreach (DB::table('source_members as m')->join('source_families as f', 'f.id', '=', 'm.source_family_id')->where('f.program_id', $program)->select('m.*')->cursor() as $r) {
            $old["$r->source_family_id-$r->source_person_id"] = ['source_family_id' => $r->source_family_id, 'source_person_id' => $r->source_person_id, 'relation' => $r->relation, 'is_head' => (int) $r->is_head];
        }
        $families = $people = [];
        foreach ([[$new, $old], [$old, $new]] as [$a, $b]) {
            foreach ($a as $k => $row) {
                if (($b[$k] ?? null) !== $row) {
                    $families[$row['source_family_id']] = $people[$row['source_person_id']] = true;
                }
            }
        }
        DB::transaction(function () use ($families, $new) {
            foreach (array_chunk(array_keys($families), 1000) as $ids) {
                DB::table('source_members')->whereIn('source_family_id', $ids)->delete();
            }
            foreach (array_chunk(array_values(array_filter($new, fn ($r) => isset($families[$r['source_family_id']]))), 2000) as $rows) {
                DB::table('source_members')->insert($rows);
            }
        });
        foreach (array_chunk(array_keys($people), 1000) as $ids) {
            $this->persons += DB::table('source_persons')->whereIn('id', $ids)->whereNotNull('person_id')->pluck('id', 'person_id')->all();
        }
    }
}
