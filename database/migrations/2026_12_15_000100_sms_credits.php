<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v1.8.0 — SMS through Fast2SMS (DLT templates), sold separately as SMS packs.
 *  - SMS is no longer part of any package: schools buy SMS credits (1 credit = 1 SMS)
 *  - a pack purchase is a plan_payments row with sms_qty (and no plan)
 *  - each message log remembers its template values and whether a credit was used (refunded if sending fails)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $t) {
            $t->unsignedInteger('sms_credits')->default(0);
        });

        Schema::table('plan_payments', function (Blueprint $t) {
            $t->dropForeign(['plan_id']);
        });
        Schema::table('plan_payments', function (Blueprint $t) {
            $t->unsignedBigInteger('plan_id')->nullable()->change();
            $t->unsignedInteger('sms_qty')->nullable();
            $t->foreign('plan_id')->references('id')->on('plans');
        });

        Schema::table('notification_logs', function (Blueprint $t) {
            $t->json('sms_vars')->nullable();
            $t->unsignedTinyInteger('credits')->default(0);
        });

        // SMS is sold separately now
        foreach (DB::table('plans')->get(['id', 'features']) as $plan) {
            $features = array_values(array_diff(json_decode((string) $plan->features, true) ?: [], ['sms']));
            DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode($features)]);
        }

        $now = now();
        $defaults = [
            'sms_provider' => 'off',
            'fast2sms_api_key' => '',
            'sms_sender_id' => '',
            'sms_cost_paise' => '25',
            'sms_templates' => '',
            'sms_packs' => json_encode([['qty' => 500, 'price' => 150], ['qty' => 1000, 'price' => 300], ['qty' => 5000, 'price' => 1250]]),
        ];
        foreach ($defaults as $k => $v) {
            if (! DB::table('platform_settings')->where('key', $k)->exists()) {
                DB::table('platform_settings')->insert(['key' => $k, 'value' => $v, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('notification_logs', fn (Blueprint $t) => $t->dropColumn(['sms_vars', 'credits']));
        Schema::table('plan_payments', function (Blueprint $t) {
            $t->dropColumn('sms_qty');
        });
        Schema::table('schools', fn (Blueprint $t) => $t->dropColumn('sms_credits'));
    }
};
