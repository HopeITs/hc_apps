<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** The programs themselves: safe on every server, and safe to run again. */
class DatabaseSeeder extends Seeder
{
    public const PROGRAMS = [
        ['micro', 'المشاريع الصغيرة', 'تمويل مشاريع العائلات ومتابعتها', 'micro.svg', 'https://mp.hcsyria-apps.org', 2018, true],
        ['relief', 'الإغاثة', 'المساعدات النقدية والعينية للعائلات', 'relief.svg', 'https://relief.hcsyria-apps.org', 2018, true],
        ['study', 'Study Zone', 'مراكز دراسة للطلاب', 'study-zone.svg', 'https://sz.hcsyria-apps.org', 2013, true],
        ['disc', 'DISC', 'تدريب الخريجين الجدد وتشغيلهم', 'disc.svg', null, 2016, false],
        ['children', 'جامعة الأطفال', 'علوم وبرمجة للأعمار من 6 إلى 16', 'children-university.svg', null, 2022, false],
        ['leap', 'LEAP', 'إعداد القادة الشباب', 'leap.svg', null, 2024, false],
    ];

    public function run(): void
    {
        // School to School and Rehabilitation have no system. Add them to the list above if that changes.
        $gone = Program::whereNotIn('key', array_column(self::PROGRAMS, 0))->whereNotIn('id', DB::table('person_program')->select('program_id'))->pluck('id');
        DB::table('program_user')->whereIn('program_id', $gone)->delete();
        Program::whereIn('id', $gone)->delete();
        foreach (self::PROGRAMS as $i => [$key, $name, $purpose, $logo, $url, $since, $connected]) {
            Program::updateOrCreate(['key' => $key], ['name' => $name, 'purpose' => $purpose, 'logo' => $logo, 'url' => $url, 'since' => $since, 'is_connected' => $connected, 'position' => $i]);
        }
    }
}
