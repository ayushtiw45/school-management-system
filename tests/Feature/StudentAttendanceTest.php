<?php

namespace Tests\Feature;

use App\Models\NotificationLog;
use App\Models\PlatformSetting;
use App\Models\Setting;
use App\Models\StudentAttendance;
use App\Services\Sms;
use App\Support\Tenant;
use Illuminate\Support\Facades\Http;

class StudentAttendanceTest extends SchoolTestCase
{
    public function test_marking_attendance_for_a_section(): void
    {
        $a = $this->admit(['first_name' => 'Asha']);
        $b = $this->admit(['first_name' => 'Bunty']);
        $section = $a->fresh()->section_id;
        $this->actingAs($this->user('admin'));

        $this->get(route('attendance.index'))->assertOk()->assertSee('Not marked');
        $this->get(route('attendance.sheet', ['section_id' => $section]))->assertOk()->assertSee('Asha')->assertSee('All present');

        $this->post(route('attendance.save'), ['section_id' => $section, 'date' => today()->toDateString(), 'status' => [$a->id => 'present', $b->id => 'absent']])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('absent', StudentAttendance::where('student_id', $b->id)->first()->status);
        $this->assertSame(1, StudentAttendance::where('student_id', $a->id)->count());

        // saving again changes, does not duplicate
        $this->post(route('attendance.save'), ['section_id' => $section, 'date' => today()->toDateString(), 'status' => [$a->id => 'late', $b->id => 'present']])->assertRedirect();
        $this->assertSame(2, StudentAttendance::count());
        $this->assertSame('late', StudentAttendance::where('student_id', $a->id)->first()->status);

        $this->get(route('attendance.register', ['section_id' => $section, 'month' => now()->format('Y-m')]))->assertOk()->assertSee('Asha')->assertSee('100');
        $this->get(route('attendance.index'))->assertOk()->assertSee('0 absent');

        // no future dates
        $this->post(route('attendance.save'), ['section_id' => $section, 'date' => today()->addDay()->toDateString(), 'status' => [$a->id => 'present']])->assertSessionHasErrors('date');
    }

    public function test_absent_parents_get_an_sms_once(): void
    {
        $tpl = [];
        foreach (Sms::DEFAULT_TEMPLATES as $type => $t) {
            $tpl[$type] = ['message_id' => $type === 'absent' ? '2001' : '', 'text' => $t['text'], 'vars' => $t['vars']];
        }
        foreach (['sms_provider' => 'fast2sms', 'fast2sms_api_key' => 'K', 'sms_sender_id' => 'TDSSCH', 'sms_templates' => json_encode($tpl)] as $k => $v) {
            PlatformSetting::put($k, $v);
        }
        Setting::put('school_name', 'Sunrise Public School');
        Http::fake(['www.fast2sms.com/*' => Http::response(['return' => true, 'request_id' => 'x'])]);
        $s = $this->admit(['first_name' => 'Chintu', 'last_name' => 'Rao']);
        $this->school->forceFill(['sms_credits' => 10])->save();
        NotificationLog::query()->delete();
        $this->actingAs($this->user('admin'));

        $this->get(route('attendance.sheet', ['section_id' => $s->section_id]))->assertSee('Send SMS to parents of absent students');
        $this->post(route('attendance.save'), ['section_id' => $s->section_id, 'date' => today()->toDateString(), 'status' => [$s->id => 'absent'], 'notify' => 1])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'SMS sent to 1'));
        Http::assertSent(fn ($r) => $r['message'] === '2001' && $r['variables_values'] === 'Chintu Rao|Sunrise Public School|'.today()->format('d-m-Y'));
        $this->assertSame(9, $this->school->fresh()->sms_credits);

        // saving the same absence again does not send a second SMS
        $this->post(route('attendance.save'), ['section_id' => $s->section_id, 'date' => today()->toDateString(), 'status' => [$s->id => 'absent'], 'notify' => 1]);
        $this->assertSame(1, NotificationLog::where('type', 'absent')->count());
        $this->get(route('attendance.sheet', ['section_id' => $s->section_id]))->assertSee('wa.me', false);
    }

    public function test_teacher_login_marks_attendance_only(): void
    {
        $s = $this->admit();
        $teacher = $this->user('teacher');
        $this->actingAs($teacher)->get(route('dashboard'))->assertRedirect(route('attendance.index'));
        $this->get(route('attendance.index'))->assertOk()->assertSee('Student Attendance');
        $this->post(route('attendance.save'), ['section_id' => $s->section_id, 'date' => today()->toDateString(), 'status' => [$s->id => 'present']])->assertRedirect();
        $this->get(route('payments.index'))->assertForbidden();
        $this->get(route('settings.edit'))->assertForbidden();

        // accounts can look, not change
        $this->actingAs($this->user('accountant'))->get(route('attendance.sheet', ['section_id' => $s->section_id]))->assertOk();
        $this->post(route('attendance.save'), ['section_id' => $s->section_id, 'date' => today()->toDateString(), 'status' => [$s->id => 'absent']])->assertForbidden();
    }

    public function test_teacher_login_needs_standard_or_premium(): void
    {
        $this->school->forceFill(['plan_id' => \App\Models\Plan::where('code', 'basic')->value('id'), 'trial_ends_at' => null, 'paid_until' => now()->addMonth()])->save();
        Tenant::set($this->school->fresh());
        $this->actingAs($this->user('admin'))->post(route('users.store'), ['name' => 'T', 'email' => 't@x.test', 'role' => 'teacher', 'is_active' => 1, 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertSessionHasErrors('role');
    }

    public function test_app_can_be_installed_on_a_phone(): void
    {
        $m = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $m['display']);
        foreach ($m['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->actingAs($this->user('admin'))->get(route('dashboard'))->assertSee('manifest.webmanifest')->assertSee('serviceWorker')->assertSee('Install app');
    }
}
