<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Setting;
use App\Support\SetupChecklist;
use App\Support\Tenant;

/** Setup checklist, quick actions, helpful empty pages and page guides (v1.15.0). */
class EasyToUseTest extends SchoolTestCase
{
    private function newSchool(): School
    {
        Tenant::set(null);
        auth()->logout();
        $this->post(route('register'), ['school_name' => 'Green Valley School', 'name' => 'Ravi', 'phone' => '9876500088', 'email' => 'ravi@green.test',
            'city' => 'Lucknow', 'state' => 'Uttar Pradesh', 'password' => 'secret1234', 'password_confirmation' => 'secret1234'])->assertRedirect();
        $school = School::where('email', 'ravi@green.test')->firstOrFail();
        Tenant::set($school);

        return $school;
    }

    public function test_new_school_sees_the_setup_checklist_and_it_ticks_itself(): void
    {
        $school = $this->newSchool();
        $steps = collect(SetupChecklist::steps($school))->keyBy('key');
        $this->assertFalse($steps['fees']['done']);
        $this->assertFalse($steps['upi']['done']);
        $this->assertFalse($steps['admission']['done']);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Get your school ready')
            ->assertSee('Enter your fee structure')
            ->assertSee('Page guide');

        Setting::put('upi_id', 'greenvalley@okicici');
        $this->assertTrue(collect(SetupChecklist::steps($school))->firstWhere('key', 'upi')['done']);
    }

    public function test_admin_can_hide_and_bring_back_the_checklist(): void
    {
        $school = $this->newSchool();
        $this->post(route('setup-checklist.toggle'), ['hide' => 1])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Get your school ready')->assertSee('Show the setup checklist');

        $this->post(route('setup-checklist.toggle'), ['hide' => 0]);
        $this->get(route('dashboard'))->assertSee('Get your school ready');
    }

    public function test_only_admin_sees_the_checklist_and_others_cannot_hide_it(): void
    {
        $this->actingAs($this->user('receptionist'))->get(route('dashboard'))->assertOk()->assertDontSee('Get your school ready');
        $this->actingAs($this->user('accountant'))->post(route('setup-checklist.toggle'), ['hide' => 1])->assertForbidden();
    }

    public function test_quick_actions_match_the_role(): void
    {
        $this->actingAs($this->user('receptionist'))->get(route('dashboard'))->assertOk()
            ->assertSee('New Admission')->assertSee('Find a Student')->assertDontSee('Add Expense');

        $this->actingAs($this->user('accountant'))->get(route('dashboard'))->assertOk()
            ->assertSee('Collect Fee')->assertSee('Pending Fees')->assertDontSee('Fill the admission form');
    }

    public function test_empty_pages_say_what_to_do_and_filtered_pages_offer_to_clear(): void
    {
        $this->newSchool();
        $this->get(route('students.index'))->assertOk()->assertSee('No students yet')->assertSee('New admission');
        $this->get(route('students.index', ['q' => 'nobody-like-this']))->assertOk()->assertSee('Nothing matches your search')->assertSee('Clear filters');
        $this->get(route('enquiries.index'))->assertOk()->assertSee('No enquiries here');
    }

    public function test_page_guides_exist_for_the_main_pages_and_point_at_real_elements(): void
    {
        $tours = require resource_path('data/tours.php');
        foreach (['dashboard', 'admissions.create', 'payments.create', 'fee-structure.index', 'settings.edit'] as $route) {
            $this->assertNotEmpty($tours[$route] ?? [], $route);
        }

        $this->actingAs($this->user('admin'));
        foreach (['admissions.create' => ['adm-details', 'adm-save'], 'fee-structure.index' => ['fs-grid', 'fs-save'], 'settings.edit' => ['set-details', 'set-logo']] as $route => $anchors) {
            $res = $this->get(route($route))->assertOk()->assertSee('id="tourBtn"', false);
            foreach ($anchors as $a) {
                $res->assertSee('data-tour="'.$a.'"', false);
            }
        }
    }
}
