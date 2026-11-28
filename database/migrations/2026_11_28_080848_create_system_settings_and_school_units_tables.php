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
        // 1. Tabel Pengaturan Sistem Global & Yayasan
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            // Identitas Aplikasi
            $table->string('app_name')->default('SANS Parent');
            $table->string('app_short_name')->default('SANS');
            $table->string('app_tagline')->default('Portal Resmi Wali Murid Sekolah Anak Saleh');
            $table->string('app_logo')->nullable();
            $table->string('app_logo_text')->default('AS');
            $table->string('app_favicon')->nullable();
            $table->string('copyright_text')->default('© 2026 Yayasan Pendidikan Anak Saleh Malang. All rights reserved.');

            // Data Yayasan
            $table->string('foundation_name')->default('Yayasan Pendidikan Anak Saleh Malang');
            $table->string('foundation_legal')->default('KEMENKUMHAM RI AHU-0011983.AH.01.04.Tahun 2016');
            $table->text('foundation_address')->nullable();
            $table->string('foundation_phone')->nullable();
            $table->string('foundation_email')->nullable();
            $table->string('foundation_website')->nullable();
            $table->string('foundation_logo')->nullable();

            // Layanan Bantuan / Helpdesk
            $table->string('helpdesk_whatsapp')->nullable();
            $table->string('helpdesk_hours')->default('Senin - Jumat: 07.00 - 15.30 WIB');

            $table->timestamps();
        });

        // 2. Tabel Master Unit Sekolah Dinamis
        Schema::create('school_units', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique(); // paud, sd, smp, sma, etc.
            $table->string('name'); // Sekolah Dasar Anak Saleh
            $table->string('short_name'); // SD Anak Saleh
            $table->string('level')->nullable(); // PAUD, SD, SMP, SMA
            $table->string('npsn')->nullable();
            $table->string('nss')->nullable();
            $table->string('headmaster')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('logo_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_units');
        Schema::dropIfExists('system_settings');
    }
};
