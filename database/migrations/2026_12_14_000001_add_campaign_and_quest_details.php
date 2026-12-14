<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->json('settings')->nullable();
            $table->string('map_path')->nullable();
        });

        Schema::table('quests', function (Blueprint $table) {
            $table->json('details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quests', fn (Blueprint $table) => $table->dropColumn('details'));
        Schema::table('campaigns', fn (Blueprint $table) => $table->dropColumn(['settings', 'map_path']));
    }
};
