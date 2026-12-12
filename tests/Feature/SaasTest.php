<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SchoolProvisioner;
use App\Support\Tenant;
use Illuminate\Support\Facades\Http;

class SaasTest extends SchoolTestCase
{
    private function otherSchool(bool $active = true): User
    {
        $admin = app(SchoolProvisioner::class)->create(
            ['name' => 'Green Valley School', 'phone' => '9123456780', 'email' => 'gv@school.test', 'city' => 'Lucknow'],
            ['name' => 'GV Admin', 'email' => 'gvadmin@school.test', 'password' => 'password'],
        );
        if ($active) {
            $admin->school->extendUntil(now()->addMonth());
        } else {
            $admin->school->forceFill(['paid_until' => null, 'trial_ends_at' => null])->save(); // locked
        }
        Tenant::set($this->school);

        return $admin;
    }

    private function signup(): User
    {
        Tenant::set(null);
        $this->post('/register', [
            'school_name' => 'Little Stars School', 'name' => 'Meena', 'phone' => '9988776655', 'email' => 'meena@stars.test',
            'city' => 'Agra', 'state' => 'Uttar Pradesh', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        return User::where('email', 'meena@stars.test')->first();
    }

    // ---------- data isolation ----------

    public function test_each_school_sees_only_its_own_data(): void
    {
        $this->admit(); // a student in the demo school
        $mine = Student::count();
        $theirs = $this->otherSchool();

        $this->actingAs($theirs)->get('/students')->assertOk()->assertDontSee('Aarav');
        $this->assertSame(0, Student::count(), 'other school must see no students');
        $this->assertSame(15, SchoolClass::count(), 'other school has its own default classes');

        Tenant::set($this->school);
        $this->assertSame($mine, Student::count());
    }

    public function test_cannot_open_or_change_another_schools_records_by_id(): void
    {
        $student = $this->admit();
        $payment = null;
        $theirs = $this->otherSchool();

        $this->actingAs($theirs)->get(route('students.show', $student))->assertNotFound();
        $this->actingAs($theirs)->get(route('students.edit', $student))->assertNotFound();
        $this->actingAs($theirs)->put(route('students.update', $student), ['first_name' => 'Hacked'])->assertNotFound();
        $this->actingAs($theirs)->delete(route('admissions.reject', $student))->assertNotFound();

        Tenant::set($this->school);
        $this->assertSame('Aarav', $student->fresh()->first_name);
    }

    public function test_cannot_use_another_schools_class_in_a_form(): void
    {
        $theirs = $this->otherSchool();
        $foreignClass = SchoolClass::where('name', 'Class 1')->first(); // demo school's class (tenant = demo)

        $this->actingAs($theirs)->post(route('admissions.store'), $this->admissionData(['school_class_id' => $foreignClass->id, 'section_id' => null]))
            ->assertSessionHasErrors('school_class_id');
    }

    public function test_staff_accounts_are_per_school(): void
    {
        $theirs = $this->otherSchool();
        $demoAccountant = $this->user('accountant');

        $this->actingAs($theirs)->get(route('users.index'))->assertOk()->assertDontSee($demoAccountant->email);
        $this->actingAs($theirs)->get(route('users.edit', $demoAccountant))->assertNotFound();
        $this->actingAs($theirs)->post(route('users.store'), ['name' => 'Acc', 'email' => 'acc@gv.test', 'role' => 'accountant', 'is_active' => 1, 'password' => 'secret123', 'password_confirmation' => 'secret123']);
        $this->assertSame($theirs->school_id, User::where('email', 'acc@gv.test')->first()->school_id);
    }

    public function test_receipt_and_admission_numbers_start_at_one_for_every_school(): void
    {
        $this->admit();
        $theirs = $this->otherSchool();
        $this->actingAs($theirs)->post(route('admissions.store'), array_merge($this->admissionData(), [
            'school_class_id' => Tenant::run($theirs->school, fn () => SchoolClass::where('name', 'Class 1')->first()->id),
            'section_id' => null,
        ]));
        $nos = Student::withoutGlobalScopes()->pluck('admission_no')->all();
        $this->assertCount(2, $nos);
        $this->assertSame(1, count(array_unique(array_map(fn ($n) => substr($n, -4), $nos))), 'both schools start at 0001');
    }

    // ---------- sign-up & lock ----------

    public function test_signup_gives_a_free_month_with_every_module(): void
    {
        $user = $this->signup();
        $school = $user->school;

        $this->assertSame('admin', $user->role);
        $this->assertSame('active', $school->accessState());
        $this->assertTrue($school->onTrial());
        $this->assertTrue($school->trial_ends_at->isSameDay(now()->addDays(30)));
        $this->assertNull($school->currentPlan(), 'all modules during the free month');
        Tenant::set($school);
        $this->assertSame(15, SchoolClass::count());
        $this->assertSame('Little Stars School', \App\Models\Setting::get('school_name'));

        foreach (['/dashboard', '/students', '/admissions/create', '/collect-fee', '/reports', '/enquiries', '/staff', '/transport'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('dashboard'))->assertSee('Free trial: every module is open');
        $this->get(route('billing'))->assertOk()->assertSee('Free trial (all modules)')->assertSee('Basic')->assertSee('Standard')->assertSee('Premium');

        // a school that is locked (e.g. free days set to 0) can only open billing
        $school->forceFill(['paid_until' => null, 'trial_ends_at' => null])->save();
        $this->get('/students')->assertRedirect(route('billing'));
        $this->post(route('classes.store'), ['name' => 'Class 13'])->assertRedirect(route('billing'));
    }

    public function test_expired_school_is_read_only(): void
    {
        $this->school->forceFill(['paid_until' => now()->subDay()])->save();
        $admin = $this->user();

        $this->actingAs($admin)->get('/students')->assertOk()->assertSee('Read-only mode');
        $this->actingAs($admin)->get(route('reports.show', 'summary'))->assertOk();
        $this->actingAs($admin)->post(route('classes.store'), ['name' => 'Class 9'])->assertRedirect(route('billing'));
    }

    public function test_blocked_school_is_logged_out(): void
    {
        $this->school->forceFill(['is_blocked' => true])->save();
        $this->actingAs($this->user())->get('/dashboard')->assertRedirect(route('login'));
    }

    // ---------- billing ----------

    public function test_old_autopay_subscriptions_keep_renewing_by_webhook(): void
    {
        PlatformSetting::put('razorpay_webhook_secret', 'wh');
        $sub = $this->school->subscriptions()->create(['razorpay_subscription_id' => 'sub_old', 'razorpay_plan_id' => 'plan_x', 'monthly_amount' => 59900, 'trial_amount' => 0, 'status' => 'active']);
        $body = json_encode(['event' => 'subscription.charged', 'payload' => ['subscription' => ['entity' => ['id' => 'sub_old', 'status' => 'active', 'current_end' => now()->addMonths(2)->timestamp]]]]);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'wh')];
        Tenant::set(null);
        $this->call('POST', '/razorpay/webhook', [], [], [], $headers, $body)->assertOk();
        $this->call('POST', '/razorpay/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => 'bad'], $body)->assertStatus(400);
        $this->assertTrue($this->school->fresh()->paid_until->isSameDay(now()->addMonths(2)->addDays(2)));
        $this->assertSame(1, $sub->fresh()->paid_count);
    }

    public function test_only_school_admin_can_start_payment(): void
    {
        PlatformSetting::put('razorpay_key_id', 'k');
        PlatformSetting::put('razorpay_key_secret', 's');
        $this->actingAs($this->user('accountant'))->postJson(route('billing.order'), ['plan_id' => 1, 'months' => 1])->assertForbidden();
    }

    // ---------- public website & owner ----------

    public function test_home_page_and_hindi(): void
    {
        Tenant::set(null);
        $this->get('/')->assertOk()->assertSee('Start free for 30 days')->assertSee('₹399')->assertSee('₹799')->assertSee('₹1,299')->assertSee('Most popular')->assertDontSee('Install for Windows');
        $this->get('/lang/hi');
        $this->get('/')->assertOk()->assertSee('नर्सरी से कक्षा 12 तक के लिए')->assertSee('तीन आसान पैकेज');
        foreach (['/privacy', '/terms', '/refund-policy', '/contact', '/register', '/login', '/forgot-password'] as $u) {
            $this->get($u)->assertOk();
        }
    }

    public function test_super_admin_panel(): void
    {
        $owner = User::where('email', 'owner@tds.test')->first();
        Tenant::set(null);
        $this->post('/login', ['email' => 'owner@tds.test', 'password' => 'password'])->assertRedirect(route('super.dashboard'));

        foreach (['/super', '/super/schools', '/super/schools/'.$this->school->id, '/super/subscriptions', '/super/settings', '/super/schools?export=csv', '/super/packages', '/super/coupons'] as $u) {
            $this->get($u)->assertOk();
        }
        $this->get('/dashboard')->assertRedirect(route('super.dashboard'));

        $locked = $this->otherSchool(active: false)->school;
        $this->post(route('super.schools.extend', $locked), ['days' => '30'])->assertSessionHas('success');
        $this->assertSame('active', $locked->fresh()->accessState());

        $this->put('/super/settings', ['company_name' => 'TDS', 'trial_days' => 30, 'razorpay_key_id' => 'rzp_live_x', 'razorpay_key_secret' => 'top-secret'])->assertSessionHas('success');
        $this->put('/super/settings', ['company_name' => 'TDS', 'trial_days' => 30, 'razorpay_key_secret' => ''])->assertSessionHas('success');
        $this->assertSame('top-secret', PlatformSetting::get('razorpay_key_secret'));
        $this->get('/super/settings')->assertDontSee('top-secret');

        // school admins cannot open the owner panel
        $this->actingAs($this->user())->get('/super')->assertForbidden();
    }

    public function test_online_admission_form_belongs_to_one_school(): void
    {
        Tenant::set(null);
        $this->get('/apply/'.$this->school->slug)->assertOk()->assertSee('Sunrise Public School');
        $this->get('/apply/no-such-school')->assertNotFound();
        $locked = $this->otherSchool(active: false)->school;
        Tenant::set(null);
        $this->get('/apply/'.$locked->slug)->assertNotFound();
    }
}
