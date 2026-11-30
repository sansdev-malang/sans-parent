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
        Schema::create('digital_pickups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('unit')->default('paud'); // paud, sd, smp
            $table->string('nis');
            $table->string('student_name');
            $table->string('classroom')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('parent_name');
            $table->string('parent_phone')->nullable();
            
            // Metode Penjemputan: self (Dijemput Sendiri), ojol (Ojek Online), shuttle (Antar Jemput), other (Lainnya)
            $table->string('pickup_method')->default('self');
            $table->string('picker_name')->nullable();
            $table->string('vehicle_plate')->nullable();
            $table->text('notes')->nullable();
            
            // Batas Waktu & Tanggal
            $table->date('pickup_date');
            $table->string('pickup_time_limit')->nullable(); // contoh: '13:30'
            
            // Status: pending (Menunggu), called (Dipanggil), completed (Selesai), cancelled (Batal)
            $table->string('status')->default('pending');
            $table->timestamp('called_at')->nullable();
            $table->string('called_by')->nullable();
            $table->integer('call_count')->default(0);
            
            $table->timestamp('completed_at')->nullable();
            $table->string('confirmed_by')->nullable();
            
            $table->timestamps();

            $table->index(['pickup_date', 'unit', 'status']);
            $table->index(['student_id', 'pickup_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('digital_pickups');
    }
};
