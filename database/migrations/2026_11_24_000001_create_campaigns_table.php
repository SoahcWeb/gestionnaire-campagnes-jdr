<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaigns')) {
            return;
        }

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('context');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('campaign_user')) {
            Schema::dropIfExists('campaigns');
        }
    }
};
