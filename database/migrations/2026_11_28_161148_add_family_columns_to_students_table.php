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
        Schema::table('students', function (Blueprint $table) {
            $table->string('no_kk')->nullable()->index()->after('nisn');
            $table->string('parent_name')->nullable()->after('status');
            $table->string('parent_phone')->nullable()->index()->after('parent_name');
            $table->string('parent_email')->nullable()->after('parent_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['no_kk']);
            $table->dropIndex(['parent_phone']);
            $table->dropColumn(['no_kk', 'parent_name', 'parent_phone', 'parent_email']);
        });
    }
};
