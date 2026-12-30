<?php

namespace App\Services\Programs;

/** Study Zone: students only. Each one is a family of one until matched with a relative's program. */
class StudySource extends Source
{
    private const PEOPLE = 'hcsz_students';

    public function key(): string
    {
        return 'study';
    }

    public function families(): iterable
    {
        foreach ($this->db()->table(self::PEOPLE.' as s')->leftJoin('hcsz_streets as t', 't.id', '=', 's.street_id')->leftJoin('hcsz_cities as c', 'c.id', '=', 't.city_id')
            ->select(['s.id as ref', 's.id as head_ref', 'c.id as city_id', 'c.name as city', 's.address'])->orderBy('s.id')->cursor() as $row) {
            $city = json_decode((string) $row->city, true)['ar'] ?? null;
            $row->city = ! $city || ! $row->city_id ? 'غير محدد' : $city;
            $row->booklet_number = null;
            yield $row;
        }
    }

    public function persons(): iterable
    {
        return $this->db()->table(self::PEOPLE)->orderBy('id')
            ->selectRaw('id as ref, id as mobile_ref, firstname as first_name, father_name, lastname as last_name, year_of_birth as birth_date, national_number, phone as mobile')->cursor();
    }

    public function members(): iterable
    {
        return $this->db()->table(self::PEOPLE)->orderBy('id')->selectRaw('id as family_ref, id as person_ref, null as relation, 1 as is_head')->cursor();
    }

    protected function cell(string $field): ?array
    {
        $column = ['first_name' => 'firstname', 'father_name' => 'father_name', 'last_name' => 'lastname', 'birth_date' => 'year_of_birth', 'national_number' => 'national_number', 'mobile' => 'phone', 'address' => 'address'][$field] ?? null;

        return $column ? [self::PEOPLE, $column] : null;
    }
}
