<?php

namespace Tests\Feature;

use App\Models\Exam\Exam;
use App\Models\Exam\ExamMark;
use App\Models\Exam\ExamSubject;
use App\Models\Hr\Subject;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Services\Results;
use App\Support\Tenant;

class ExamTest extends SchoolTestCase
{
    private function setUpExam(): array
    {
        $a = $this->admit(['first_name' => 'Asha', 'last_name' => 'Rani']);
        $b = $this->admit(['first_name' => 'Bunty', 'last_name' => 'Lal']);
        $c = $this->admit(['first_name' => 'Chhavi', 'last_name' => 'Jain']);
        $section = $a->fresh()->section;
        $class = SchoolClass::find($section->school_class_id);
        $this->actingAs($this->user('admin'));

        $this->post(route('exams.store'), ['name' => 'Half Yearly', 'start_date' => '2026-09-10', 'end_date' => '2026-09-20'])->assertRedirect();
        $exam = Exam::first();
        $eng = Subject::firstOrCreate(['name' => 'English']);
        $math = Subject::firstOrCreate(['name' => 'Mathematics']);
        $this->post(route('exams.setup.save', [$exam, $class]), ['rows' => [
            $eng->id => ['on' => 1, 'max' => 100, 'pass' => 33, 'date' => '2026-09-10', 'time' => '9:00 AM'],
            $math->id => ['on' => 1, 'max' => 50, 'pass' => 17],
        ], 'new_subject' => 'Drawing'])->assertRedirect(route('exams.show', $exam));

        return [$exam, $section, $class, $a, $b, $c, $eng, $math];
    }

    public function test_exam_setup_marks_results_and_ranks(): void
    {
        [$exam, $section, $class, $a, $b, $c, $eng, $math] = $this->setUpExam();
        $this->assertSame(3, ExamSubject::where('exam_id', $exam->id)->where('school_class_id', $class->id)->count()); // incl. Drawing
        $drawing = ExamSubject::whereHas('subject', fn ($q) => $q->where('name', 'Drawing'))->first();
        $es = fn ($s) => ExamSubject::where('exam_id', $exam->id)->where('subject_id', $s->id)->where('school_class_id', $class->id)->first()->id;

        $this->get(route('exams.show', $exam))->assertOk()->assertSee($class->name)->assertSee('3 subjects');
        $this->get(route('exams.marks', [$exam, $section]))->assertOk()->assertSee('Asha Rani')->assertSee('/ 50');

        $this->post(route('exams.marks.save', [$exam, $section]), ['m' => [
            $a->id => [$es($eng) => '90', $es($math) => '45', $drawing->id => '80'],
            $b->id => [$es($eng) => '30', $es($math) => 'A', $drawing->id => '70'],
            $c->id => [$es($eng) => '90', $es($math) => '45', $drawing->id => '80'],
        ]])->assertSessionHas('success');
        $this->assertSame(9, ExamMark::count());
        $this->assertTrue((bool) ExamMark::where('student_id', $b->id)->where('exam_subject_id', $es($math))->first()->absent);

        // wrong marks are refused, the rest is saved
        $this->post(route('exams.marks.save', [$exam, $section]), ['m' => [$a->id => [$es($math) => '60']]])->assertSessionHas('error', fn ($m) => str_contains($m, '0 to 50'));
        $this->assertEquals(45, (float) ExamMark::where('student_id', $a->id)->where('exam_subject_id', $es($math))->first()->marks);

        $r = Results::section($exam, $section)['rows']->keyBy(fn ($x) => $x['student']->id);
        $this->assertEquals(215, $r[$a->id]['total']);
        $this->assertEquals(86.0, $r[$a->id]['percent']);
        $this->assertSame('A2', $r[$a->id]['grade']);
        $this->assertSame(1, $r[$a->id]['rank']);
        $this->assertSame(1, $r[$c->id]['rank'], 'equal totals share the rank');
        $this->assertSame(3, $r[$b->id]['rank']);
        $this->assertSame('Fail', $r[$b->id]['result']); // English 30 < 33 and absent in Maths
        $this->assertSame('Pass', $r[$a->id]['result']);

        $this->get(route('exams.results', [$exam, $section]))->assertOk()->assertSee('Asha Rani')->assertSee('A2')->assertSee('Fail');
        StudentAttendance::create(['student_id' => $a->id, 'section_id' => $section->id, 'date' => now()->startOfDay(), 'status' => 'present']);
        $this->get(route('exams.report-cards', [$exam, $section, 'student' => $a->id]))->assertOk()->assertSee('Report Card')->assertSee('86%')->assertSee('1 of 3')->assertDontSee('Bunty');
        $this->get(route('exams.report-cards', [$exam, $section]))->assertOk()->assertSee('Bunty Lal')->assertSee('Needs improvement in');
        $this->get(route('exams.admit-cards', [$exam, $section]))->assertOk()->assertSee('Admit Card')->assertSee('9:00 AM')->assertSee('Chhavi Jain');
    }

