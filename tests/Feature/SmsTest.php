<?php

namespace Tests\Feature;

use App\Models\NotificationLog;
use App\Models\Plan;
use App\Models\PlanPayment;
use App\Models\PlatformSetting;
use App\Models\Setting;
use App\Models\User;
use App\Services\Sms;
use App\Support\Tenant;
use Illuminate\Support\Facades\Http;

class SmsTest extends SchoolTestCase
{
    private function owner(): User
    {
        return User::where('email', 'owner@tds.test')->firstOrFail();
    }

    /** Owner switches Fast2SMS on through the owner panel, with Message IDs for every type. */
    private function switchOn(array $messageIds = ['fee_due' => '1001', 'payment' => '1002', 'admission' => '1003', 'holiday' => '1004', 'ptm' => '1005', 'exam' => '1006']): void
    {
        $tenant = Tenant::school();
        Tenant::set(null);
        $tpl = [];
        foreach (Sms::DEFAULT_TEMPLATES as $type => $t) {
            $tpl[$type] = ['message_id' => $messageIds[$type] ?? '', 'text' => $t['text'], 'vars' => $t['vars']];
        }
        $this->actingAs($this->owner())->put(route('super.sms.update'), [
            'sms_provider' => 'fast2sms', 'fast2sms_api_key' => 'KEY123', 'sms_sender_id' => 'tdssch', 'sms_cost_paise' => 25,
            'tpl' => $tpl, 'packs' => [['qty' => 1000, 'price' => 300], ['qty' => 500, 'price' => 150], ['qty' => '', 'price' => '']],
        ])->assertSessionHas('success')->assertSessionMissing('error');
        Tenant::set($tenant);
        Setting::put('notify_channel', 'sms');
        Setting::put('school_name', 'Sunrise Public School');
    }

    public function test_sms_is_not_part_of_any_package_any_more(): void
    {
        foreach (Plan::all() as $plan) {
            $this->assertFalse($plan->has('sms'), $plan->code);
        }
        $this->assertArrayNotHasKey('sms', Plan::FEATURES);
        Tenant::set(null);
        $this->get('/')->assertOk()->assertSee('SMS packs');
    }

    public function test_owner_settings_are_saved_and_key_is_kept_secret(): void
    {
        $this->switchOn();
        $this->assertTrue(Sms::ready());
        $this->assertSame('TDSSCH', PlatformSetting::get('sms_sender_id'));
        $this->assertSame([['qty' => 500, 'price' => 150.0], ['qty' => 1000, 'price' => 300.0]], Sms::packs());
        $this->assertSame('1002', Sms::template('payment')['message_id']);

        Tenant::set(null);
        $this->actingAs($this->owner())->get(route('super.sms'))->assertOk()->assertSee('SMS is ON')->assertDontSee('KEY123');

        // saving again with an empty key keeps the key
        $this->put(route('super.sms.update'), ['sms_provider' => 'fast2sms', 'fast2sms_api_key' => '', 'sms_sender_id' => 'TDSSCH', 'sms_cost_paise' => 25, 'tpl' => [], 'packs' => []])->assertSessionHas('success');
        $this->assertSame('KEY123', PlatformSetting::get('fast2sms_api_key'));

        // a wrong sender ID is refused
        $this->put(route('super.sms.update'), ['sms_provider' => 'fast2sms', 'sms_sender_id' => 'TDS1', 'sms_cost_paise' => 25])->assertSessionHasErrors('sms_sender_id');
    }

    public function test_admission_sms_goes_by_fast2sms_template_and_uses_a_credit(): void
    {
        $this->switchOn();
        $this->school->forceFill(['sms_credits' => 5])->save();
        Http::fake(['www.fast2sms.com/*' => Http::response(['return' => true, 'request_id' => 'req1', 'message' => ['SMS sent successfully.']])]);

        $student = $this->admit(['first_name' => 'Aarav', 'last_name' => 'Sharma', 'father_phone' => '9876543210']);

        $log = NotificationLog::where('type', 'admission')->where('channel', 'sms')->latest('id')->first();
        $this->assertSame('sent', $log->status);
        $this->assertSame(1, $log->credits);
        $this->assertSame(4, $this->school->fresh()->sms_credits);
        $this->assertStringContainsString('admission of Aarav Sharma is confirmed', $log->message);
        $this->assertStringContainsString('Welcome to Sunrise Public School', $log->message);
        Http::assertSent(fn ($r) => $r->url() === Sms::ENDPOINT && $r->hasHeader('authorization', 'KEY123') && $r['route'] === 'dlt' && $r['sender_id'] === 'TDSSCH'
            && $r['message'] === '1003' && $r['numbers'] === '9876543210'
            && $r['variables_values'] === 'Aarav Sharma|'.($student->fresh()->student_code ?: $student->admission_no).'|Sunrise Public School');
    }

