<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('unit_database_connections', 'app_url')) {
            Schema::table('unit_database_connections', function (Blueprint $table) {
                $table->string('app_url', 255)->nullable()->after('name');
            });

            $defaultRaporUrl = rtrim((string) env('SANS_RAPOR_URL', 'https://erapor.sans.sch.id'), '/');
            DB::table('unit_database_connections')
                ->whereIn('unit_key', ['rapor', 'erapor'])
                ->whereNull('app_url')
                ->update(['app_url' => $defaultRaporUrl]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('unit_database_connections', 'app_url')) {
            Schema::table('unit_database_connections', function (Blueprint $table) {
                $table->dropColumn('app_url');
            });
        }
    }
};
