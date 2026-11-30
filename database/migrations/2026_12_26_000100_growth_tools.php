<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** v1.13.0 — demo leads from the website, school referrals, renewal reminders, two-step login for the owner. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('school_name', 150)->nullable();
            $t->string('phone', 20);
            $t->string('email', 150)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('students', 20)->nullable();
            $t->text('message')->nullable();
            $t->string('source', 30)->default('website');
            $t->string('status', 15)->default('new'); // new, contacted, demo, won, lost
            $t->date('follow_up')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });

        Schema::table('schools', function (Blueprint $t) {
            $t->string('referral_code', 12)->nullable()->unique();
            $t->foreignId('referred_by_school_id')->nullable()->constrained('schools')->nullOnDelete();
            $t->timestamp('referral_rewarded_at')->nullable();
            $t->string('renewal_reminded', 20)->nullable(); // "2026-12-31:7" = reminded 7 days before that end date
        });
        foreach (DB::table('schools')->whereNull('referral_code')->pluck('id') as $id) {
            do {
                $code = strtoupper(Str::random(6));
            } while (DB::table('schools')->where('referral_code', $code)->exists());
            DB::table('schools')->where('id', $id)->update(['referral_code' => $code]);
        }

        Schema::table('users', function (Blueprint $t) {
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['two_factor_secret', 'two_factor_recovery', 'two_factor_confirmed_at']));
        Schema::table('schools', function (Blueprint $t) {
            $t->dropConstrainedForeignId('referred_by_school_id');
            $t->dropColumn(['referral_code', 'referral_rewarded_at', 'renewal_reminded']);
        });
        Schema::dropIfExists('leads');
    }
};
