<?php

namespace Tests;

use App\Console\Commands\ImportMetrics;
use App\Models\Household;
use App\Models\User;
use Database\Seeders\SyntheticSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected const PASSWORD = 'only-for-tests-1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['hope.seed_password' => self::PASSWORD, 'hope.data_notice' => 'synthetic', 'hope.edit_here' => true]);
        $this->seed(SyntheticSeeder::class);
    }

    protected function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    protected function family(string $booklet = '104233'): Household
    {
        return Household::where('booklet_key', $booklet)->firstOrFail();
    }

    protected function snapshot(): void
    {
        $data = ['year' => 2027, 'dates' => (object) [], 'asOf' => ['micro' => '2027-02-04', 'relief' => '2027-02-28', 'sz' => '2027-02-03'], 'span' => ['known' => ['micro' => '2027-02-04']]] + array_fill_keys(ImportMetrics::KEYS, []);
        file_put_contents($file = tempnam(sys_get_temp_dir(), 'm'), json_encode($data));
        $this->artisan('metrics:import', ['file' => $file])->assertSuccessful();
        unlink($file);
    }
}
