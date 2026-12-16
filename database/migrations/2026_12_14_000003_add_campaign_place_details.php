<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_places', function (Blueprint $table) {
            $table->string('type')->default('other');
            $table->string('status')->default('discovered');
            $table->text('summary')->nullable();
            $table->json('details')->nullable();
            $table->json('private_details')->nullable();
            $table->string('image_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_places', fn (Blueprint $table) => $table->dropColumn([
            'type', 'status', 'summary', 'details', 'private_details', 'image_path',
        ]));
    }
};
