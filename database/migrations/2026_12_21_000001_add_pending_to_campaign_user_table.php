<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_user', function (Blueprint $table) {
            $table->boolean('pending')->default(false);
        });
    }

    public function down(): void
    {
        // Remove unanswered invitations before restoring the membership-only schema.
        DB::table('campaign_user')->where('pending', true)->delete();

        Schema::table('campaign_user', function (Blueprint $table) {
            $table->dropColumn('pending');
        });
    }
};
