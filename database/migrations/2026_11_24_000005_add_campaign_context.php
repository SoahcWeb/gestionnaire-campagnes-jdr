<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaigns') && ! Schema::hasColumn('campaigns', 'context')) {
            Schema::table('campaigns', function (Blueprint $table) {
                $table->text('context')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (
            ! Schema::hasTable('quests')
            && ! Schema::hasTable('characters')
            && ! Schema::hasTable('game_sessions')
            && Schema::hasColumn('campaigns', 'context')
        ) {
            Schema::table('campaigns', function (Blueprint $table) {
                $table->dropColumn('context');
            });
        }
    }
};
