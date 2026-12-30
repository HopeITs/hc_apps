<?php

namespace Database\Seeders;

use App\Models\Household;
use App\Models\Person;
use App\Models\Program;
use App\Models\User;
use App\Services\SharedEdits;
use Illuminate\Database\Seeder;

/** Invented families and one account per role, for trying the site. Refuses a production server. */
class SyntheticSeeder extends Seeder
{
    public function run(SharedEdits $edits): void
    {
        $password = (string) config('hope.seed_password');
        if (app()->isProduction() || config('hope.data_notice') !== 'synthetic') {
            throw new \RuntimeException('Invented data never goes to a production server.');
        }
        if (strlen($password) < 12) {
            throw new \RuntimeException('Set SEED_ACCOUNT_PASSWORD (12 characters or more) in .env first.');
        }
        if (Household::exists()) {
            $this->command?->warn('Families exist already: nothing added.');

            return;
        }
        $this->call(DatabaseSeeder::class);
        $program = Program::pluck('id', 'key');

        $accounts = [
            ['director', 'المدير العام', 'director', []],
            ['board', 'عضو مجلس الإدارة', 'board', []],
            ['micro.entry', 'مدخل بيانات المشاريع', 'program', ['micro' => ['entry', 'حلب']]],
            ['relief.manager', 'مدير الإغاثة', 'program', ['relief' => ['manager', null]]],
            ['relief.entry', 'مدخل بيانات الإغاثة', 'program', ['relief' => ['entry', 'حلب']]],
            ['both.entry', 'مدخل بيانات في برنامجين', 'program', ['micro' => ['entry', 'حمص'], 'relief' => ['entry', 'حمص']]],
        ];
        foreach ($accounts as [$username, $name, $role, $links]) {
            $user = User::updateOrCreate(['username' => $username], ['name' => $name, 'role' => $role, 'password' => $password]);
            $user->programs()->sync(collect($links)->mapWithKeys(fn ($v, $k) => [$program[$k] => ['role' => $v[0], 'city' => $v[1]]])->all());
        }

        $this->family($program, '104233', 'حلب', 'السليمانية', 'حداد', [
            ['سمير', 'جورج', 'رب الأسرة', '1972-04-11', ['relief', 'micro']], ['هالة', 'الياس', 'الزوجة', '1976-09-02', ['relief']],
            ['جورج', 'سمير', 'الابن', '2004-02-18', ['relief', 'study', 'disc']], ['مايا', 'سمير', 'الابنة', '2014-06-25', ['relief', 'children']],
        ]);
        mt_srand(2026);
        $pick = fn (array $a) => $a[mt_rand(0, count($a) - 1)];
        $men = ['جوزيف', 'نبيل', 'فادي', 'عماد', 'رامي', 'سليم', 'توفيق', 'بشار', 'وليد', 'كميل'];
        $women = ['ريتا', 'سلوى', 'نجوى', 'ميرنا', 'رولا', 'لينا', 'سميرة', 'جمانة'];
        $last = ['خوري', 'نجار', 'صباغ', 'عطية', 'بشارة', 'سمعان', 'قسيس', 'معلوف', 'شاهين', 'حنا'];
        $streets = ['حلب' => ['العزيزية', 'الميدان', 'السريان'], 'حمص' => ['الحميدية', 'الأرمن', 'باب السباع'], 'دمشق' => ['باب توما', 'جرمانا'], 'اللاذقية' => ['الصليبة', 'الزراعة']];
        for ($i = 0; $i < 40; $i++) {
            $city = $pick(array_keys($streets));
            $links = $pick([['relief'], ['micro'], ['relief', 'micro'], ['relief', 'micro']]);
            $father = $pick($men);
            $people = [[$father, $pick($men), 'رب الأسرة', mt_rand(1955, 1988).'-01-01', $links], [$pick($women), $pick($men), 'الزوجة', mt_rand(1960, 1992).'-05-'.mt_rand(10, 28), [$links[0]]]];
            for ($k = mt_rand(0, 3); $k > 0; $k--) {
                $boy = mt_rand(0, 1);
                $people[] = [$boy ? $pick($men) : $pick($women), $father, $boy ? 'الابن' : 'الابنة', mt_rand(2000, 2018).'-0'.mt_rand(1, 9).'-15', array_values(array_unique([$links[0], ...(mt_rand(0, 3) ? [] : ['study'])]))];
            }
            $this->family($program, (string) (200100 + $i * 7), $city, $pick($streets[$city]), $pick($last), $people);
        }

        // Two open examples, so the requests page is not empty.
        $family = Household::where('booklet_key', '104233')->first();
        $micro = User::where('username', 'micro.entry')->first();
        $edits->propose($micro, $family, $family->persons[0], 'last_name', 'الحداد')
            ->comments()->create(['user_id' => $micro->id, 'body' => 'هكذا الكنية على الهوية الجديدة.']);
        $edits->propose($micro, $family, $family->persons[0], 'mobile', '0900000222');
    }

    private function family($program, string $booklet, string $city, string $address, string $last, array $people): void
    {
        $house = Household::create(['booklet_number' => $booklet, 'city' => $city, 'address' => $address]);
        foreach ($people as $i => [$first, $father, $relation, $birth, $links]) {
            // Numbers that start with 99 belong to no province: they can never be a real person's.
            $person = Person::create(['household_id' => $house->id, 'relation' => $relation, 'first_name' => $first, 'father_name' => $father, 'last_name' => $last, 'birth_date' => $birth, 'birth_year_only' => str_ends_with($birth, '-01-01'),
                'national_number' => $i < 2 ? sprintf('99%06d%03d', $house->id * 137, $i + 1) : null, 'mobile' => $i === 0 ? '0900'.sprintf('%06d', $house->id * 111) : null]);
            $person->programs()->attach(array_map(fn ($k) => $program[$k], $links));
        }
    }
}
