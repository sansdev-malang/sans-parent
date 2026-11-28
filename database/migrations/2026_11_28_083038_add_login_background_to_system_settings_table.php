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
            $table->string('login_bg_type')->default('gradient')->after('helpdesk_hours'); // gradient, image, video
            $table->string('login_bg_image')->nullable()->after('login_bg_type');
            $table->string('login_bg_video')->nullable()->after('login_bg_image');
            $table->integer('login_bg_overlay_opacity')->default(60)->after('login_bg_video'); // 0 - 100
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn(['login_bg_type', 'login_bg_image', 'login_bg_video', 'login_bg_overlay_opacity']);
        });
    }
};
