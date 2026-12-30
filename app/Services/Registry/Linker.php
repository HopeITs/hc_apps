<?php

namespace App\Services\Registry;

use App\Support\Identity;
use Illuminate\Support\Facades\DB;

/**
 * Joins the programs' rows into shared records.
 *
 * Family, joined alone: same booklet number and two members with the same name and birth year.
 * Person, joined alone: same name and birth year inside a joined family; or same national number, same name, and at most one year apart.
 * Anything weaker is a question for a person (match_reviews). Rows are never joined twice inside one program.
 */
class Linker
{
    /** A number held by more people than this inside one program is a filler, not an identity. */
    private const FILLER = 3;

    /** Above this many changed records, rebuilding everything is faster. */
    private const FEW = 20000;

    private array $persons = [];

    private array $joinedPersons = [];

    private array $joinedHouseholds = [];

    /**
     * @param  array<int>|null  $persons  shared records whose rows changed; null = all
     * @param  array<int>|null  $households
     * @return array{joined_families:int, joined_persons:int, new_families:int, new_persons:int, questions:int}
     */
    public function run(?array $persons = null, ?array $households = null): array
    {
        $n = ['joined_families' => 0, 'joined_persons' => 0, 'new_families' => 0, 'new_persons' => 0];
        DB::transaction(function () use (&$n, $persons, $households) {
            $n = $this->join($n);
            $few = fn (?array $before, array $now) => $before === null || count($all = array_values(array_unique([...$before, ...$now]))) > self::FEW ? null : $all;
            Records::links($few($persons, $this->persons));
            // A record made just now from one row is already right.
            Records::refresh($few($persons, $this->joinedPersons), $few($households, $this->joinedHouseholds));
        });

        return $n + ['questions' => $this->questions()];
    }

