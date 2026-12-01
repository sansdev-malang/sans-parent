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
            if (! Schema::hasColumn('students', 'nik')) {
                $table->string('nik', 32)->nullable()->index()->after('nisn');
            }
            if (! Schema::hasColumn('students', 'person_key')) {
                $table->string('person_key', 100)->nullable()->index()->after('nik');
            }
            if (! Schema::hasColumn('students', 'sub_unit')) {
                $table->string('sub_unit', 30)->nullable()->after('unit_label');
            }
            if (! Schema::hasColumn('students', 'unit_student_id')) {
                $table->unsignedBigInteger('unit_student_id')->nullable()->after('sub_unit');
            }
            if (! Schema::hasColumn('students', 'graduation_year')) {
                $table->string('graduation_year', 30)->nullable()->after('status');
            }
            if (! Schema::hasColumn('students', 'diploma_number')) {
                $table->string('diploma_number', 100)->nullable()->after('graduation_year');
            }
            if (! Schema::hasColumn('students', 'continued_school')) {
                $table->string('continued_school', 200)->nullable()->after('diploma_number');
            }
            if (! Schema::hasColumn('students', 'graduated_at')) {
                $table->date('graduated_at')->nullable()->after('continued_school');
            }

            // Ubah unique constraint dari nis tunggal menjadi (unit, nis) agar data jenjang lama tidak tertimpa
            $table->dropUnique(['nis']);
            $table->index('nis');
            $table->unique(['unit', 'nis'], 'students_unit_nis_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_unit_nis_unique');
            $table->dropIndex(['nis']);
            $table->unique('nis');

            foreach (['nik', 'person_key', 'sub_unit', 'unit_student_id', 'graduation_year', 'diploma_number', 'continued_school', 'graduated_at'] as $col) {
                if (Schema::hasColumn('students', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
