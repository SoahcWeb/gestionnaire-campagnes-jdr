<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('ai_plan', 16)->default('bronze'));

        Schema::create('ai_credit_months', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('month');
            $table->unsignedInteger('used')->default(0);
            $table->primary(['user_id', 'month']);
        });

        Schema::create('ai_calls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 40);
            $table->string('provider', 32);
            $table->string('upstream_provider', 120)->nullable();
            $table->string('model', 160);
            $table->timestamp('started_at')->index();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->decimal('cost', 24, 12)->nullable();
            $table->char('currency', 3);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('status', 16);
            $table->string('error_category', 40)->nullable();
            $table->unsignedSmallInteger('credits');
            $table->date('credit_month');
            $table->index(['model', 'started_at']);
            $table->index(['user_id', 'started_at']);
        });

        Schema::create('ai_plan_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('administrator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_plan', 16);
            $table->string('to_plan', 16);
            $table->timestamp('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_plan_changes');
        Schema::dropIfExists('ai_calls');
        Schema::dropIfExists('ai_credit_months');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('ai_plan'));
    }
};
