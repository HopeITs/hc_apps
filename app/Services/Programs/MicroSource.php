<?php

namespace App\Services\Programs;

/** Micro Projects: the mobile and address belong to each person; a family is a booklet number. */
class MicroSource extends Source
{
    private const HEAD = 1; // relations: مستفيد

    public function key(): string
    {
        return 'micro';
    }

    public function families(): iterable
    {
        yield from $this->db()->table('families as f')->join('cities as c', 'c.id', '=', 'f.city_id')->whereNull('f.deleted_at')
            ->joinSub($this->db()->table('family_members')->whereNull('deleted_at')->groupBy('family_id')
                ->selectRaw('family_id, coalesce(min(case when relation_id = '.self::HEAD.' then person_id end), min(person_id)) as head'), 'h', 'h.family_id', '=', 'f.id')
            ->leftJoin('people as p', 'p.id', '=', 'h.head')
            ->selectRaw('f.id as ref, h.head as head_ref, f.family_number as booklet_number, c.name_ar as city, p.home_address as address')->orderBy('f.id')->cursor();
        // A person without a family still has one record of their own.
        yield from $this->alone()->join('cities as c', 'c.id', '=', 'p.city_id')
            ->selectRaw("concat('P', p.id) as ref, p.id as head_ref, null as booklet_number, c.name_ar as city, p.home_address as address")->orderBy('p.id')->cursor();
    }

    public function persons(): iterable
    {
        return $this->db()->table('people')->whereNull('deleted_at')->orderBy('id')
            ->selectRaw('id as ref, id as mobile_ref, first_name, father_name, last_name, birth_date, national_number, mobile')->cursor();
    }

    public function members(): iterable
    {
        yield from $this->db()->table('family_members as m')->join('families as f', 'f.id', '=', 'm.family_id')->whereNull('m.deleted_at')->whereNull('f.deleted_at')
            ->leftJoin('relations as r', 'r.id', '=', 'm.relation_id')->orderBy('m.id')
            ->selectRaw('m.family_id as family_ref, m.person_id as person_ref, r.name_ar as relation, case when m.relation_id = '.self::HEAD.' then 1 else 0 end as is_head')->cursor();
        yield from $this->alone()->selectRaw("concat('P', p.id) as family_ref, p.id as person_ref, null as relation, 1 as is_head")->orderBy('p.id')->cursor();
    }

    /** "P…" is our own mark for a person without a family there, so there is no booklet to write. */
    public function keeps(string $field, string $ref): bool
    {
        return ! ($field === 'booklet_number' && str_starts_with($ref, 'P'));
    }

    protected function cell(string $field): ?array
    {
        return match ($field) {
            'booklet_number' => ['families', 'family_number'],
            'address' => ['people', 'home_address'],
            default => ['people', $field],
        };
    }

    private function alone()
    {
        return $this->db()->table('people as p')->whereNull('p.deleted_at')->whereNotExists(fn ($q) => $q->selectRaw('1')->from('family_members as m')
            ->join('families as f', 'f.id', '=', 'm.family_id')->whereColumn('m.person_id', 'p.id')->whereNull('m.deleted_at')->whereNull('f.deleted_at'));
    }
}
