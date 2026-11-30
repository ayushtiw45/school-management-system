<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Support\Facades\Cache;

class AuditAndBackupTest extends SchoolTestCase
{
    public function test_changes_and_deletions_are_logged_with_who_did_them(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);
        $student = $this->admit(['first_name' => 'Riya', 'last_name' => 'Verma']);
        $this->actingAs($admin); // admit() works as its own user

        $student->update(['father_name' => 'New Father']);
        $log = AuditLog::where('subject_type', 'Student')->where('action', 'updated')->latest('id')->first();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('New Father', $log->changes['father_name'][1]);
        $this->assertStringContainsString('Riya Verma', $log->label);
        $this->assertSame($this->school->id, $log->school_id);

        $fee = $student->fees()->orderBy('id')->first();
        $this->post(route('payments.store', $student), ['lines' => [$fee->id => ['amount' => 300]], 'payment_date' => now()->toDateString(), 'method' => 'cash'])->assertRedirect();
        $payment = Payment::latest('id')->first();
        $this->assertTrue(AuditLog::where('subject_type', 'Payment')->where('action', 'created')->exists());
        $this->delete(route('payments.destroy', $payment))->assertRedirect();
        $del = AuditLog::where('subject_type', 'Payment')->where('action', 'deleted')->first();
        $this->assertNotNull($del);
        $this->assertStringContainsString($payment->receipt_no, $del->label);
        $this->assertEquals((float) $payment->amount, (float) $del->changes['amount']);

        // passwords never show
        $admin->update(['password' => 'another-secret']);
        $pw = AuditLog::where('subject_type', 'User')->where('action', 'updated')->latest('id')->first();
        $this->assertSame(['(old)', '(changed)'], $pw->changes['password']);
    }

    public function test_activity_log_pages(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);
        Expense::create(['expense_category_id' => \App\Models\ExpenseCategory::first()?->id, 'expense_date' => now(), 'amount' => 500, 'title' => 'Chalk box'])->delete();

        $this->get(route('activity.index'))->assertOk()->assertSee('Activity Log')->assertSee('Chalk box')->assertSee('deleted today');
        $this->get(route('activity.index', ['action' => 'deleted']))->assertOk()->assertSee('Chalk box');
        $this->actingAs($this->user('principal'))->get(route('activity.index'))->assertOk();
        $this->actingAs($this->user('accountant'))->get(route('activity.index'))->assertForbidden();

        Tenant::set(null);
        $this->actingAs(User::where('email', 'owner@tds.test')->first())->get(route('super.activity'))->assertOk()->assertSee('Chalk box');
        $this->get(route('super.activity', ['school_id' => $this->school->id]))->assertOk()->assertSee('Chalk box');
    }

    public function test_nightly_backup_command_and_health_page(): void
    {
        $this->travelTo(now()->next('Monday')->setTime(2, 30));
        $old = AuditLog::create(['school_id' => $this->school->id, 'action' => 'updated', 'subject_type' => 'Student', 'label' => 'old entry']);
        AuditLog::whereKey($old->id)->update(['created_at' => now()->subYears(2)]);

        $this->artisan('backup:run')->assertSuccessful();
        $this->assertNotNull(Cache::get('backup:last'));
        $this->assertDatabaseMissing('audit_logs', ['id' => $old->id]); // older than a year is removed

        Tenant::set(null);
        $owner = User::where('email', 'owner@tds.test')->first();
        Cache::forever('scheduler:last_run', now()->toIso8601String());
        $this->actingAs($owner)->get(route('super.health'))->assertOk()
            ->assertSee('Live setup checklist')->assertSee('Cron job running')->assertSee('Razorpay webhook')->assertSee(route('razorpay.webhook'))
            ->assertSee('artisan schedule:run');
        $this->actingAs($this->user('admin'))->get(route('super.health'))->assertForbidden();
    }

    public function test_scheduler_has_backup_and_heartbeat(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());
        $this->assertTrue($events->contains(fn ($e) => str_contains((string) $e->command, 'backup:run')));
        $this->assertTrue($events->contains(fn ($e) => $e->description === 'heartbeat'));
    }
}
