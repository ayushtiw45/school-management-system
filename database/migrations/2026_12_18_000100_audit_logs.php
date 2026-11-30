<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v1.9.0 — who changed or deleted what (fees, receipts, students, expenses, logins, payroll). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 10);           // created, updated, deleted
            $t->string('subject_type', 40);     // Payment, Student, Expense …
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('label', 190);           // e.g. "Receipt RCPT-2026-000012"
            $t->json('changes')->nullable();    // {"amount": ["2000", "1500"]} or the deleted row
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['school_id', 'created_at']);
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
