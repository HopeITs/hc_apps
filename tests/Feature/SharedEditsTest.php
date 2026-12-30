<?php

namespace Tests\Feature;

use App\Models\ChangeRequest;
use App\Models\Household;
use App\Models\Person;
use App\Models\Program;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SharedEditsTest extends TestCase
{
    private function edit(string $username, string $field, string $value, ?Person $person, ?Household $family = null): TestResponse
    {
        $family ??= $this->family();

        return $this->actingAs($this->user($username))->post("/families/$family->uuid/changes", array_filter(['person' => $person?->uuid, 'field' => $field, 'value' => $value]));
    }

    private function samir(): Person
    {
        return $this->family()->persons()->first();
    }

    private function pending(string $field = 'last_name'): ChangeRequest
    {
        return ChangeRequest::where(['field' => $field, 'status' => 'pending'])->firstOrFail();
    }

    public function test_mobile_changes_at_once_and_can_be_undone(): void
    {
        $this->edit('relief.entry', 'mobile', '٠٩٣٣ ٠٠٠ ٣٣٣', $this->samir())->assertSessionHas('undo');
        $this->assertSame('0933000333', $this->samir()->mobile);
        $change = ChangeRequest::latest('id')->first();
        $this->actingAs($this->user('micro.entry'))->post("/changes/$change->id/take-back")->assertForbidden();
        $this->actingAs($this->user('relief.entry'))->post("/changes/$change->id/take-back")->assertRedirect();
        $this->assertSame('0900000222', $this->samir()->mobile);
        $this->assertSame('undone', $change->fresh()->status);
    }

    public function test_undo_ends_after_a_day_and_never_erases_a_newer_value(): void
    {
        $this->edit('relief.entry', 'mobile', '0933000333', $this->samir());
        $first = ChangeRequest::latest('id')->first();
        $this->edit('micro.entry', 'mobile', '0944000444', $this->samir());
        $this->actingAs($this->user('relief.entry'))->post("/changes/$first->id/take-back")->assertSessionHasErrors('value');
        $this->assertSame('0944000444', $this->samir()->mobile);
        $second = ChangeRequest::latest('id')->first();
        $this->travel(25)->hours();
        $this->actingAs($this->user('micro.entry'))->post("/changes/$second->id/take-back")->assertForbidden();
    }

    public function test_identity_field_waits_for_the_other_program(): void
    {
        $change = $this->pending();
        $this->assertSame('حداد', $this->samir()->last_name);
        $this->actingAs($this->user('micro.entry'))->post("/changes/$change->id/decision", ['answer' => 'yes'])->assertForbidden();
        $this->actingAs($this->user('both.entry'))->post("/changes/$change->id/decision", ['answer' => 'yes'])->assertForbidden(); // another city
        $this->actingAs($this->user('director'))->post("/changes/$change->id/decision", ['answer' => 'yes'])->assertForbidden();
        $this->actingAs($this->user('relief.entry'))->get('/changes')->assertSee('أكّد التعديل');
        $this->post("/changes/$change->id/decision", ['answer' => 'yes'])->assertRedirect('/changes');
        $this->assertSame('الحداد', $this->samir()->last_name);
        $this->post("/changes/$change->id/decision", ['answer' => 'no'])->assertForbidden(); // decided once
    }

    public function test_rejecting_changes_nothing(): void
    {
        $change = $this->pending();
        $this->actingAs($this->user('relief.manager'))->post("/changes/$change->id/decision", ['answer' => 'no']);
        $this->assertSame(['rejected', 'حداد'], [$change->fresh()->status, $this->samir()->last_name]);
    }

    public function test_the_one_who_asked_never_confirms_even_with_both_programs(): void
    {
        $family = $this->family();
        $family->update(['city' => 'حمص']);
        $this->edit('both.entry', 'first_name', 'سمعان', $this->samir());
        $change = $this->pending('first_name');
        $this->post("/changes/$change->id/decision", ['answer' => 'yes'])->assertForbidden();
        $this->post("/changes/$change->id/take-back")->assertRedirect();
        $this->assertSame('cancelled', $change->fresh()->status);
    }

    public function test_a_value_changed_meanwhile_closes_the_request(): void
    {
        $change = $this->pending();
        $this->samir()->update(['last_name' => 'حدّاد']);
        $this->actingAs($this->user('relief.entry'))->post("/changes/$change->id/decision", ['answer' => 'yes']);
        $this->assertSame(['stale', 'حدّاد'], [$change->fresh()->status, $this->samir()->last_name]);
    }

    public function test_one_open_request_per_field(): void
    {
        $this->edit('relief.entry', 'last_name', 'حدادين', $this->samir())->assertSessionHasErrors('value');
    }

    public function test_record_of_one_program_is_saved_directly(): void
    {
        $wife = $this->family()->persons()->skip(1)->first();
        $this->edit('relief.entry', 'first_name', 'هلا', $wife);
        $this->assertSame('هلا', $wife->fresh()->first_name);
        $this->edit('micro.entry', 'first_name', 'هدى', $wife)->assertForbidden(); // not linked to this person
    }

    public function test_a_program_acts_only_in_its_city_and_only_on_shared_fields(): void
    {
        $this->edit('both.entry', 'mobile', '0933000333', $this->samir())->assertForbidden();
        $this->edit('relief.entry', 'relation', 'x', $this->samir())->assertSessionHasErrors('value');
        $other = Household::where('booklet_key', '!=', '104233')->first();
        $this->edit('relief.manager', 'mobile', '0933000333', $this->samir(), $other)->assertNotFound();
    }

    public function test_wrong_values_are_refused(): void
    {
        $wife = $this->family()->persons()->skip(1)->first();
        foreach ([['mobile', '12'], ['national_number', '11111111111'], ['national_number', $this->samir()->national_number], ['birth_date', '2090-01-01'], ['birth_date', '2001-02-31'], ['first_name', '  '], ['first_name', 'هالة']] as [$field, $value]) {
            $this->edit('relief.entry', $field, $value, $wife)->assertSessionHasErrors('value');
        }
    }

    public function test_year_only_birth_date_survives_undo(): void
    {
        $person = Person::where('birth_year_only', true)->whereHas('programs', null, '=', 1)->whereHas('programs', fn ($q) => $q->where('key', 'relief'))->firstOrFail();
        $year = $person->birthText();
        $this->edit('relief.manager', 'birth_date', '1970-03-04', $person, $person->household);
        $this->assertSame('1970-03-04', $person->fresh()->birthText());
        $this->post('/changes/'.ChangeRequest::latest('id')->first()->id.'/take-back');
        $this->assertSame($year, $person->fresh()->birthText());
    }

    public function test_comments_are_for_those_who_follow(): void
    {
        $change = $this->pending();
        $this->actingAs($this->user('relief.entry'))->post("/changes/$change->id/comments", ['body' => '<b>تمام</b>'])->assertRedirect();
        $this->get('/changes')->assertSee('<b>تمام</b>')->assertDontSee('<b>تمام</b>', false);
        $study = User::create(['username' => 'homs', 'name' => 'x', 'role' => 'program', 'password' => self::PASSWORD]);
        $study->programs()->attach(Program::where('key', 'micro')->first()->id, ['role' => 'entry', 'city' => 'حمص']);
        $this->actingAs($study->fresh())->post("/changes/$change->id/comments", ['body' => 'x'])->assertForbidden();
        $this->get('/changes')->assertDontSee('الحداد');
    }

    public function test_the_menu_counts_only_what_waits_for_me(): void
    {
        $this->actingAs($this->user('relief.entry'))->get('/programs')->assertSee('تنتظر قرارك: 1');
        $this->actingAs($this->user('micro.entry'))->get('/programs')->assertDontSee('تنتظر قرارك');
    }

    public function test_editing_can_be_turned_off(): void
    {
        config(['hope.edit_here' => false]);
        $this->edit('relief.entry', 'mobile', '0933000333', $this->samir())->assertNotFound();
        $this->get('/families/'.$this->family()->uuid)->assertOk()->assertDontSee('name="field"', false);
    }

    public function test_search_finds_by_number_and_by_name_and_never_uses_the_address_bar(): void
    {
        $this->actingAs($this->user('relief.entry'));
        foreach (['104233', '١٠٤٢٣٣', $this->samir()->national_number, 'سمير 1972', 'حداد'] as $q) {
            $this->post('/families', ['q' => $q])->assertRedirect(route('families'));
            $this->get('/families')->assertSee('104233');
        }
        $this->post('/families', ['q' => '99999999'])->assertRedirect(route('families'));
        $this->get('/families')->assertSee('لا توجد نتيجة');
        $this->post('/families', ['q' => ''])->assertSessionHasErrors('q');
    }
}
