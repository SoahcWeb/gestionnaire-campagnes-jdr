<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('campaigns')) {
            Schema::create('campaigns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
                $table->string('name', 120);
                $table->text('context')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('campaigns', function (Blueprint $table) {
                if (! Schema::hasColumn('campaigns', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
                }

                if (! Schema::hasColumn('campaigns', 'context')) {
                    $table->text('context')->nullable();
                }

                if (! Schema::hasColumn('campaigns', 'description')) {
                    $table->text('description')->nullable();
                }
            });
        }

        if (! Schema::hasTable('campaign_user')) {
            Schema::create('campaign_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('role', 32);
                $table->timestamps();
                $table->unique(['campaign_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_user');

        if (! Schema::hasTable('quests') && ! Schema::hasTable('characters') && ! Schema::hasTable('game_sessions')) {
            Schema::dropIfExists('campaigns');
        }
    }
};
