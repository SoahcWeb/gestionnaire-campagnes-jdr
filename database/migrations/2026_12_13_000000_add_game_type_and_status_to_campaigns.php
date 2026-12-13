<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table): void {
            if (! Schema::hasColumn('campaigns', 'game_type')) {
                $table->string('game_type', 80)->nullable();
            }

            if (! Schema::hasColumn('campaigns', 'status')) {
                $table->string('status', 32)->default('active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table): void {
            if (Schema::hasColumn('campaigns', 'game_type')) {
                $table->dropColumn('game_type');
            }

            if (Schema::hasColumn('campaigns', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
