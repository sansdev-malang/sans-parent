<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->string('app_short_name', 20)->nullable()->change();
            $table->string('app_tagline', 200)->nullable()->change();
            $table->string('login_hero_title', 200)->nullable()->change();
            $table->string('app_logo_text', 10)->nullable()->change();
            $table->string('foundation_legal', 150)->nullable()->change();
            $table->string('helpdesk_hours', 100)->nullable()->change();
            $table->string('login_bg_gradient', 50)->nullable()->default('emerald')->change();
        });
    }

    public function down(): void
    {
        // Keep columns nullable to avoid data loss on existing null values
    }
};
