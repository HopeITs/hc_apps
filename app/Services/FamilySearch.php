<?php

namespace App\Services;

use App\Models\Household;
use App\Models\Person;
use App\Support\Identity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** One box: booklet number, national number, or a name with an optional birth year. */
class FamilySearch
{
    public const LIMIT = 20;

    public function find(string $text): Collection
    {
        $digits = Identity::digits($text);
        $words = array_filter(explode(' ', Identity::name($text)), fn ($w) => $w !== '' && ! ctype_digit(Identity::digits($w) ?: 'x'));

        if ($words === []) {
            if (strlen($digits) < 4) {
                return collect();
            }

            $people = Person::where('national_key', Identity::national($digits) ?? $digits)->orWhere('mobile', $digits);

            return $this->load(Household::whereIn('id', $this->homes($people))->orWhere(fn ($q) => $q->where('booklet_key', Identity::booklet($digits))->whereHas('persons')));
        }

        $year = preg_match('/(?<!\d)(19|20)\d{2}(?!\d)/', strtr($text, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩'), str_split('0123456789'))), $m) ? (int) $m[0] : null;

        $people = Person::query();
        foreach ($words as $word) {
            $people->where('search_name', 'like', '%'.addcslashes($word, '%_\\').'%');
        }
        if ($year) {
            $people->whereBetween('birth_date', ["$year-01-01", "$year-12-31"]);
        }

        return $this->load(Household::whereIn('id', $this->homes($people)));
    }

    /** People first, then their families: one pass over the names instead of one per family. */
    private function homes($people): array
    {
        return DB::table('household_person')->whereIn('person_id', $people->orderBy('id')->limit(self::LIMIT * 5)->pluck('id'))->distinct()->pluck('household_id')->all();
    }

    private function load($query): Collection
    {
        return $query->with('persons.programs')->orderBy('id')->limit(self::LIMIT)->get();
    }
}
