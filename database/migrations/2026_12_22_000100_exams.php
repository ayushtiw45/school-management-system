<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v1.11.0 — exams, subjects per class with max / pass marks and date, marks of every student. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 60);
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->boolean('published')->default(false); // results visible (parent portal)
            $t->timestamps();
        });
        Schema::create('exam_subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->decimal('max_marks', 6, 2)->default(100);
            $t->decimal('pass_marks', 6, 2)->default(33);
            $t->date('exam_date')->nullable();
            $t->string('exam_time', 20)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->unique(['exam_id', 'school_class_id', 'subject_id']);
        });
        Schema::create('exam_marks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('exam_subject_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->decimal('marks', 6, 2)->nullable();
            $t->boolean('absent')->default(false);
            $t->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['exam_subject_id', 'student_id']);
        });

        // exams come with Standard and Premium
        foreach (DB::table('plans')->whereIn('code', ['standard', 'premium'])->get(['id', 'features']) as $plan) {
            $f = json_decode((string) $plan->features, true) ?: [];
            if (! in_array('exams', $f, true)) {
                $f[] = 'exams';
                DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values($f))]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_marks');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
    }
};
