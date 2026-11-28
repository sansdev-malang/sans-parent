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
        // 1. Tambah role dan unit di tabel users
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('parent')->after('email'); // super_admin, admin, parent
            $table->string('unit')->nullable()->after('role'); // paud, sd, smp (null jika super_admin atau parent multi-unit)
        });

        // 2. Tabel Pengaturan Portal Per Unit
        Schema::create('portal_settings', function (Blueprint $table) {
            $table->id();
            $table->string('unit')->unique(); // 'global', 'paud', 'sd', 'smp'
            $table->json('features')->nullable(); // toggle fitur modul portal
            $table->string('contact_whatsapp')->nullable();
            $table->string('contact_email')->nullable();
            $table->text('announcement_banner')->nullable();
            $table->boolean('is_maintenance')->default(false);
            $table->timestamps();
        });

        // 3. Tabel Broadcast Pengumuman Portal
        Schema::create('portal_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('unit')->default('all'); // all, paud, sd, smp
            $table->string('title');
            $table->text('content');
            $table->string('category')->default('Umum'); // Umum, Akademik, Kegiatan, Keuangan, Penting
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portal_announcements');
        Schema::dropIfExists('portal_settings');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'unit']);
        });
    }
};
