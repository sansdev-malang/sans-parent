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
        Schema::create('unit_database_connections', function (Blueprint $table) {
            $table->id();
            $table->string('unit_key', 50)->unique(); // sd, smp, paud, rapor, cbt, canteen
            $table->string('name', 100); // SIM SD Anak Saleh, dll.
            $table->string('category', 50)->default('unit'); // unit, academic, service
            $table->string('driver', 30)->default('mysql');
            $table->string('host', 100)->default('127.0.0.1');
            $table->unsignedInteger('port')->default(3306);
            $table->string('database', 100);
            $table->string('username', 100)->default('root');
            $table->text('password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('status', 30)->default('unknown'); // connected, disconnected, error
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedInteger('table_count')->default(0);
            $table->unsignedInteger('records_count')->default(0);
            $table->timestamp('last_connected_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unit_database_connections');
    }
};
