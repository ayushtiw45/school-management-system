<?php

namespace Tests\Feature;

use App\Models\Exam\Exam;
use App\Models\OnlineFeePayment;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Student;
use App\Support\Tenant;
use Illuminate\Support\Facades\Http;

class ParentPortalTest extends SchoolTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->school->forceFill(['plan_id' => Plan::where('code', 'premium')->value('id'), 'trial_ends_at' => null, 'paid_until' => now()->addMonth()])->save();
        Tenant::set($this->school->fresh());
    }

    private function login(Student $s, string $mobile = '9876543210')
    {
        return $this->post(route('parent.login.post', $this->school), ['student_id' => strtolower($s->fresh()->student_code ?: $s->admission_no), 'mobile' => '+91 '.$mobile]);
    }

    public function test_parent_logs_in_with_student_id_and_mobile_and_sees_siblings(): void
    {
        $a = $this->admit(['first_name' => 'Aman', 'father_phone' => '9876543210']);
        $b = $this->admit(['first_name' => 'Bela', 'father_phone' => '98765 43210']);
        $other = $this->admit(['first_name' => 'Other', 'father_phone' => '9000000000']);
        auth()->logout();

        $this->get(route('parent.login', $this->school))->assertOk()->assertSee('Parent login');
        $this->get(route('parent.home', $this->school))->assertRedirect(route('parent.login', $this->school));
        $this->login($a, '9111111111')->assertSessionHasErrors('student_id');

        $this->login($a)->assertRedirect(route('parent.home', $this->school));
        $this->get(route('parent.home', $this->school))->assertOk()->assertSee('Aman')->assertSee('Bela')->assertDontSee('Other')->assertSee('Fees due');
        $this->get(route('parent.switch', [$this->school, $b->id]))->assertRedirect();
        $this->get(route('parent.fees', $this->school))->assertOk()->assertSee('Fees due · Bela');
        $this->get(route('parent.switch', [$this->school, $other->id]))->assertNotFound();
        $this->get(route('parent.attendance', $this->school))->assertOk();
        $this->get(route('parent.results', $this->school))->assertOk()->assertSee('No results published yet');

        $this->post(route('parent.logout', $this->school))->assertRedirect(route('parent.login', $this->school));
        $this->get(route('parent.home', $this->school))->assertRedirect(route('parent.login', $this->school));
    }

    public function test_too_many_wrong_tries_are_blocked(): void
    {
        $a = $this->admit();
        auth()->logout();
        for ($i = 0; $i < 6; $i++) {
            $this->login($a, '9111111111');
        }
        $this->login($a)->assertSessionHasErrors(['student_id' => 'Too many tries. Please wait 10 minute(s).']);
    }

    public function test_receipts_only_of_own_children_and_published_results(): void
    {
        $a = $this->admit(['father_phone' => '9876543210']);
        $other = $this->admit(['father_phone' => '9000000000']);
        $fee = $other->fees()->first();
        $this->actingAs($this->user('admin'))->post(route('payments.store', $other), ['lines' => [$fee->id => ['amount' => 100]], 'payment_date' => now()->toDateString(), 'method' => 'cash']);
        $otherPayment = Payment::where('student_id', $other->id)->first();
        $fa = $a->fees()->first();
        $this->post(route('payments.store', $a), ['lines' => [$fa->id => ['amount' => 100]], 'payment_date' => now()->toDateString(), 'method' => 'cash']);
        $own = Payment::where('student_id', $a->id)->first();
        $exam = Exam::create(['name' => 'Annual', 'published' => false]);
        auth()->logout();

        $this->login($a);
        $this->get(route('parent.receipt', [$this->school, $own]))->assertOk()->assertSee($own->receipt_no)->assertDontSee('Cancel Receipt');
        $this->get(route('parent.receipt', [$this->school, $otherPayment]))->assertNotFound();
        $this->get(route('parent.report-card', [$this->school, $exam]))->assertNotFound();
    }

    public function test_online_payment_into_the_schools_razorpay_makes_a_receipt_once(): void
    {
        Setting::put('rzp_key_id', 'rzp_test_school');
        Setting::put('rzp_key_secret', 'schoolsecret');
        Setting::put('rzp_webhook_secret', 'schoolhook');
        Setting::put('parent_pay_enabled', '1');
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_P1'])]);
        $a = $this->admit(['father_phone' => '9876543210']);
        $fees = $a->fees()->orderBy('id')->take(2)->get();
        $amount = $fees->sum(fn ($f) => $f->balance());
        auth()->logout();
        $this->login($a);

        $this->get(route('parent.fees', $this->school))->assertSee('Pay online');
        $this->postJson(route('parent.pay', $this->school), ['fees' => []])->assertStatus(422);
        $this->postJson(route('parent.pay', $this->school), ['fees' => $fees->pluck('id')->all()])->assertOk()
            ->assertJson(['order_id' => 'order_P1', 'key' => 'rzp_test_school', 'amount' => (int) round($amount * 100)]);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Basic '.base64_encode('rzp_test_school:schoolsecret')));

        $this->post(route('parent.paid', $this->school), ['razorpay_payment_id' => 'pay_P1', 'razorpay_order_id' => 'order_P1', 'razorpay_signature' => 'bad'])->assertSessionHas('error');
        $this->post(route('parent.paid', $this->school), ['razorpay_payment_id' => 'pay_P1', 'razorpay_order_id' => 'order_P1', 'razorpay_signature' => hash_hmac('sha256', 'order_P1|pay_P1', 'schoolsecret')])
            ->assertRedirect(route('parent.fees', $this->school))->assertSessionHas('success', fn ($m) => str_contains($m, 'Receipt No'));

        $payment = Payment::where('student_id', $a->id)->where('method', 'online')->first();
        $this->assertNotNull($payment);
        $this->assertEquals($amount, (float) $payment->amount);
        $this->assertSame('pay_P1', $payment->reference_no);
        $this->assertSame('paid', OnlineFeePayment::first()->status);

        // the webhook for the same order does not make a second receipt
        $body = json_encode(['event' => 'order.paid', 'payload' => ['order' => ['entity' => ['id' => 'order_P1']], 'payment' => ['entity' => ['id' => 'pay_P1']]]]);
        $this->call('POST', route('parent.webhook', $this->school), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'schoolhook'), 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->call('POST', route('parent.webhook', $this->school), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => 'bad', 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
        $this->assertSame(1, Payment::where('method', 'online')->count());
    }

    public function test_portal_is_premium_only_and_admin_settings(): void
    {
        $this->actingAs($this->user('admin'))->get(route('parent-portal.show'))->assertOk()->assertSee(route('parent.login', $this->school))->assertSee('Share on WhatsApp');
        $this->post(route('parent-portal.save'), ['parent_pay_enabled' => 1])->assertSessionHasErrors('rzp_key_id');
        $this->post(route('parent-portal.save'), ['parent_pay_enabled' => 1, 'rzp_key_id' => 'rzp_live_abc', 'rzp_key_secret' => 'sec'])->assertSessionHas('success');
        $this->assertSame('1', Setting::get('parent_pay_enabled'));
        $this->get(route('parent-portal.show'))->assertDontSee('sec"', false);

        $this->school->forceFill(['plan_id' => Plan::where('code', 'standard')->value('id')])->save();
        Tenant::set($this->school->fresh());
        $this->get(route('parent-portal.show'))->assertForbidden()->assertSee('Upgrade to Premium');
        auth()->logout();
        $this->get(route('parent.login', $this->school))->assertNotFound();
    }
}
