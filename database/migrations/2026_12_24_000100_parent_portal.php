<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v1.12.0 — parent portal and online fee payment into the school's own Razorpay account. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_fee_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('razorpay_order_id', 60)->unique();
            $t->string('razorpay_payment_id', 60)->nullable();
            $t->unsignedInteger('amount');        // paise
            $t->json('lines');                    // {student_fee_id: rupees}
            $t->string('status', 12)->default('created'); // created, paid
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });

        // the parent portal comes with Premium
        foreach (DB::table('plans')->where('code', 'premium')->get(['id', 'features']) as $plan) {
            $f = json_decode((string) $plan->features, true) ?: [];
            if (! in_array('parent_portal', $f, true)) {
                $f[] = 'parent_portal';
                DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values($f))]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('online_fee_payments');
    }
};