    public function test_same_subjects_for_all_classes_grade_scale_and_publish(): void
    {
        [$exam, $section, $class, , , , $eng] = $this->setUpExam();
        $this->post(route('exams.setup.save', [$exam, $class]), ['rows' => [$eng->id => ['on' => 1, 'max' => 80, 'pass' => 27]], 'all_classes' => 1])->assertRedirect();
        $this->assertSame(SchoolClass::count(), ExamSubject::where('exam_id', $exam->id)->where('subject_id', $eng->id)->count());
        $this->assertEquals(80, (float) ExamSubject::where('exam_id', $exam->id)->where('subject_id', $eng->id)->where('school_class_id', '!=', $class->id)->first()->max_marks);

        $this->post(route('exams.scale'), ['min' => [0 => 90, 1 => 50, 2 => 0], 'grade' => [0 => 'A', 1 => 'B', 2 => 'C']])->assertSessionHas('success');
        $this->assertSame('A', Results::grade(95));
        $this->assertSame('C', Results::grade(10));
        $this->post(route('exams.scale'), ['min' => [0 => 90], 'grade' => [0 => 'A']])->assertSessionHasErrors('min');

        $this->post(route('exams.publish', $exam))->assertSessionHas('success');
        $this->assertTrue($exam->fresh()->published);
        $this->get(route('exams.index'))->assertOk()->assertSee('Results published');
    }

    public function test_teacher_enters_marks_but_cannot_set_up_and_basic_is_locked(): void
    {
        [$exam, $section, $class] = $this->setUpExam();
        $this->actingAs($this->user('teacher'))->get(route('exams.marks', [$exam, $section]))->assertOk();
        $this->get(route('exams.setup', [$exam, $class]))->assertForbidden();
        $this->post(route('exams.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($this->user('accountant'))->get(route('exams.index'))->assertForbidden();

        $this->school->forceFill(['plan_id' => Plan::where('code', 'basic')->value('id'), 'trial_ends_at' => null, 'paid_until' => now()->addMonth()])->save();
        Tenant::set($this->school->fresh());
        \App\Models\User::where('school_id', $this->school->id)->update(['is_active' => false]); // stay within the 2 Basic logins
        $this->actingAs($this->user('admin'))->get(route('exams.index'))->assertForbidden()->assertSee('Exams & Report Cards')->assertSee('Upgrade to Standard');
        $this->assertTrue(Plan::where('code', 'standard')->first()->has('exams'));
        $this->assertFalse(Plan::where('code', 'basic')->first()->has('exams'));
    }

    public function test_marks_changes_are_in_the_activity_log(): void
    {
        [$exam, $section, $class, $a, , , $eng] = $this->setUpExam();
        $es = ExamSubject::where('exam_id', $exam->id)->where('subject_id', $eng->id)->where('school_class_id', $class->id)->first();
        $this->post(route('exams.marks.save', [$exam, $section]), ['m' => [$a->id => [$es->id => '40']]]);
        $this->post(route('exams.marks.save', [$exam, $section]), ['m' => [$a->id => [$es->id => '75']]]);
        $this->get(route('activity.index', ['subject' => 'ExamMark']))->assertOk()->assertSee('Asha Rani')->assertSee('75');
    }
}