    public function test_without_credits_nothing_is_sent(): void
    {
        $this->switchOn();
        $this->school->forceFill(['sms_credits' => 0])->save();
        Http::fake();

        $this->admit();

        $log = NotificationLog::where('channel', 'sms')->latest('id')->first();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('No SMS credits left', $log->response);
        Http::assertNothingSent();
        $this->actingAs($this->user('admin'))->get(route('notifications.index'))->assertOk()->assertSee('SMS credits left')->assertSee('Buy SMS pack');
    }

    public function test_failed_sms_gives_the_credit_back_and_can_be_retried(): void
    {
        $this->switchOn();
        $this->school->forceFill(['sms_credits' => 3])->save();
        Http::fakeSequence('www.fast2sms.com/*')->push(['return' => false, 'message' => 'Invalid Message ID'], 200)->push(['return' => true, 'request_id' => 'r2'], 200);

        $this->admit();
        $log = NotificationLog::where('channel', 'sms')->latest('id')->first();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('Invalid Message ID', $log->response);
        $this->assertSame(3, $this->school->fresh()->sms_credits);

        $this->actingAs($this->user('admin'))->post(route('notifications.retry', $log))->assertRedirect();
        $this->assertSame('sent', $log->fresh()->status);
        $this->assertSame(2, $this->school->fresh()->sms_credits);
    }

    public function test_message_type_without_message_id_is_not_sent(): void
    {
        $this->switchOn(['fee_due' => '1001']); // admission has no Message ID
        $this->school->forceFill(['sms_credits' => 3])->save();
        Http::fake();

        $this->admit();

        $log = NotificationLog::where('channel', 'sms')->latest('id')->first();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('not set up', $log->response);
        $this->assertSame(3, $this->school->fresh()->sms_credits);
        Http::assertNothingSent();
    }

    public function test_holiday_announcement_by_sms_and_own_text_only_by_whatsapp(): void
    {
        $this->switchOn();
        $this->admit(['father_phone' => '9876500001']);
        $this->admit(['father_phone' => '9876500002']);
        $this->school->forceFill(['sms_credits' => 10])->save();
        NotificationLog::query()->delete();
        Http::fake(['www.fast2sms.com/*' => Http::response(['return' => true, 'request_id' => 'x'])]);
        $this->actingAs($this->user('admin'));

        $this->get(route('notifications.announce'))->assertOk()->assertSee('Holiday')->assertSee('Parent-Teacher Meeting');

        $this->post(route('notifications.announce.send'), ['channel' => 'sms', 'kind' => 'holiday', 'date' => '2026-11-12', 'reason' => 'Diwali'])->assertRedirect();
        $logs = NotificationLog::where('type', 'announcement')->get();
        $this->assertTrue($logs->count() >= 2);
        $this->assertSame('Dear Parent, Sunrise Public School will remain closed on 12-11-2026 on account of Diwali. -TDS', $logs->first()->message);
        Http::assertSent(fn ($r) => $r['message'] === '1004' && $r['variables_values'] === 'Sunrise Public School|12-11-2026|Diwali');

        // own text cannot go by SMS on the DLT route
        $this->post(route('notifications.announce.send'), ['channel' => 'sms', 'kind' => 'custom', 'message' => 'Hello'])->assertSessionHasErrors('kind');
        $this->post(route('notifications.announce.send'), ['channel' => 'whatsapp', 'kind' => 'custom', 'message' => 'Hello {student}'])->assertRedirect()->assertSessionHas('success');
    }

    public function test_values_are_cleaned_for_the_dlt_route(): void
    {
        $this->switchOn();
        $v = Sms::slotValues('fee_due', ['amount' => '2,400.00', 'student' => "A|B\nC", 'school' => str_repeat('x', 50)]);
        $this->assertSame(['240000', 'A/B C', str_repeat('x', Sms::MAX_VALUE)], $v);
        $this->assertSame(1, Sms::parts(str_repeat('a', 160)));
        $this->assertSame(2, Sms::parts(str_repeat('a', 161)));
        $this->assertSame(2, Sms::parts(str_repeat('अ', 71)));
    }

