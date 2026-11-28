<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->string('login_hero_title')->default('Mendampingi tumbuh kembang & prestasi ananda.')->after('app_tagline');
            $table->text('login_hero_subtitle')->nullable()->after('login_hero_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn(['login_hero_title', 'login_hero_subtitle']);
        });
    }
};
