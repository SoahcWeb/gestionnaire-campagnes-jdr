<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_calls', function (Blueprint $table): void {
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('reconciled_at')->nullable();
            $table->string('reconciliation', 20)->nullable();
            $table->index(['status', 'started_at']);
        });

        // An older pending reservation may already have reached the provider.
        DB::table('ai_calls')->where('status', 'pending')->update(['dispatched_at' => DB::raw('started_at')]);
    }

    public function down(): void
    {
        Schema::table('ai_calls', function (Blueprint $table): void {
            $table->dropIndex(['status', 'started_at']);
            $table->dropColumn(['dispatched_at', 'reconciled_at', 'reconciliation']);
        });
    }
};
