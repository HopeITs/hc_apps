<?php

namespace App\Services\Programs;

/** Relief: one mobile and one address for the whole family; the mobile counts as that of the person who receives the aid. */
class ReliefSource extends Source
{
    public function key(): string
    {
        return 'relief';
    }

    public function families(): iterable
    {
        return $this->db()->table('families as f')->whereNull('f.deleted_at')->join('centers as ce', 'ce.id', '=', 'f.center_id')->leftJoin('cities as c', 'c.id', '=', 'f.city_id')
            ->leftJoinSub($this->current()->groupBy('m.family_id')->selectRaw('m.family_id, coalesce(min(case when m.is_receiver = 1 then m.person_id end), min(m.person_id)) as head'), 'h', 'h.family_id', '=', 'f.id')
            ->selectRaw('f.id as ref, h.head as head_ref, f.booklet_number, coalesce(c.name_ar, ce.name_ar) as city, f.address')->orderBy('f.id')->cursor();
    }

    public function persons(): iterable
    {
        return $this->db()->table('people as p')->whereNull('p.deleted_at')
            ->leftJoinSub($this->current()->join('families as f', 'f.id', '=', 'm.family_id')->whereNull('f.deleted_at')->where('m.is_receiver', 1)->groupBy('m.person_id')
                ->selectRaw('m.person_id, min(m.family_id) as family_id'), 'h', 'h.person_id', '=', 'p.id')
            ->leftJoin('families as f', 'f.id', '=', 'h.family_id')
            ->selectRaw('p.id as ref, f.id as mobile_ref, p.first_name, p.father_name, p.last_name, p.birth_date, p.national_number, f.mobile')->orderBy('p.id')->cursor();
    }

    public function members(): iterable
    {
        return $this->current()->leftJoin('relations as r', 'r.id', '=', 'm.relation_id')->orderBy('m.id')
            ->selectRaw('m.family_id as family_ref, m.person_id as person_ref, r.name_ar as relation, m.is_receiver as is_head')->cursor();
    }

    protected function cell(string $field): ?array
    {
        return in_array($field, ['booklet_number', 'address', 'mobile'], true) ? ['families', $field] : ['people', $field];
    }

    private function current()
    {
        return $this->db()->table('family_members as m')->whereNull('m.deleted_at')->whereNull('m.left_on');
    }
}
