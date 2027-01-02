<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['campaigns', 'campaign_places', 'quests', 'characters'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->boolean('ai_generated')->default(false);
                $table->boolean($name === 'characters' ? 'ai_sheet_generated' : 'ai_image_generated')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (['campaigns', 'campaign_places', 'quests', 'characters'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn([
                'ai_generated', $name === 'characters' ? 'ai_sheet_generated' : 'ai_image_generated',
            ]));
        }
    }
};
