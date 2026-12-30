<?php

namespace Tests\Feature;

use App\Services\Metrics;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_every_page_needs_an_account(): void
    {
        foreach (['/', '/programs', '/board', '/board/study-zone', '/reports', '/families', '/changes', '/families/'.$this->family()->uuid] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_sign_in_and_out(): void
    {
        $this->post('/login', ['username' => 'director', 'password' => self::PASSWORD])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_stopped_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'director', 'password' => 'wrong'])->assertSessionHasErrors('username');
        }
        $this->post('/login', ['username' => 'director', 'password' => self::PASSWORD])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_a_stopped_account_loses_its_open_session(): void
    {
        $user = $this->user('director');
        $user->update(['is_active' => false]);
        $this->post('/login', ['username' => 'director', 'password' => self::PASSWORD])->assertSessionHasErrors('username');
        $this->actingAs($user)->get('/programs')->assertRedirect('/login');
    }

    #[DataProvider('pages')]
    public function test_each_role_opens_only_its_pages(string $username, array $open): void
    {
        $this->snapshot();
        $this->actingAs($this->user($username));
        foreach (['/programs', '/board', '/board/study-zone', '/reports', '/families', '/changes', '/families/'.$this->family()->uuid] as $i => $url) {
            $this->get($url)->assertStatus($open[$i] ? 200 : 403);
        }
    }

    public static function pages(): array
    {
        return [
            'director' => ['director', [1, 1, 1, 1, 1, 1, 1]],
            'board member never reaches names' => ['board', [1, 1, 1, 1, 0, 0, 0]],
            'program entry never reaches the board' => ['micro.entry', [1, 0, 0, 0, 1, 1, 1]],
        ];
    }

    public function test_board_member_cannot_act_on_a_family(): void
    {
        $family = $this->family();
        $this->actingAs($this->user('board'))->post("/families/$family->uuid/changes", ['field' => 'address', 'value' => 'x'])->assertForbidden();
        $this->post('/families', ['q' => '104233'])->assertForbidden();
        $this->actingAs($this->user('micro.entry'))->putJson('/desk', ['reports' => []])->assertForbidden();
    }

    public function test_security_headers(): void
    {
        $r = $this->actingAs($this->user('director'))->get('/programs');
        $this->assertStringContainsString("script-src 'self';", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(application\/json|src=))/', $r->getContent());
    }

    public function test_programs_page_shows_logos_and_own_role_only(): void
    {
        $this->actingAs($this->user('micro.entry'))->get('/programs')->assertSee('brand/micro.svg')->assertDontSee('brand/relief.svg')->assertSee('مدخل بيانات، حلب');
        $this->actingAs($this->user('director'))->get('/programs')->assertSee('brand/relief.svg')->assertSee('/programs/study/enter')->assertDontSee('School to School')->assertDontSee('إعادة التأهيل');
    }

    public function test_language_and_theme_follow_the_account(): void
    {
        $user = $this->user('micro.entry');
        $this->actingAs($user)->post('/preferences', ['locale' => 'en'])->assertRedirect();
        $this->post('/preferences', ['theme' => 'dark'])->assertCookie('theme', 'dark');
        $this->actingAs($user->fresh())->get('/programs')->assertSee('dir="ltr"', false)->assertSee('data-theme="dark"', false)->assertSee('Micro Projects');
        $this->post('/preferences', ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->assertSame(['en', 'dark'], [$user->fresh()->locale, $user->fresh()->theme]);
    }

    public function test_desk_is_kept_per_account(): void
    {
        $this->actingAs($this->user('director'))->putJson('/desk', ['reports' => [['m' => 'usd', 'd' => 'donor', 't' => 'bars', 'name' => 'تقريري']]])->assertNoContent();
        $this->putJson('/desk', ['desk' => ['off' => ['p1']]])->assertNoContent();
        $row = DB::table('desk_layouts')->where('user_id', $this->user('director')->id)->first();
        $this->assertSame('تقريري', json_decode($row->reports)[0]->name);
        $this->assertSame(['p1'], json_decode($row->desk)->off);
        $this->assertDatabaseCount('desk_layouts', 1);
        $this->putJson('/desk', ['reports' => [['m' => 'usd', 'evil' => 1]]])->assertUnprocessable();
    }

    public function test_pages_speak_about_the_year_of_the_figures(): void
    {
        $this->snapshot();
        $this->actingAs($this->user('board'))->get('/board')->assertSee('data-my="now">2027</button>', false)->assertSee('data-my="before">2026</button>', false);
        $this->get('/reports')->assertSee('عائلات قوائم الإغاثة في 2027.');
        $this->get('/board/study-zone')->assertSee('3 شباط 2027')->assertSee('2026');
    }

    public function test_the_board_shows_the_months_it_is_asked_for(): void
    {
        $this->travelTo('2027-02-10');
        $this->snapshot();
        $asked = [];
        $this->mock(Metrics::class)->shouldReceive('span')->andReturnUsing(function (int $id, string $from, string $to) use (&$asked) {
            $asked[] = "$from $to";

            return $from === '2025-01' ? null : (object) ['now' => 'chosen'];
        });
        $this->actingAs($this->user('board'));
        // The form's parts become a short address, whatever their order.
        $this->get('/board?fm=2&fy=2026&tm=11&ty=2025')->assertRedirect('/board?from=2025-11&to=2026-02');
        $this->get('/board?from=2025-11&to=2026-02')->assertSee('تشرين الثاني 2025 – شباط 2026')->assertSee('chosen');
        // Nothing before the first project or after this month.
        $this->get('/board?from=2001-01&to=2030-05')->assertOk();
        $this->assertSame(['2025-11 2026-02', '2018-01 2027-02'], $asked);
        // The year itself needs no counting, and a wrong month is simply left out.
        $this->get('/board?from=2027-01&to=2027-12')->assertDontSee('chosen');
        $this->get('/board?from=2026-13&to=x;rm')->assertOk()->assertDontSee('chosen');
        $this->assertCount(2, $asked);
        // When counting fails, the page says so and keeps the year.
        $this->get('/board?from=2025-01&to=2025-03')->assertSee('لم نقدر نحسب هذه الفترة الآن')->assertSee('data-my="now">2027', false);
    }

    public function test_metrics_import_refuses_an_incomplete_file(): void
    {
        file_put_contents($file = tempnam(sys_get_temp_dir(), 'm'), '{"fund":[]}');
        $this->artisan('metrics:import', ['file' => $file])->assertFailed();
        unlink($file);
        $this->assertDatabaseCount('metric_snapshots', 0);
        $this->actingAs($this->user('director'))->get('/board')->assertOk()->assertSee('لا توجد أرقام بعد');
    }
}
