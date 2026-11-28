<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v1.7.0 — three packages (Basic / Standard / Premium), one-time payments, 1 month free for new schools. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 60);
            $t->string('tagline', 150)->nullable();
            $t->decimal('price_monthly', 10, 2);
            $t->decimal('price_yearly', 10, 2);
            $t->unsignedInteger('max_students')->nullable(); // null = unlimited
            $t->unsignedInteger('max_users')->nullable();
            $t->json('features');
            $t->unsignedTinyInteger('sort_order')->default(1);
            $t->boolean('is_popular')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::table('schools', function (Blueprint $t) {
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('trial_ends_at')->nullable();
        });

        Schema::create('plan_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained();
            $t->unsignedTinyInteger('months');
            $t->unsignedInteger('list_amount');   // paise, before coupon
            $t->unsignedInteger('amount');        // paise, charged
            $t->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('extra_days')->default(0);
            $t->string('razorpay_order_id', 60)->nullable()->unique();
            $t->string('razorpay_payment_id', 60)->nullable();
            $t->string('status', 10)->default('created'); // created, paid
            $t->timestamp('period_from')->nullable();
            $t->timestamp('period_to')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('note', 200)->nullable();          // e.g. "Given by owner"
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::table('coupon_redemptions', function (Blueprint $t) {
            $t->foreignId('plan_payment_id')->nullable()->constrained()->nullOnDelete();
        });

        $now = now();
        $plans = [
            ['basic', 'Basic', 'For small and play schools', 399, 3999, 300, 2, [], 1, false],
            ['standard', 'Standard', 'Everything most schools need', 799, 7999, 1000, 5, ['reception', 'staff', 'all_roles', 'all_reports', 'sms', 'branding'], 2, true],
            ['premium', 'Premium', 'For big schools with their own buses', 1299, 12999, null, null, ['reception', 'staff', 'transport', 'all_roles', 'all_reports', 'sms', 'branding', 'priority_support'], 3, false],
        ];
        foreach ($plans as [$code, $name, $tag, $m, $y, $stu, $users, $features, $sort, $popular]) {
            DB::table('plans')->insert(['code' => $code, 'name' => $name, 'tagline' => $tag, 'price_monthly' => $m, 'price_yearly' => $y, 'max_students' => $stu,
                'max_users' => $users, 'features' => json_encode($features), 'sort_order' => $sort, 'is_popular' => $popular, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        $premium = DB::table('plans')->where('code', 'premium')->value('id');

        // schools that already paid keep everything (Premium); schools that signed up but never paid get the new free month
        DB::table('schools')->whereNotNull('paid_until')->update(['plan_id' => $premium]);
        $trialEnd = $now->copy()->addDays(30);
        DB::table('schools')->whereNull('paid_until')->update(['trial_ends_at' => $trialEnd, 'paid_until' => $trialEnd]);

        DB::table('platform_settings')->updateOrInsert(['key' => 'trial_days'], ['value' => '30', 'updated_at' => $now]);
    }

    public function down(): void
    {
        Schema::table('coupon_redemptions', fn (Blueprint $t) => $t->dropConstrainedForeignId('plan_payment_id'));
        Schema::dropIfExists('plan_payments');
        Schema::table('schools', function (Blueprint $t) {
            $t->dropConstrainedForeignId('plan_id');
            $t->dropColumn('trial_ends_at');
        });
        Schema::dropIfExists('plans');
    }
};