    private function join(array $n): array
    {
        $order = DB::table('programs')->orderBy('position')->pluck('id')->all();
        $P = $F = $kin = [];
        foreach (DB::table('source_persons')->cursor() as $r) {
            $year = $r->birth_date ? (int) substr($r->birth_date, 0, 4) : null;
            $P[$r->id] = ['program' => $r->program_id, 'person' => $r->person_id, 'name' => Identity::name("$r->first_name $r->last_name"), 'father' => Identity::name($r->father_name), 'year' => $year, 'key' => Identity::national($r->national_number), 'row' => $r->person_id ? null : $r];
        }
        foreach (DB::table('source_families')->cursor() as $r) {
            $F[$r->id] = ['program' => $r->program_id, 'home' => $r->household_id, 'booklet' => strlen((string) $r->booklet_key) >= 5 ? $r->booklet_key : null, 'row' => $r->household_id ? null : $r];
        }
        foreach (DB::table('source_members')->orderByDesc('is_head')->cursor() as $m) {
            $kin[$m->source_family_id][] = [$m->source_person_id, $m->relation];
        }
        $filler = $this->fillers($P);

        // Shared records as they stand: household => programs and people; person => programs and one row to compare.
        $homes = $people = $byBooklet = $byKey = $homeOf = [];
        $addPerson = function (int $id, int $source) use (&$people, &$byKey, &$P, $filler) {
            $people[$id][] = $source;
            if (($k = $P[$source]['key']) && ! isset($filler[$k])) {
                $byKey[$k][$id] = true;
            }
        };
        $addHome = function (int $id, int $family) use (&$homes, &$byBooklet, &$F, $kin, &$P) {
            $homes[$id]['programs'][$F[$family]['program']] = true;
            $homes[$id]['people'] ??= [];
            if ($k = $F[$family]['booklet']) {
                $byBooklet[$k][$id] = true;
            }
            foreach ($kin[$family] ?? [] as [$s]) {
                if ($P[$s]['person']) {
                    $homes[$id]['people'][$P[$s]['person']] = true;
                }
            }
        };
        foreach ($P as $id => $p) {
            $p['person'] && $addPerson($p['person'], $id);
        }
        foreach ($F as $id => $f) {
            $f['home'] && $addHome($f['home'], $id);
        }
        $same = fn (array $a, array $b, int $apart = 0) => $a['name'] !== '' && $a['name'] === $b['name'] && $a['year'] && $b['year'] && abs($a['year'] - $b['year']) <= $apart;
        // A shared person that this row may join: none of their rows is from the same program.
        $fits = function (int $person, int $source, int $apart) use (&$people, &$P, $same) {
            $ok = false;
            foreach ($people[$person] as $other) {
                if ($P[$other]['program'] === $P[$source]['program']) {
                    return 0;
                }
                $ok = $ok || $same($P[$other], $P[$source], $apart);
            }

            return ! $ok ? 0 : 1 + (int) collect($people[$person])->contains(fn ($o) => $P[$o]['father'] !== '' && $P[$o]['father'] === $P[$source]['father']);
        };
        $best = function (iterable $persons, int $source, int $apart) use ($fits) {
            [$top, $found] = [0, null];
            foreach ($persons as $person) {
                $score = $fits($person, $source, $apart);
                if ($score > $top) {
                    [$top, $found] = [$score, $person];
                }
            }

            return $found;
        };

        $nextHome = (int) DB::table('households')->max('id');
        $nextPerson = (int) DB::table('persons')->max('id');
        $newHomes = $newPeople = $setHome = $setPerson = [];
        foreach ($order as $program) {
            foreach ($F as $id => $f) {
                if ($f['program'] !== $program || $f['home']) {
                    continue;
                }
                $home = null;
                $top = 1;
                foreach (array_keys($byBooklet[$f['booklet']] ?? []) as $candidate) {
                    if (isset($homes[$candidate]['programs'][$program])) {
                        continue;
                    }
                    $hits = 0;
                    foreach ($kin[$id] ?? [] as [$s]) {
                        $hits += (int) ($best(array_keys($homes[$candidate]['people']), $s, 0) !== null);
                    }
                    if ($hits > $top) {
                        [$home, $top] = [$candidate, $hits];
                    }
                }
                if ($home) {
                    $n['joined_families']++;
                } else {
                    $home = ++$nextHome;
                    $newHomes[] = ['id' => $home, 'uuid' => Records::uuid(), 'created_at' => now(), 'updated_at' => now()] + Records::household([$f['row']]);
                    $n['new_families']++;
                }
                $setHome[$home][] = $id;
                foreach ($kin[$id] ?? [] as [$s, $relation]) {
                    if ($P[$s]['person']) {
                        continue;
                    }
                    $key = $P[$s]['key'];
                    $person = $best(array_keys($homes[$home]['people'] ?? []), $s, 0) ?? ($key && ! isset($filler[$key]) ? $best(array_keys($byKey[$key] ?? []), $s, 1) : null);
                    if ($person) {
                        $n['joined_persons']++;
                    } else {
                        $person = ++$nextPerson;
                        $newPeople[] = ['id' => $person, 'uuid' => Records::uuid(), 'household_id' => $home, 'relation' => (string) $relation, 'created_at' => now(), 'updated_at' => now()] + Records::person([$P[$s]['row']]);
                        $n['new_persons']++;
                    }
                    $P[$s]['person'] = $person;
                    $P[$s]['row'] = null;
                    $setPerson[$person][] = $s;
                    $addPerson($person, $s);
                }
                $F[$id]['home'] = $home;
                $F[$id]['row'] = null;
                $addHome($home, $id);
            }
        }
        // Someone recorded alone (a student) belongs in the family another program knows them in.
        $alone = fn (int $id) => ! $F[$id]['booklet'] && count($kin[$id] ?? []) === 1;
        $real = $into = $used = [];
        foreach ($F as $id => $f) {
            if (! $alone($id)) {
                foreach ($kin[$id] ?? [] as [$s]) {
                    $real[$P[$s]['person']] ??= $f['home'];
                }
            }
        }
        foreach ($F as $id => $f) {
            $home = $alone($id) ? ($real[$P[$kin[$id][0][0]]['person']] ?? $f['home']) : $f['home'];
            if ($home !== $f['home']) {
                $into[$f['home']] = $home;
                $setHome[$f['home']] = array_diff($setHome[$f['home']] ?? [], [$id]);
                $setHome[$home][] = $id;
                $setPerson[$P[$kin[$id][0][0]]['person']] ??= [];
            }
            $used[$home] = true;
        }
        $n['new_families'] -= count($newHomes);
        $newHomes = array_values(array_filter($newHomes, fn ($r) => isset($used[$r['id']])));
        $n['new_families'] += count($newHomes);
        foreach ($newPeople as &$row) {
            $row['household_id'] = $into[$row['household_id']] ?? $row['household_id'];
        }
        unset($row);
        foreach (array_chunk($newHomes, 1000) as $rows) {
            DB::table('households')->insert($rows);
        }
        foreach (array_chunk($newPeople, 1000) as $rows) {
            DB::table('persons')->insert($rows);
        }
        $this->persons = array_keys($setPerson);
        $made = fn (array $rows) => array_flip(array_column($rows, 'id'));
        [$homesMade, $peopleMade] = [$made($newHomes), $made($newPeople)];
        $this->joinedHouseholds = array_keys(array_filter($setHome, fn ($rows, $id) => count($rows) > 1 || ! isset($homesMade[$id]), ARRAY_FILTER_USE_BOTH));
        $this->joinedPersons = array_keys(array_filter($setPerson, fn ($rows, $id) => count($rows) > 1 || ! isset($peopleMade[$id]), ARRAY_FILTER_USE_BOTH));
        $this->assign('source_families', 'household_id', $setHome);
        $this->assign('source_persons', 'person_id', $setPerson);

        return $n;
    }

