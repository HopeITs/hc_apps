<?php

namespace Tests\Feature;

use App\Models\ChangeRequest;
use App\Models\Delivery;
use App\Models\Household;
use App\Models\MatchReview;
use App\Models\Person;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The three programs are small invented databases with the real programs' columns. */
class RegistryTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['hope.data_notice' => 'copy', 'hope.edit_here' => true, 'hope.push' => true]);
        foreach (['micro', 'relief', 'study'] as $key) {
            config(["database.connections.$key" => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
            DB::purge($key);
        }
        $this->seed(DatabaseSeeder::class);
        $this->programs();
    }

    private function programs(): void
    {
        $dates = function ($t) {
            $t->dateTime('updated_at')->nullable();
            $t->dateTime('deleted_at')->nullable();
        };
        $people = function ($t) use ($dates) {
            $t->id();
            foreach (['first_name', 'father_name', 'last_name', 'birth_date', 'national_number', 'mobile', 'home_address'] as $c) {
                $t->string($c)->nullable();
            }
            $t->integer('city_id')->default(1);
            $dates($t);
        };
        foreach (['micro', 'relief'] as $key) {
            $s = Schema::connection($key);
            $s->create('people', $people);
            $s->create('cities', fn ($t) => [$t->id(), $t->string('name_ar')]);
            $s->create('centers', fn ($t) => [$t->id(), $t->string('name_ar')]);
            $s->create('relations', fn ($t) => [$t->id(), $t->string('name_ar')]);
            $s->create('families', function ($t) use ($dates) {
                $t->id();
                $t->integer('city_id')->nullable();
                $t->integer('center_id')->default(1);
                foreach (['family_number', 'booklet_number', 'address', 'mobile'] as $c) {
                    $t->string($c)->nullable();
                }
                $dates($t);
            });
            $s->create('family_members', function ($t) use ($dates) {
                $t->id();
                $t->integer('family_id');
                $t->integer('person_id');
                $t->integer('relation_id')->nullable();
                $t->boolean('is_receiver')->default(false);
                $t->date('left_on')->nullable();
                $dates($t);
            });
            DB::connection($key)->table('cities')->insert(['id' => 1, 'name_ar' => 'حلب']);
            DB::connection($key)->table('centers')->insert(['id' => 1, 'name_ar' => 'حلب']);
        }
        DB::connection('micro')->table('relations')->insert([['id' => 1, 'name_ar' => 'مستفيد'], ['id' => 2, 'name_ar' => 'زوج/ة']]);
        DB::connection('relief')->table('relations')->insert([['id' => 3, 'name_ar' => 'ابن/ة'], ['id' => 22, 'name_ar' => 'زوج/ة']]);
        $s = Schema::connection('study');
        $s->create('hcsz_cities', fn ($t) => [$t->id(), $t->string('name')]);
        $s->create('hcsz_streets', fn ($t) => [$t->id(), $t->integer('city_id')]);
        $s->create('hcsz_students', function ($t) {
            $t->string('id')->primary();
            foreach (['firstname', 'father_name', 'lastname', 'year_of_birth', 'phone', 'address'] as $c) {
                $t->string($c)->nullable();
            }
            $t->string('national_number')->nullable()->unique();
            $t->integer('street_id')->nullable();
            $t->dateTime('updated_at')->nullable();
        });
        DB::connection('study')->table('hcsz_cities')->insert(['id' => 3, 'name' => '{"ar":"حلب"}']);
        DB::connection('study')->table('hcsz_streets')->insert(['id' => 1, 'city_id' => 3]);

        // Same family, certain: booklet (one side lost its zero) and two members.
        $this->family('micro', '0104233', [['سمير', 'جورج', 'حداد', '1972-01-01', '02010000001', '0900000111'], ['منى', 'الياس', 'خوري', '1975-01-01', null, null]]);
        $this->family('relief', '104233', [['سمير', 'جورج', 'حداد', '1972-05-04', '2010000001', '0900000222'], ['منى', 'الياس', 'خوري', '1975-02-03', '02010000002', null], ['يارا', 'سمير', 'حداد', '2004-01-01', '2010000003', null]]);
        // Same booklet, only one member fits: a question.
        $this->family('micro', '555666', [['رامي', 'حنا', 'عيسى', '1960-01-01', null, null], ['ليلى', 'بطرس', 'نجار', '1965-01-01', null, null]]);
        $this->family('relief', '555666', [['رامي', 'حنا', 'عيسى', '1960-01-01', null, null], ['هبة', 'فؤاد', 'صباغ', '1990-01-01', null, null]]);
        // Same number, another name: a question.
        $this->family('micro', '777888', [['نبيل', 'سليم', 'قطان', '1980-01-01', '02010000009', null]]);
        $this->family('relief', '999111', [['فادي', 'سليم', 'قطان', '1980-01-01', '02010000009', null]]);
        // A student known by number to Relief.
        DB::connection('study')->table('hcsz_students')->insert(['id' => 'st-1', 'firstname' => 'يارا', 'father_name' => 'سمير', 'lastname' => 'حداد', 'year_of_birth' => '2004-01-01', 'national_number' => '02010000003', 'phone' => '0933', 'address' => 'العزيزية', 'street_id' => 1]);
    }

    private function family(string $key, string $booklet, array $members): void
    {
        $db = DB::connection($key);
        $family = $db->table('families')->insertGetId(['city_id' => 1, $key === 'micro' ? 'family_number' : 'booklet_number' => $booklet, 'mobile' => $key === 'relief' ? $members[0][5] : null, 'address' => $key === 'relief' ? 'الميدان' : null]);
        foreach ($members as $i => $m) {
            $person = $db->table('people')->insertGetId(array_combine(['first_name', 'father_name', 'last_name', 'birth_date', 'national_number', 'mobile'], $key === 'micro' ? $m : [...array_slice($m, 0, 5), null]) + ['home_address' => $key === 'micro' ? 'العزيزية' : null]);
            $db->table('family_members')->insert(['family_id' => $family, 'person_id' => $person, 'relation_id' => $key === 'micro' ? min($i + 1, 2) : ($i ? 22 : null), 'is_receiver' => $key === 'relief' && $i === 0]);
        }
    }

    private function sync(): void
    {
        $this->artisan('registry:sync')->assertSuccessful();
    }

    private function user(string $name, string $role, array $links = []): User
    {
        $user = User::create(['username' => $name, 'name' => $name, 'role' => $role, 'password' => 'only-for-tests-1', 'locale' => 'ar', 'theme' => 'auto', 'is_active' => true]);
        foreach ($links as $key => $pivot) {
            $user->programs()->attach(Program::where('key', $key)->value('id'), $pivot);
        }

        return $user;
    }

    private function samir(): Person
    {
        return Person::where('national_key', '02010000001')->sole();
    }

    private function haddad(): Household
    {
        return Household::where('booklet_key', '104233')->sole();
    }

    public function test_certain_families_join_and_a_student_moves_into_the_family(): void
    {
        $this->sync();
        $family = $this->haddad();
        $this->assertSame(['سمير', 'منى', 'يارا'], $family->persons->pluck('first_name')->sort()->values()->all());
        $this->assertSame(['micro', 'relief'], $this->samir()->programs->pluck('key')->all());
        $this->assertSame('1972-05-04', $this->samir()->birthText()); // a full date beats a year
        $this->assertSame(['relief', 'study'], Person::where('first_name', 'يارا')->sole()->programs->pluck('key')->all());
        $this->assertSame(1, Person::where('first_name', 'يارا')->sole()->households()->count());
    }

    public function test_weak_matches_become_questions_and_running_again_changes_nothing(): void
    {
        $this->sync();
        $this->assertSame(['family/booklet', 'person/number'], MatchReview::orderBy('kind')->get()->map(fn ($r) => "$r->kind/$r->reason")->all());
        $before = [Person::count(), Household::count(), MatchReview::count(), Person::max('updated_at')];
        $this->travel(1)->hours();
        $this->sync();
        $this->assertEquals($before, [Person::count(), Household::count(), MatchReview::count(), Person::max('updated_at')]);
    }

    public function test_a_new_value_in_a_program_arrives_and_a_removed_person_leaves(): void
    {
        $this->sync();
        DB::connection('micro')->table('people')->where('first_name', 'سمير')->update(['mobile' => '0955555555']);
        DB::connection('relief')->table('people')->where('first_name', 'هبة')->update(['deleted_at' => now()]);
        DB::connection('relief')->table('family_members')->where('person_id', DB::connection('relief')->table('people')->where('first_name', 'هبة')->value('id'))->update(['deleted_at' => now()]);
        $this->sync();
        $this->assertSame('0955555555', $this->samir()->mobile);
        $this->assertSame(0, Person::where('first_name', 'هبة')->sole()->households()->count());
    }

    public function test_the_wrong_database_does_not_empty_the_records(): void
    {
        $this->sync();
        for ($i = 0; $i < 150; $i++) {
            DB::connection('study')->table('hcsz_students')->insert(['id' => "x$i", 'firstname' => "طالب$i", 'lastname' => 'تجربة', 'street_id' => 1]);
        }
        $this->sync();
        DB::connection('study')->table('hcsz_students')->delete();
        try {
            $this->artisan('registry:sync');
            $this->fail('It should have stopped.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('right database', $e->getMessage());
        }
        $this->assertSame(151, DB::table('source_persons')->where('program_id', Program::where('key', 'study')->value('id'))->count());
    }

    public function test_joining_a_family_by_hand_and_separating_it_again(): void
    {
        $this->sync();
        $review = MatchReview::where('kind', 'family')->sole();
        $entry = $this->user('entry', 'program', ['micro' => ['role' => 'entry', 'city' => 'حلب']]);
        $far = $this->user('far', 'program', ['micro' => ['role' => 'manager', 'city' => 'حمص']]);
        $near = $this->user('near', 'program', ['relief' => ['role' => 'manager', 'city' => 'حلب']]);
        foreach ([$entry, $far] as $user) {
            $this->actingAs($user)->post("/matches/$review->id", ['answer' => 'same'])->assertNotFound();
            $this->get('/matches?kind=family')->assertOk()->assertDontSee('555666');
        }
        $this->actingAs($near)->get('/matches?kind=family')->assertOk()->assertSee('555666');
        $this->post("/matches/$review->id", ['answer' => 'same'])->assertSessionHasNoErrors();
        $joined = Household::whereHas('sources')->where('booklet_key', '555666')->sole();
        $this->assertCount(3, $joined->persons); // رامي is one person now
        $this->sync();
        $this->assertCount(3, $joined->fresh()->persons);
        $this->get('/matches?kind=family&done=1')->assertOk()->assertSee('افصلهما');
        $this->post("/matches/$review->id/reopen")->assertSessionHasNoErrors();
        $this->assertSame([2, 2], Household::with('persons')->where('booklet_key', '555666')->get()->map(fn ($h) => $h->persons->count())->all());
        $this->post("/matches/$review->id", ['answer' => 'different']);
        $this->sync();
        $this->assertSame('different', $review->fresh()->status);
        $this->assertSame(0, MatchReview::where(['kind' => 'family', 'status' => 'pending'])->count());
        $this->actingAs($this->user('board', 'board'))->get('/matches')->assertForbidden();
    }

    public function test_an_accepted_change_reaches_each_program_and_undo_returns_each_own_value(): void
    {
        $this->sync();
        $entry = $this->user('entry', 'program', ['micro' => ['role' => 'entry', 'city' => 'حلب']]);
        $samir = $this->samir();
        $this->actingAs($entry)->post('/families/'.$this->haddad()->uuid.'/changes', ['person' => $samir->uuid, 'field' => 'mobile', 'value' => '0944444444'])->assertSessionHasNoErrors();
        $mobile = fn () => [DB::connection('micro')->table('people')->where('first_name', 'سمير')->value('mobile'), DB::connection('relief')->table('families')->where('booklet_number', '104233')->value('mobile')];
        $this->assertSame(['0944444444', '0944444444'], $mobile());
        $this->sync();
        $this->assertSame('0944444444', $this->samir()->mobile);
        $this->post('/changes/'.ChangeRequest::sole()->id.'/take-back')->assertSessionHasNoErrors();
        $this->assertSame(['0900000111', '0900000222'], $mobile());
        $this->get('/changes')->assertOk()->assertSee('تراجع عنه صاحبه');
    }

    public function test_an_identity_change_is_written_only_after_the_other_program_confirms(): void
    {
        $this->sync();
        $samir = $this->samir();
        $this->actingAs($this->user('entry', 'program', ['micro' => ['role' => 'entry', 'city' => 'حلب']]))->post('/families/'.$this->haddad()->uuid.'/changes', ['person' => $samir->uuid, 'field' => 'national_number', 'value' => '02010000077']);
        $read = fn () => [DB::connection('micro')->table('people')->where('first_name', 'سمير')->value('national_number'), DB::connection('relief')->table('people')->where('first_name', 'سمير')->value('national_number')];
        $this->assertSame(['02010000001', '2010000001'], $read());
        $this->actingAs($this->user('other', 'program', ['relief' => ['role' => 'entry', 'city' => 'حلب']]))->post('/changes/'.ChangeRequest::sole()->id.'/decision', ['answer' => 'yes'])->assertSessionHasNoErrors();
        $this->assertSame(['02010000077', '02010000077'], $read());
    }

    public function test_a_newer_value_inside_a_program_is_never_erased(): void
    {
        $this->sync();
        DB::connection('relief')->table('families')->where('booklet_number', '104233')->update(['mobile' => '0999999999']);
        $this->actingAs($this->user('entry', 'program', ['micro' => ['role' => 'entry', 'city' => 'حلب']]))->post('/families/'.$this->haddad()->uuid.'/changes', ['person' => $this->samir()->uuid, 'field' => 'mobile', 'value' => '0944444444']);
        $this->assertSame('0999999999', DB::connection('relief')->table('families')->where('booklet_number', '104233')->value('mobile'));
        $this->assertSame(['done', 'conflict'], Delivery::orderBy('id')->pluck('status')->all());
        $this->get('/changes')->assertOk()->assertSee('فيه قيمة أحدث');
    }

    public function test_a_program_that_is_down_receives_the_change_later(): void
    {
        $this->sync();
        Schema::connection('relief')->rename('families', 'families_off');
        $this->actingAs($this->user('entry', 'program', ['micro' => ['role' => 'entry', 'city' => 'حلب']]))->post('/families/'.$this->haddad()->uuid.'/changes', ['person' => $this->samir()->uuid, 'field' => 'mobile', 'value' => '0944444444'])->assertSessionHasNoErrors();
        $this->assertSame(['done', 'waiting'], Delivery::orderBy('id')->pluck('status')->all());
        Schema::connection('relief')->rename('families_off', 'families');
        $this->sync(); // reads the old value there, and must not bring it back here
        $this->assertSame('0944444444', $this->samir()->mobile);
        $this->artisan('registry:deliver')->assertSuccessful();
        $this->assertSame('0944444444', DB::connection('relief')->table('families')->where('booklet_number', '104233')->value('mobile'));
    }

    public function test_nothing_is_written_while_writing_is_off(): void
    {
        config(['hope.push' => false]);
        $this->sync();
        $this->actingAs($this->user('entry', 'program', ['micro' => ['role' => 'entry', 'city' => 'حلب']]))->post('/families/'.$this->haddad()->uuid.'/changes', ['person' => $this->samir()->uuid, 'field' => 'mobile', 'value' => '0944444444']);
        $this->assertSame('0900000111', DB::connection('micro')->table('people')->where('first_name', 'سمير')->value('mobile'));
        $this->assertSame(2, Delivery::where('status', 'waiting')->count());
    }

    public function test_real_records_never_enter_the_synthetic_database(): void
    {
        config(['hope.data_notice' => 'synthetic']);
        $this->artisan('registry:sync')->assertFailed();
        $this->assertSame(0, Person::count());
    }

    public function test_entering_a_program_carries_a_ticket_only_when_the_account_is_linked(): void
    {
        $secret = base64_encode(random_bytes(32));
        config(['hope.sso.micro' => $secret, 'hope.urls.micro' => null]);
        $user = $this->user('entry', 'program', ['micro' => ['role' => 'entry', 'city' => 'حلب', 'account' => 'desk.name'], 'relief' => ['role' => 'entry', 'city' => null]]);
        $this->actingAs($user)->get('/programs/relief/enter')->assertRedirect('https://relief.hcsyria-apps.org');
        $this->get('/programs/study/enter')->assertForbidden();
        $to = $this->get('/programs/micro/enter')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://mp.hcsyria-apps.org/hope-sign-in?ticket=', $to);
        $this->assertStringNotContainsString('desk', $to);
        parse_str(parse_url($to, PHP_URL_QUERY), $q);
        $ticket = json_decode((new Encrypter(base64_decode($secret), 'aes-256-gcm'))->decryptString($q['ticket']), true);
        $this->assertSame(['micro', 'desk.name'], [$ticket['for'], $ticket['account']]);
    }
}
