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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->date('booking_date');
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->unsignedInteger('total_price');
            $table->unsignedInteger('dp_amount');
            $table->enum('status', [
                'menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi',
                'selesai', 'dibatalkan', 'kedaluwarsa',
            ])->default('menunggu_pembayaran');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['court_id', 'booking_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
