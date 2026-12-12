<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v1.14.0 — in-app helper (TDS Sahayak): questions asked, answers given, AI usage. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('question');
            $t->text('answer')->nullable();
            $t->string('source', 10); // ai, guide (no AI / limit / error)
            $t->string('page', 80)->nullable();
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->boolean('helpful')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['school_id', 'created_at']);
        });

        $now = now();
        foreach (['help_ai_enabled' => '0', 'anthropic_api_key' => '', 'help_model' => 'claude-opus-5-5', 'help_daily_limit' => '50'] as $k => $v) {
            if (! DB::table('platform_settings')->where('key', $k)->exists()) {
                DB::table('platform_settings')->insert(['key' => $k, 'value' => $v, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('help_questions');
    }
};
