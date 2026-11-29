<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\PlanPayment;
use App\Models\PlatformSetting;
use App\Models\School;
use App\Models\User;
use App\Services\Plans;
use App\Support\Tenant;
use Illuminate\Support\Facades\Http;

class PackageTest extends SchoolTestCase
{
    private function plan(string $code): Plan
    {
        return Plan::where('code', $code)->firstOrFail();
    }

    /** Demo school after its free month, on a package. */
    private function onPlan(string $code): School
    {
        $this->school->forceFill(['plan_id' => $this->plan($code)->id, 'trial_ends_at' => null, 'paid_until' => now()->addMonth()])->save();
        Tenant::set($this->school->fresh());

        return $this->school;
    }

    public function test_three_packages_exist_with_modules(): void
    {
        $this->assertSame(['basic', 'standard', 'premium'], Plan::ordered()->pluck('code')->all());
        $this->assertFalse($this->plan('basic')->has('staff'));
        $this->assertTrue($this->plan('standard')->has('staff'));
        $this->assertFalse($this->plan('standard')->has('transport'));
        $this->assertTrue($this->plan('premium')->has('transport'));
        $this->assertSame(399900, $this->plan('basic')->pricePaise(12));
        $this->assertSame(239700, $this->plan('standard')->pricePaise(3));
    }

