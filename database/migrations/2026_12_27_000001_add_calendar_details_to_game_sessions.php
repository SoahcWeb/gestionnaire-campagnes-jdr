<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->string('title')->nullable();
            $table->unsignedInteger('number')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('timezone')->nullable();
            $table->string('status')->nullable();
            $table->string('type')->nullable();
            $table->string('location', 500)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('participant_count')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->dropColumn(['title', 'number', 'ends_at', 'timezone', 'status', 'type', 'location', 'description', 'participant_count']);
        });
    }
};
