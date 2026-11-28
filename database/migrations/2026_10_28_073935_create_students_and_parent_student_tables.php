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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('unit'); // paud, sd, smp
            $table->string('unit_label')->nullable(); // e.g. "SD Anak Saleh"
            $table->string('nis')->unique();
            $table->string('nisn')->nullable()->index();
            $table->string('name');
            $table->string('nickname')->nullable();
            $table->enum('gender', ['L', 'P'])->default('L');
            $table->string('classroom'); // e.g. "Kelas 4A Umar", "TK B2", "7 Bilal"
            $table->string('academic_year')->default('2024/2025');
            $table->date('birth_date')->nullable();
            $table->string('birth_place')->nullable();
            $table->string('photo_url')->nullable();
            $table->string('status')->default('active'); // active, graduated, moved
            $table->timestamps();
        });

        Schema::create('parent_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->enum('relationship', ['ayah', 'ibu', 'wali'])->default('wali');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'student_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->foreignId('active_student_id')->nullable()->after('phone')->constrained('students')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['active_student_id']);
            $table->dropColumn(['phone', 'active_student_id']);
        });

        Schema::dropIfExists('parent_student');
        Schema::dropIfExists('students');
    }
};