    public function test_school_buys_an_sms_pack_and_gets_a_tax_invoice(): void
    {
        $this->switchOn();
        foreach (['razorpay_key_id' => 'rzp_test_x', 'razorpay_key_secret' => 'sec', 'razorpay_webhook_secret' => 'wh'] as $k => $v) {
            PlatformSetting::put($k, $v);
        }
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_S1'])]);
        $this->school->forceFill(['sms_credits' => 20])->save();
        $this->actingAs($this->user('admin'));

        $this->get(route('billing'))->assertOk()->assertSee('SMS credits')->assertSee('1,000 SMS');
        // pack 1 = 1,000 SMS for ₹300 + 18% GST = ₹354
        $this->postJson(route('billing.sms-order'), ['pack' => 1])->assertOk()->assertJson(['order_id' => 'order_S1', 'amount' => 35400]);
        Http::assertSent(fn ($r) => $r['amount'] === 35400 && $r['notes']['sms_pack'] === '1000');
        $this->postJson(route('billing.sms-order'), ['pack' => 9])->assertStatus(422);

        $this->post(route('billing.paid'), ['razorpay_payment_id' => 'pay_S1', 'razorpay_order_id' => 'order_S1', 'razorpay_signature' => hash_hmac('sha256', 'order_S1|pay_S1', 'sec')])
            ->assertRedirect(route('billing'))->assertSessionHas('success');
        $this->assertSame(1020, $this->school->fresh()->sms_credits);

        // the webhook for the same order does not add the credits twice
        $body = json_encode(['event' => 'order.paid', 'payload' => ['order' => ['entity' => ['id' => 'order_S1']], 'payment' => ['entity' => ['id' => 'pay_S1']]]]);
        $this->call('POST', route('razorpay.webhook'), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'wh'), 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertSame(1020, $this->school->fresh()->sms_credits);

        $p = PlanPayment::where('razorpay_order_id', 'order_S1')->first();
        $this->assertTrue($p->isSmsPack());
        $this->assertNull($p->plan_id);
        $this->assertNotNull($p->invoice_no);
        $this->assertSame(5400, $p->gst_amount);
        $this->get(route('billing.invoice', $p))->assertOk()->assertSee('SMS pack')->assertSee('1,000 SMS credits');
        $this->get(route('billing'))->assertSee('SMS pack · 1,000 SMS');
    }

    public function test_only_admin_buys_and_packs_need_sms_switched_on(): void
    {
        $this->actingAs($this->user('accountant'))->postJson(route('billing.sms-order'), ['pack' => 0])->assertForbidden();
        $this->actingAs($this->user('admin'))->postJson(route('billing.sms-order'), ['pack' => 0])->assertStatus(503);
    }

    public function test_owner_gives_credits_sends_test_and_checks_balance(): void
    {
        $this->switchOn();
        Tenant::set(null);
        $this->actingAs($this->owner());
        $this->school->forceFill(['sms_credits' => 0])->save();

        $this->post(route('super.sms.give'), ['school_id' => $this->school->id, 'qty' => 500, 'note' => 'Paid cash'])->assertSessionHas('success');
        $this->assertSame(500, $this->school->fresh()->sms_credits);
        $this->post(route('super.sms.give'), ['school_id' => $this->school->id, 'qty' => -700])->assertSessionHas('success');
        $this->assertSame(0, $this->school->fresh()->sms_credits);

        Http::fake([Sms::ENDPOINT => Http::response(['return' => true, 'request_id' => 't1']), Sms::WALLET => Http::response(['return' => true, 'wallet' => '48.75'])]);
        $this->post(route('super.sms.test'), ['mobile' => '9876543210', 'type' => 'fee_due'])->assertSessionHas('success');
        Http::assertSent(fn ($r) => $r->url() === Sms::ENDPOINT && $r['variables_values'] === '2400|Aarav Sharma|Demo Public School');
        $this->post(route('super.sms.balance'))->assertSessionHas('success', 'Fast2SMS wallet balance: ₹48.75');

        $this->get(route('super.sms'))->assertOk()->assertSee($this->school->name);
        $this->get(route('super.schools.show', $this->school))->assertOk()->assertSee('SMS credits');
    }

    public function test_fee_reminder_uses_amount_student_and_school(): void
    {
        $this->switchOn();
        $this->school->forceFill(['sms_credits' => 50])->save();
        Http::fake(['www.fast2sms.com/*' => Http::response(['return' => true, 'request_id' => 'x'])]);
        $student = $this->admit(['first_name' => 'Kabir', 'last_name' => 'Singh']);
        NotificationLog::query()->delete();

        $count = app(\App\Services\NotificationService::class)->feeDueReminders(collect([$student->fresh()]), now()->addYear());

        $this->assertSame(1, $count);
        $log = NotificationLog::where('type', 'fee_due')->first();
        $this->assertMatchesRegularExpression('/^Dear Parent, fee of Rs \d+ for Kabir Singh is pending at Sunrise Public School\./', $log->message);
    }
}
