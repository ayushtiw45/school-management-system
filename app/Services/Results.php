<?php

namespace App\Services;

use App\Models\Exam\Exam;
use App\Models\Exam\ExamMark;
use App\Models\Exam\ExamSubject;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Support\Collection;

/** Totals, percentage, grade, rank and pass / fail of a section in an exam. */
class Results
{
    /** Default grade scale (minimum % => grade). The school can change it. */
    public const DEFAULT_SCALE = [91 => 'A1', 81 => 'A2', 71 => 'B1', 61 => 'B2', 51 => 'C1', 41 => 'C2', 33 => 'D', 0 => 'E'];

    /** @return array<int, string> minimum % => grade, highest first */
    public static function scale(): array
    {
        $saved = json_decode((string) Setting::get('grade_scale'), true);
        $scale = is_array($saved) && $saved ? $saved : self::DEFAULT_SCALE;
        $out = [];
        foreach ($scale as $min => $grade) {
            $out[(int) $min] = (string) $grade;
        }
        krsort($out);

        return $out;
    }

    public static function grade(?float $percent): string
    {
        if ($percent === null) {
            return '—';
        }
        foreach (self::scale() as $min => $grade) {
            if ($percent >= $min) {
                return $grade;
            }
        }

        return '—';
    }

    /** Subjects of a class in an exam. @return Collection<int, ExamSubject> */
    public static function subjects(Exam $exam, int $classId): Collection
    {
        return ExamSubject::with('subject')->where('exam_id', $exam->id)->where('school_class_id', $classId)->orderBy('sort')->orderBy('id')->get();
    }

    public static function students(Section $section): Collection
    {
        return Student::where('status', 'active')->where('section_id', $section->id)
            ->orderByRaw('CASE WHEN roll_no IS NULL THEN 1 ELSE 0 END')->orderByRaw('CAST(roll_no AS UNSIGNED)')->orderBy('first_name')->get();
    }

    /**
     * One row per student: marks per subject, total, max, percent, grade, result, rank, attendance.
     *
     * @return array{subjects: Collection, rows: Collection}
     */
    public static function section(Exam $exam, Section $section): array
    {
        $subjects = self::subjects($exam, $section->school_class_id);
        $students = self::students($section);
        $marks = ExamMark::whereIn('exam_subject_id', $subjects->pluck('id'))->whereIn('student_id', $students->pluck('id'))->get()
            ->groupBy('student_id')->map(fn ($g) => $g->keyBy('exam_subject_id'));

        $rows = $students->map(function (Student $s) use ($subjects, $marks) {
            $total = 0.0;
            $max = 0.0;
            $failed = [];
            $entered = 0;
            $cells = [];
            foreach ($subjects as $sub) {
                $m = $marks[$s->id][$sub->id] ?? null;
                $max += (float) $sub->max_marks;
                if ($m && ($m->absent || $m->marks !== null)) {
                    $entered++;
                }
                $got = $m && ! $m->absent && $m->marks !== null ? (float) $m->marks : null;
                $total += $got ?? 0;
                if ($m && ($m->absent || ($got !== null && $got < (float) $sub->pass_marks))) {
                    $failed[] = $sub->subject?->name;
                }
                $cells[$sub->id] = ['marks' => $got, 'absent' => (bool) $m?->absent,
                    'grade' => $got !== null && (float) $sub->max_marks > 0 ? self::grade($got / (float) $sub->max_marks * 100) : ($m?->absent ? 'AB' : '—')];
            }
            $percent = $max > 0 && $entered ? round($total / $max * 100, 2) : null;

            return [
                'student' => $s, 'cells' => $cells, 'total' => $total, 'max' => $max, 'percent' => $percent,
                'grade' => self::grade($percent), 'complete' => $entered === $subjects->count() && $subjects->count() > 0,
                'result' => ! $entered ? '—' : ($failed ? 'Fail' : 'Pass'), 'failed' => array_filter($failed), 'rank' => null,
            ];
        });

        // rank: by total among those with all marks entered; equal totals share a rank
        $ranked = $rows->filter(fn ($r) => $r['complete'])->sortByDesc('total')->values();
        $rankOf = [];
        $prev = null;
        $rank = 0;
        foreach ($ranked as $i => $r) {
            if ($prev === null || $r['total'] < $prev) {
                $rank = $i + 1;
                $prev = $r['total'];
            }
            $rankOf[$r['student']->id] = $rank;
        }

        return ['subjects' => $subjects, 'rows' => $rows->map(fn ($r) => ['rank' => $rankOf[$r['student']->id] ?? null] + $r)];
    }

    /** Attendance of a student in the exam's session (or this year): [present days, marked days]. */
    public static function attendance(Student $student, Exam $exam): array
    {
        $q = StudentAttendance::where('student_id', $student->id);
        if ($exam->session?->start_date) {
            $q->whereBetween('date', [$exam->session->start_date->toDateString(), ($exam->end_date ?? now())->toDateString().' 23:59:59']);
        }
        $all = $q->pluck('status');

        return [$all->filter(fn ($s) => StudentAttendance::attended($s))->count(), $all->count()];
    }
}