    /** Many small updates in few statements. */
    private function assign(string $table, string $column, array $sets): void
    {
        $pairs = [];
        foreach ($sets as $to => $ids) {
            foreach ($ids as $id) {
                $pairs[$id] = $to;
            }
        }
        foreach (array_chunk($pairs, 1000, true) as $part) {
            $case = implode(' ', array_map(fn ($id, $to) => "when $id then $to", array_keys($part), $part)); // integers only
            DB::table($table)->whereIn('id', array_keys($part))->update([$column => DB::raw("case id $case end")]);
        }
    }

    private function fillers(array $people): array
    {
        $count = [];
        foreach ($people as $p) {
            if ($p['key']) {
                $count[$p['key']][$p['program']] = ($count[$p['key']][$p['program']] ?? 0) + 1;
            }
        }

        return array_filter($count, fn ($c) => max($c) > self::FILLER);
    }

    /** Pairs that may be the same record. A pair once answered is never asked again. */
    private function questions(): int
    {
        $programs = [];
        foreach (DB::table('person_program')->cursor() as $r) {
            $programs[$r->person_id][] = $r->program_id;
        }
        $homePrograms = $kin = $homesOf = [];
        foreach (DB::table('source_families')->whereNotNull('household_id')->whereNotNull('booklet_key')->cursor() as $r) {
            $homePrograms[$r->household_id][] = $r->program_id;
        }
        foreach (DB::table('household_person')->cursor() as $r) {
            $kin[$r->household_id][] = $r->person_id;
            $homesOf[$r->person_id][$r->household_id] = true;
        }
        $people = $byKey = $byName = $city = $byBooklet = [];
        foreach (DB::table('persons')->select('id', 'first_name', 'father_name', 'last_name', 'birth_date', 'national_key')->cursor() as $r) {
            if (! isset($programs[$r->id])) {
                continue;
            }
            $name = Identity::name("$r->first_name $r->last_name");
            $year = $r->birth_date ? substr($r->birth_date, 0, 4) : '';
            $people[$r->id] = [$name.$year, $r->national_key];
            if ($r->national_key) {
                $byKey[$r->national_key][] = $r->id;
            }
            if ($year && ($father = Identity::name($r->father_name))) {
                $byName["$name|$father|$year"][] = $r->id;
            }
        }
        foreach (DB::table('households')->select('id', 'city', 'booklet_key')->cursor() as $r) {
            $city[$r->id] = $r->city;
            if (strlen((string) $r->booklet_key) >= 5 && isset($homePrograms[$r->id])) {
                $byBooklet[$r->booklet_key][] = $r->id;
            }
        }
        $rows = $askedHomes = [];
        $ask = function (string $kind, int $a, int $b, array $pa, array $pb, string $town, string $reason, int $score) use (&$rows) {
            [$a, $b, $pa, $pb] = $a < $b ? [$a, $b, $pa, $pb] : [$b, $a, $pb, $pa];
            $rows["$kind-$a-$b"] ??= ['kind' => $kind, 'left_id' => $a, 'right_id' => $b, 'left_program_id' => $pa[0], 'right_program_id' => $pb[0], 'city' => $town, 'reason' => $reason, 'score' => $score, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()];
        };
        foreach ($byBooklet as $ids) {
            foreach ($this->pairs($ids, $homePrograms) as [$a, $b]) {
                $hits = count(array_intersect(array_map(fn ($p) => $people[$p][0] ?? '-', $kin[$a] ?? []), array_map(fn ($p) => $people[$p][0] ?? '=', $kin[$b] ?? [])));
                $ask('family', $a, $b, $homePrograms[$a], $homePrograms[$b], $city[$a], 'booklet', $hits ? 80 : 40);
                $askedHomes[min($a, $b).'-'.max($a, $b)] = true;
            }
        }
        $inAsked = function (int $a, int $b) use ($homesOf, &$askedHomes) {
            foreach (array_keys($homesOf[$a] ?? []) as $x) {
                foreach (array_keys($homesOf[$b] ?? []) as $y) {
                    if (isset($askedHomes[min($x, $y).'-'.max($x, $y)])) {
                        return true;
                    }
                }
            }

            return false;
        };
        $town = fn (int $p) => $city[array_key_first($homesOf[$p] ?? [])] ?? 'غير محدد';
        foreach ($byKey as $ids) {
            foreach ($this->pairs($ids, $programs) as [$a, $b]) {
                $inAsked($a, $b) || $ask('person', $a, $b, $programs[$a], $programs[$b], $town($a), 'number', 70);
            }
        }
        foreach ($byName as $ids) {
            foreach ($this->pairs($ids, $programs) as [$a, $b]) {
                [$ka, $kb] = [$people[$a][1], $people[$b][1]];
                if (! ($ka && $kb && $ka !== $kb) && ! $inAsked($a, $b)) {
                    $ask('person', $a, $b, $programs[$a], $programs[$b], $town($a), 'name', 60);
                }
            }
        }
        // Open questions that no longer hold are dropped; answered ones stay.
        $kept = 0;
        $new = [];
        $open = DB::table('match_reviews')->get(['id', 'kind', 'left_id', 'right_id', 'status'])->keyBy(fn ($r) => "$r->kind-$r->left_id-$r->right_id");
        foreach ($rows as $key => $row) {
            isset($open[$key]) ? $kept += (int) ($open[$key]->status === 'pending') : $new[] = $row;
        }
        foreach (array_chunk($open->filter(fn ($r, $k) => $r->status === 'pending' && ! isset($rows[$k]))->pluck('id')->all(), 1000) as $ids) {
            DB::table('match_reviews')->whereIn('id', $ids)->delete();
        }
        foreach (array_chunk($new, 1000) as $part) {
            DB::table('match_reviews')->insert($part);
        }

        return $kept + count($new);
    }

    /** Pairs of a small group whose programs do not overlap. A large group is a filler value. */
    private function pairs(array $ids, array $programs): iterable
    {
        if (count($ids) > 4) {
            return;
        }
        foreach ($ids as $i => $a) {
            foreach (array_slice($ids, $i + 1) as $b) {
                if (! array_intersect($programs[$a], $programs[$b])) {
                    yield [$a, $b];
                }
            }
        }
    }
}
