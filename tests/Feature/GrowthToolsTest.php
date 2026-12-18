<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Plan;
use App\Models\PlanPayment;
use App\Models\PlatformSetting;
use App\Models\School;
use App\Models\User;
use App\Services\Growth;
use App\Services\Plans;
use App\Support\Tenant;
use App\Support\Totp;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class GrowthToolsTest extends SchoolTestCase
{
    private function owner(): User
    {
        Tenant::set(null);

        return User::where('email', 'owner@tds.test')->firstOrFail();
    }

    public function test_demo_form_saves_a_lead_and_owner_follows_it_up(): void
    {
        Tenant::set(null);
        $this->get(route('demo'))->assertOk()->assertSee('Book my free demo');
        $this->post(route('demo.store'), ['name' => 'Ravi', 'school_name' => 'Ravi Public School', 'phone' => '98390 11111', 'city' => 'Kanpur', 'students' => '200–500', 'source' => 'catalog'])
            ->assertRedirect(route('demo.thanks'));
        $this->post(route('demo.store'), ['name' => 'Bot', 'school_name' => 'X', 'phone' => '9839011112', 'website' => 'http://spam'])->assertRedirect(route('demo.thanks'));
        $this->assertSame(1, Lead::count(), 'robots filling the hidden field are ignored');
        $lead = Lead::first();
        $this->assertSame('catalog', $lead->source);
        $this->assertStringContainsString('wa.me/919839011111', $lead->whatsapp());
        $this->get(route('demo-tour'))->assertSee(route('demo', ['from' => 'demo-page']), false);

        $this->actingAs($this->owner())->get(route('super.leads'))->assertOk()->assertSee('Ravi Public School');
        $this->put(route('super.leads.update', $lead), ['status' => 'demo', 'follow_up' => today()->toDateString(), 'notes' => 'Demo on Monday'])->assertSessionHas('success');
        $this->assertSame('demo', $lead->fresh()->status);
        $this->get(route('super.dashboard'))->assertOk()->assertSee('Monthly recurring revenue')->assertSee('1 due');
    }

    public function test_referral_gives_both_schools_a_free_month_on_the_first_paid_package(): void
    {
        $code = $this->school->referral_code;
        $this->assertNotEmpty($code);
        Tenant::set(null);
        auth()->logout();
        $this->get(route('register', ['ref' => $code]))->assertOk()->assertSee('Invited by');
        $this->post(route('register'), ['school_name' => 'New Hope School', 'name' => 'Neha', 'phone' => '9876500099', 'email' => 'neha@newhope.test', 'city' => 'Lucknow',
            'password' => 'secret1234', 'password_confirmation' => 'secret1234'])->assertRedirect();
        $new = School::where('name', 'New Hope School')->firstOrFail();
        $this->assertSame($this->school->id, $new->referred_by_school_id);
        $this->assertNotSame($code, $new->referral_code);

        $refUntil = $this->school->fresh()->paid_until;
        $p = PlanPayment::create(['school_id' => $new->id, 'plan_id' => Plan::where('code', 'basic')->value('id'), 'months' => 1, 'list_amount' => 39900, 'amount' => 47082, 'base_amount' => 39900, 'razorpay_order_id' => 'order_R1']);
        app(Plans::class)->paid('order_R1', 'pay_R1');
        $new->refresh();
        $this->assertNotNull($new->referral_rewarded_at);
        $this->assertEqualsWithDelta($p->fresh()->period_to->copy()->addDays(30)->timestamp, $new->paid_until->timestamp, 5);
        $this->assertEqualsWithDelta(($refUntil && $refUntil->isFuture() ? $refUntil : now())->copy()->addDays(30)->timestamp, $this->school->fresh()->paid_until->timestamp, 5);

        // a second package does not reward again
        PlanPayment::create(['school_id' => $new->id, 'plan_id' => Plan::where('code', 'basic')->value('id'), 'months' => 1, 'list_amount' => 39900, 'amount' => 47082, 'base_amount' => 39900, 'razorpay_order_id' => 'order_R2']);
        $before = $this->school->fresh()->paid_until;
        app(Plans::class)->paid('order_R2', 'pay_R2');
        $this->assertEquals($before, $this->school->fresh()->paid_until);

        Tenant::set($this->school);
        $this->actingAs($this->user('admin'))->get(route('billing'))->assertSee('Refer a school')->assertSee($this->school->referralLink())->assertSee('joined: 1');
    }

    public function test_renewal_reminder_emails_once_per_step_and_dashboard_lists(): void
    {
        $plan = Plan::where('code', 'standard')->first();
        $this->school->forceFill(['plan_id' => $plan->id, 'trial_ends_at' => null, 'paid_until' => now()->addDays(7)->setTime(12, 0), 'email' => 'office@sunrise.test'])->save();
        config(['mail.default' => 'array']);

        $this->artisan('schools:remind-renewals')->expectsOutputToContain('1 renewal reminder(s) sent.')->assertSuccessful();
        $this->artisan('schools:remind-renewals')->expectsOutputToContain('0 renewal reminder(s) sent.');
        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Your package ends in 7 day(s)', $messages[0]->getOriginalMessage()->getSubject());

        $this->travel(4)->days();
        $this->artisan('schools:remind-renewals')->expectsOutputToContain('1 renewal reminder(s) sent.');

        $this->travelBack();
        $this->assertTrue(Growth::renewalsDue(7)->contains('id', $this->school->id));
        $this->assertGreaterThan(0, Growth::mrr());
    }

    public function test_owner_two_step_login(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->get(route('super.security'))->assertOk()->assertSee('Set up two-step login');
        $this->post(route('super.security.start'))->assertRedirect(route('super.security'));
        $secret = session('two_factor_setup');
        $this->post(route('super.security.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('super.security.confirm'), ['code' => Totp::code($secret)])->assertSessionHas('two_factor_codes');
        $codes = session('two_factor_codes');
        $this->assertNotNull($owner->fresh()->two_factor_confirmed_at);
        $this->assertStringNotContainsString($secret, json_encode($owner->fresh()->toArray()));

        auth()->logout();
        $this->post('/login', ['email' => 'owner@tds.test', 'password' => 'password'])->assertRedirect(route('two-factor'));
        $this->assertGuest();
        $this->post(route('two-factor.verify'), ['code' => '111111'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post(route('two-factor.verify'), ['code' => Totp::code($secret)])->assertRedirect(route('super.dashboard'));
        $this->assertAuthenticatedAs($owner);

        // a recovery code works once
        auth()->logout();
        $this->post('/login', ['email' => 'owner@tds.test', 'password' => 'password']);
        $this->post(route('two-factor.verify'), ['code' => strtolower($codes[0])])->assertRedirect(route('super.dashboard'));
        $this->assertCount(7, json_decode(Crypt::decryptString($owner->fresh()->two_factor_recovery), true));

        $this->post(route('super.security.disable'), ['password' => 'password'])->assertSessionHas('success');
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);
    }

    public function test_concession_report_and_free_whatsapp_list(): void
    {
        $s = $this->admit(['first_name' => 'Kavya', 'father_phone' => '9876543210']);
        $s->forceFill(['concession_percent' => 25])->save();
        $this->actingAs($this->user('admin'));
        $this->get(route('reports.show', 'concession'))->assertOk()->assertSee('Concession & Scholarship Report')->assertSee('Kavya')->assertSee('25%');

        $this->get(route('fees.pending', ['upto' => now()->addYear()->toDateString()]))->assertSee('WhatsApp all (free)');
        $this->get(route('fees.whatsapp', ['upto' => now()->addYear()->toDateString()]))->assertOk()->assertSee('Kavya')->assertSee('wa.me/919876543210', false)->assertSee('Send next');
    }

    public function test_hindi_menu_and_parent_portal(): void
    {
        $this->actingAs($this->user('admin'))->withSession(['locale' => 'hi'])->get(route('dashboard'))->assertOk()->assertSee('छात्र उपस्थिति')->assertSee('फीस जमा');
        $this->school->forceFill(['plan_id' => Plan::where('code', 'premium')->value('id'), 'trial_ends_at' => null, 'paid_until' => now()->addMonth()])->save();
        auth()->logout();
        $this->withSession(['locale' => 'hi'])->get(route('parent.login', $this->school))->assertOk()->assertSee('अभिभावक लॉगिन');
    }
}
