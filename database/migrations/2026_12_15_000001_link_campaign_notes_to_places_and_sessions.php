<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_notes', function (Blueprint $table): void {
            $table->foreignId('campaign_place_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_session_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_notes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('campaign_place_id');
            $table->dropConstrainedForeignId('game_session_id');
        });
    }
};
