<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v1.7.1 — GST on package payments and tax invoices. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_payments', function (Blueprint $t) {
            $t->unsignedInteger('base_amount')->default(0);   // paise, after coupon, before GST
            $t->decimal('gst_rate', 5, 2)->default(0);
            $t->unsignedInteger('gst_amount')->default(0);    // paise
            $t->string('invoice_no', 40)->nullable()->unique();
            $t->string('buyer_gstin', 20)->nullable();
            $t->string('buyer_state', 60)->nullable();
        });
        Schema::table('schools', function (Blueprint $t) {
            $t->string('gstin', 20)->nullable();
        });
        // payments before GST: the whole amount was the price
        DB::table('plan_payments')->update(['base_amount' => DB::raw('amount')]);

        $now = now();
        foreach (['gst_rate' => '18', 'company_gstin' => '', 'company_address' => 'Lucknow', 'company_state' => 'Uttar Pradesh', 'sac_code' => '997331', 'invoice_prefix' => 'TDS'] as $k => $v) {
            if (! DB::table('platform_settings')->where('key', $k)->exists()) {
                DB::table('platform_settings')->insert(['key' => $k, 'value' => $v, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('schools', fn (Blueprint $t) => $t->dropColumn('gstin'));
        Schema::table('plan_payments', fn (Blueprint $t) => $t->dropColumn(['base_amount', 'gst_rate', 'gst_amount', 'invoice_no', 'buyer_gstin', 'buyer_state']));
    }
};
