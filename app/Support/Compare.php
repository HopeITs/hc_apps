<?php

namespace App\Support;

use App\Models\Household;
use App\Models\Person;

/** Rows of [label, left, right, equal?] for two records shown side by side. */
class Compare
{
    public static function families(Household $a, Household $b): array
    {
        $member = fn (Person $p) => Identity::name("$p->first_name $p->last_name").$p->birth_date?->format('Y');
        [$left, $right] = [$a->persons->map($member), $b->persons->map($member)];
        $list = fn (Household $h, $other) => $h->persons->map(fn (Person $p) => ($other->contains($member($p)) ? '✓ ' : '').self::fullName($p).($p->birth_date ? ' · '.$p->birth_date->format('Y') : ''))->join("\n");

        return [
            self::row('رقم الدفتر', $a->booklet_number, $b->booklet_number, fn ($v) => (string) Identity::booklet($v)),
            self::row('المدينة', __($a->city), __($b->city)),
            self::row('العنوان', $a->address, $b->address),
            ['الأفراد', $list($a, $right), $list($b, $left), false],
        ];
    }

    public static function persons(Person $a, Person $b): array
    {
        $family = fn (Person $p) => $p->households->first()?->persons->reject(fn ($m) => $m->id === $p->id)->take(6)->map(fn ($m) => self::fullName($m))->join("\n");

        return [
            self::row('الاسم والكنية', "$a->first_name $a->last_name", "$b->first_name $b->last_name"),
            self::row('اسم الأب', $a->father_name, $b->father_name),
            self::row('تاريخ الميلاد', $a->birthText(), $b->birthText(), fn ($v) => substr((string) $v, 0, 4)),
            self::row('الرقم الوطني', $a->national_number, $b->national_number, fn ($v) => (string) Identity::national($v)),
            self::row('الموبايل', $a->mobile, $b->mobile, fn ($v) => Identity::digits($v)),
            self::row('رقم الدفتر', $a->households->first()?->booklet_number, $b->households->first()?->booklet_number, fn ($v) => (string) Identity::booklet($v)),
            ['أفراد العائلة', $family($a), $family($b), false],
        ];
    }

    private static function row(string $label, ?string $x, ?string $y, ?callable $key = null): array
    {
        $key ??= fn ($v) => Identity::name($v);

        return [$label, $x, $y, $key($x) !== '' && $key($x) === $key($y)];
    }

    private static function fullName(Person $p): string
    {
        return trim(preg_replace('/\s+/u', ' ', "$p->first_name $p->father_name $p->last_name"));
    }
}