    public function test_buying_a_package_by_razorpay_order_and_webhook(): void
    {
        foreach (['razorpay_key_id' => 'rzp_test_x', 'razorpay_key_secret' => 'sec', 'razorpay_webhook_secret' => 'wh'] as $k => $v) {
            PlatformSetting::put($k, $v);
        }
        Http::fake(['api.razorpay.com/v1/orders' => Http::sequence()->push(['id' => 'order_A'])->push(['id' => 'order_B'])]);
        $this->onPlan('basic');
        $this->school->forceFill(['paid_until' => now()->subDay()])->save(); // ended → read-only
        $admin = $this->user('admin');
        $this->actingAs($admin);
        $premium = $this->plan('premium');

        $this->get(route('billing'))->assertOk()->assertSee('Choose Premium');
        $this->postJson(route('billing.order'), ['plan_id' => $premium->id, 'months' => 12])->assertOk()->assertJson(['order_id' => 'order_A', 'amount' => 1533882, 'key' => 'rzp_test_x']);
        Http::assertSent(fn ($r) => $r['amount'] === 1533882 && $r['notes']['plan'] === 'Premium');

        // forged signature does nothing
        $this->post(route('billing.paid'), ['razorpay_payment_id' => 'pay_A', 'razorpay_order_id' => 'order_A', 'razorpay_signature' => 'x'])->assertSessionHas('error');
        $this->assertSame('expired', $this->school->fresh()->accessState());

        // webhook (browser closed) activates it; a second webhook / browser callback changes nothing
        $body = json_encode(['event' => 'order.paid', 'payload' => ['order' => ['entity' => ['id' => 'order_A']], 'payment' => ['entity' => ['id' => 'pay_A', 'order_id' => 'order_A']]]]);
        $h = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'wh')];
        $this->call('POST', '/razorpay/webhook', [], [], [], $h, $body)->assertOk();
        $this->call('POST', '/razorpay/webhook', [], [], [], $h, $body)->assertOk();
        $this->post(route('billing.paid'), ['razorpay_payment_id' => 'pay_A', 'razorpay_order_id' => 'order_A', 'razorpay_signature' => hash_hmac('sha256', 'order_A|pay_A', 'sec')])
            ->assertRedirect(route('dashboard'));
        $school = $this->school->fresh();
        $this->assertSame('active', $school->accessState());
        $this->assertSame($premium->id, $school->plan_id);
        $this->assertTrue($school->paid_until->isSameDay(now()->addYear()));
        $this->assertSame(1, PlanPayment::where('status', 'paid')->count());
        $this->get(route('billing'))->assertSee('Premium · 1 year');

        // renew the same package: added after the current end
        $this->postJson(route('billing.order'), ['plan_id' => $premium->id, 'months' => 1])->assertOk();
        app(Plans::class)->paid('order_B', 'pay_B');
        $this->assertTrue($school->fresh()->paid_until->isSameDay(now()->addYear()->addMonthNoOverflow()));
    }

    public function test_gst_is_added_and_a_tax_invoice_is_made(): void
    {
        foreach (['razorpay_key_id' => 'rzp_test_x', 'razorpay_key_secret' => 'sec', 'company_gstin' => '09ABCDE1234F1Z5', 'company_state' => 'Uttar Pradesh'] as $k => $v) {
            PlatformSetting::put($k, $v);
        }
        Http::fake(['api.razorpay.com/v1/orders' => Http::sequence()->push(['id' => 'order_G1'])->push(['id' => 'order_G2'])]);
        $this->school->forceFill(['state' => 'Uttar Pradesh'])->save();
        $this->actingAs($this->user('admin'));
        $std = $this->plan('standard');

        $this->postJson(route('billing.quote'), ['plan_id' => $std->id, 'months' => 12])->assertOk()->assertJson(['base' => 7999, 'gst' => 1439.82, 'gst_rate' => 18, 'amount' => 9438.82]);
        $this->postJson(route('billing.order'), ['plan_id' => $std->id, 'months' => 12, 'gstin' => 'bad'])->assertStatus(422);
        $this->postJson(route('billing.order'), ['plan_id' => $std->id, 'months' => 12, 'gstin' => '09aaacs1234a1z5'])->assertOk()->assertJson(['amount' => 943882]);
        $p = app(Plans::class)->paid('order_G1', 'pay_G1');
        $this->assertSame(799900, $p->base_amount);
        $this->assertSame(143982, $p->gst_amount);
        $this->assertSame('09AAACS1234A1Z5', $p->buyer_gstin);
        $y = now()->month >= 4 ? now()->year : now()->year - 1;
        $this->assertSame('TDS/'.$y.'-'.substr((string) ($y + 1), -2).'/0001', $p->invoice_no);

        $this->get(route('billing'))->assertSee('+ 18% GST')->assertSee('Invoice');
        $this->get(route('billing.invoice', $p))->assertOk()->assertSee('TAX INVOICE')->assertSee('CGST @ 9%')->assertSee('SGST @ 9%')->assertSee('7,999.00')->assertSee('9,438.82')->assertSee('09ABCDE1234F1Z5');

        // school in another state → IGST; next invoice number
        $this->school->forceFill(['state' => 'Bihar'])->save();
        $this->postJson(route('billing.order'), ['plan_id' => $std->id, 'months' => 1])->assertOk();
        $p2 = app(Plans::class)->paid('order_G2', 'pay_G2');
        $this->assertStringEndsWith('/0002', $p2->invoice_no);
        $this->get(route('billing.invoice', $p2))->assertSee('IGST @ 18%');

        // another school cannot open it; owner can; GST 0 → no tax
        $other = \App\Models\School::create(['name' => 'X', 'email' => 'x@x.test', 'paid_until' => now()->addMonth()]);
        $this->actingAs($this->user('admin', $other))->get(route('billing.invoice', $p))->assertNotFound();
        Tenant::set(null);
        $this->actingAs(User::where('email', 'owner@tds.test')->first())->get(route('super.invoice', $p))->assertOk();
        PlatformSetting::put('gst_rate', '0');
        $this->assertSame(0, Plans::gst(79900));
        $this->get('/')->assertDontSee('% GST');
    }

    public function test_changing_package_converts_days_left_and_owner_can_give_packages(): void
    {
        $this->onPlan('basic');
        $this->school->forceFill(['paid_until' => now()->addDays(60)])->save();
        $plans = app(Plans::class);
        // 60 days of Basic (₹399) ≈ 29 days of Premium (₹1,299 ... ratio 0.307) → 18 days, then +1 month
        [$from, $to] = $plans->period($this->school->fresh(), $this->plan('premium'), 1);
        $this->assertEqualsWithDelta(now()->addDays((int) floor(60 * 399 / 1299))->timestamp, $from->timestamp, 86400);

        // owner gives Standard for a year, paid by cash
        $owner = User::where('email', 'owner@tds.test')->first();
        Tenant::set(null);
        $this->actingAs($owner)->post(route('super.schools.plan', $this->school), ['plan_id' => $this->plan('standard')->id, 'months' => 12, 'note' => 'Paid cash'])->assertSessionHas('success');
        $s = $this->school->fresh();
        $this->assertSame($this->plan('standard')->id, $s->plan_id);
        $this->assertSame('Paid cash', $s->planPayments()->first()->note);
        $this->get(route('super.schools.show', $s))->assertOk()->assertSee('Give a package');

        // owner edits a package
        $this->put(route('super.plans.update', $this->plan('basic')), ['name' => 'Starter', 'price_monthly' => 499, 'price_yearly' => 4999, 'max_students' => 200, 'max_users' => 2, 'features' => ['branding'], 'is_active' => 1])
            ->assertSessionHas('success');
        $b = $this->plan('basic');
        $this->assertSame('Starter', $b->name);
        $this->assertTrue($b->has('branding'));
        $this->get(route('super.plans'))->assertOk()->assertSee('Starter');
    }

    public function test_basic_package_locks_modules_reports_roles_and_limits(): void
    {
        $this->onPlan('basic');
        $admin = $this->user('admin');
        $this->actingAs($admin);

        foreach (['/enquiries', '/staff', '/transport', '/staff/payroll'] as $u) {
            $this->get($u)->assertRedirect(route('billing'));
        }
        $this->get(route('dashboard'))->assertOk()->assertSee('Standard')->assertSee('Premium')->assertDontSee('New Enquiry');
        $this->get(route('reports.show', 'daily'))->assertOk();
        $this->get(route('reports.show', 'summary'))->assertRedirect(route('billing'));
        $this->get(route('reports.index'))->assertOk()->assertSee('bi-lock-fill', false);
        $this->get(route('students.index'))->assertOk();
        $this->assertFalse($this->school->fresh()->isWhiteLabel(), 'no own branding in Basic');

        // roles: only admin + accounts; and only 2 logins (admin from seeder + this admin = already 2+)
        $this->post(route('users.store'), ['name' => 'P', 'email' => 'p@x.test', 'role' => 'principal', 'is_active' => 1, 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertSessionHasErrors('role');
        $this->post(route('users.store'), ['name' => 'A', 'email' => 'a@x.test', 'role' => 'accountant', 'is_active' => 1, 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertSessionHas('error');

        // a principal login (left from before) cannot work any more
        $principal = $this->user('principal');
        $this->actingAs($principal)->get('/dashboard')->assertRedirect(route('login'));

        // student limit
        $this->plan('basic')->update(['max_students' => \App\Models\Student::whereIn('status', ['pending', 'active'])->count()]);
        $this->actingAs($admin)->post(route('admissions.store'), $this->admissionData())->assertSessionHas('error');

        // Standard opens staff + reception, not transport
        $this->onPlan('standard');
        $this->actingAs($admin)->get('/staff')->assertOk();
        $this->get('/enquiries')->assertOk();
        $this->get('/transport')->assertRedirect(route('billing'));
        $this->assertTrue($this->school->fresh()->isWhiteLabel());

        // cannot buy a package smaller than the school
        PlatformSetting::put('razorpay_key_id', 'k');
        PlatformSetting::put('razorpay_key_secret', 's');
        $this->plan('basic')->update(['max_students' => 1]);
        $this->postJson(route('billing.quote'), ['plan_id' => $this->plan('basic')->id, 'months' => 1])->assertStatus(422)->assertJsonFragment(['ok' => false]);
    }
}
