<?php

namespace Tests\Feature;

use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\PlatformSetting;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\AcademicSession;
use App\Support\Tenant;

/** The six bugs reported on 12 Dec 2026. */
class ReportedBugsTest extends SchoolTestCase
{
    private function signUp(array $extra = []): School
    {
        Tenant::set(null);
        auth()->logout();
        $this->post(route('register'), $extra + ['school_name' => 'Pink City School', 'name' => 'Meena', 'phone' => '9876500077', 'email' => 'meena@pink.test',
            'city' => 'Jaipur', 'state' => 'rajasthan', 'password' => 'secret1234', 'password_confirmation' => 'secret1234'])->assertRedirect();

        return School::where('email', $extra['email'] ?? 'meena@pink.test')->firstOrFail();
    }

    public function test_1_signup_state_is_saved_and_not_repeated_in_the_address(): void
    {
        $school = $this->signUp();
        Tenant::set($school);
        $this->assertSame('Rajasthan', $school->state);
        $this->assertSame('Rajasthan', Setting::get('school_state'));
        $this->assertSame('Jaipur', Setting::get('school_address'));
        $this->assertSame('Jaipur, Rajasthan', school_address_line());

        // no state given: no state appears by itself
        $other = $this->signUp(['email' => 'x@y.test', 'state' => '', 'school_name' => 'No State School']);
        Tenant::set($other);
        $this->assertSame('', (string) Setting::get('school_state'));
        $this->assertSame('Jaipur', school_address_line());

        // an address that already ends with the state is not repeated
        Tenant::set($school);
        Setting::put('school_address', 'MI Road, Jaipur, Rajasthan');
        $this->assertSame('MI Road, Jaipur, Rajasthan', school_address_line());
    }

    public function test_2_new_school_has_no_upi_id_and_fee_slip_has_no_qr_until_set(): void
    {
        $school = $this->signUp();
        Tenant::set($school);
        $this->assertSame('', (string) Setting::get('upi_id'));
        $this->assertNull(upi_link(100));
        Setting::put('upi_id', 'school@okaxis');
        $this->assertNull(upi_link(100), 'the example UPI ID never makes a QR');
        Setting::put('upi_id', 'pinkcity@okicici');
        $this->assertStringContainsString('pa=pinkcity%40okicici', upi_link(100));

        Tenant::set($this->school);
        $this->actingAs($this->user('admin'))->get(route('settings.edit'))->assertSee('Not set: fee slips show no UPI QR');
        $this->put(route('settings.update'), ['school_name' => 'Sunrise', 'upi_id' => 'school@okaxis'])->assertSessionHasErrors('upi_id');
    }

    public function test_3_trial_text_matches_the_trial_days(): void
    {
        PlatformSetting::put('trial_days', '7');
        Tenant::set(null);
        auth()->logout();
        $this->get(route('register'))->assertSee('free for the first 7 days')->assertDontSee('first month');
        $this->post(route('register'), ['school_name' => 'Seven Days School', 'name' => 'A', 'phone' => '9876500078', 'email' => 'a@seven.test', 'city' => 'Agra',
            'password' => 'secret1234', 'password_confirmation' => 'secret1234'])->assertSessionHas('success', fn ($m) => str_contains($m, 'first 7 days'));
        $this->get(route('dashboard'))->assertSee('Free trial: every module is open')->assertSee('7 day(s)');
    }

    public function test_4_missing_date_of_birth_shows_a_clear_error_next_to_the_field(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get(route('admissions.create'))->assertOk()->assertSee('Date of Birth')->assertSee('name="dob"', false)->assertSee('field-error', false);
        $data = $this->admissionData();
        unset($data['dob']);
        $this->from(route('admissions.create'))->post(route('admissions.store'), $data)
            ->assertRedirect(route('admissions.create'))->assertSessionHasErrors(['dob' => 'Enter the date of birth.']);
        $this->from(route('admissions.create'))->followingRedirects()->post(route('admissions.store'), $data)->assertOk()->assertSee('Enter the date of birth.');
    }

    public function test_5_concession_field_starts_empty_and_rejects_values_over_100(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get(route('admissions.create'))->assertSee('name="concession_percent" class="form-control" value=""', false)->assertSee('onfocus="this.select()"', false);
        $this->from(route('admissions.create'))->post(route('admissions.store'), ['concession_percent' => 150] + $this->admissionData())
            ->assertSessionHasErrors(['concession_percent' => 'Fee concession cannot be more than 100%.']);
        $this->post(route('admissions.store'), ['concession_percent' => -5] + $this->admissionData())->assertSessionHasErrors('concession_percent');

        // clearing the field on edit removes the concession
        $s = $this->admit();
        $s->forceFill(['concession_percent' => 10])->save();
        $this->put(route('students.update', $s), ['concession_percent' => ''] + $this->admissionData())->assertSessionHasNoErrors();
        $this->assertEquals(0, (float) $s->fresh()->concession_percent);
    }

    public function test_6_fee_structure_saves_only_changes_and_warns_about_someone_elses_edit(): void
    {
        $this->actingAs($this->user('admin'));
        $session = AcademicSession::current();
        [$c1, $c2] = SchoolClass::ordered()->take(2)->get()->all();
        $head = FeeHead::where('name', 'Tuition Fee')->first();
        $key = fn ($c) => ['academic_session_id' => $session->id, 'school_class_id' => $c->id, 'fee_head_id' => $head->id];
        FeeStructure::updateOrCreate($key($c1), ['amount' => 1000]);
        FeeStructure::updateOrCreate($key($c2), ['amount' => 2000]);

        // tab A opened the page (1000 / 2000); meanwhile tab B changed class 2 to 2500
        FeeStructure::where($key($c2))->update(['amount' => 2500]);
        // tab A now changes only class 1 and saves the whole grid
        $this->post(route('fee-structure.store'), ['session_id' => $session->id,
            'amounts' => [$c1->id => [$head->id => 1200], $c2->id => [$head->id => 2000]],
            'orig' => [$c1->id => [$head->id => 1000], $c2->id => [$head->id => 2000]]])->assertSessionHas('success', fn ($m) => str_contains($m, '1 amount(s) changed'));
        $this->assertEquals(1200, (float) FeeStructure::where($key($c1))->value('amount'));
        $this->assertEquals(2500, (float) FeeStructure::where($key($c2))->value('amount'), 'the change made in tab B is kept');

        // tab A also tries to change class 2 from what it saw: warned, not overwritten
        $this->post(route('fee-structure.store'), ['session_id' => $session->id,
            'amounts' => [$c2->id => [$head->id => 3000]], 'orig' => [$c2->id => [$head->id => 2000]]])
            ->assertSessionHas('error', fn ($m) => str_contains($m, $c2->name));
        $this->assertEquals(2500, (float) FeeStructure::where($key($c2))->value('amount'));

        $this->get(route('fee-structure.index'))->assertSee('name="orig['.$c1->id.']['.$head->id.']"', false);
    }
}
