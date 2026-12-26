<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('method', ['transfer', 'ewallet', 'cash', 'midtrans'])->default('transfer')->change();
            $table->enum('status', ['pending', 'verified', 'rejected', 'expired'])->default('pending')->change();

            $table->string('order_id', 50)->nullable()->unique()->after('booking_id');
            $table->string('snap_redirect_url')->nullable()->after('proof_path');
            $table->string('payment_type', 50)->nullable()->after('snap_redirect_url');
            $table->timestamp('paid_at')->nullable()->after('verified_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Nilai enum yang dihapus dipetakan ke nilai lama terdekat agar tidak ada baris pembayaran yang hilang.
     */
    public function down(): void
    {
        DB::table('payments')->where('method', 'midtrans')->update(['method' => 'transfer']);
        DB::table('payments')->where('status', 'expired')->update(['status' => 'rejected']);

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['order_id']);
            $table->dropColumn(['order_id', 'snap_redirect_url', 'payment_type', 'paid_at']);

            $table->enum('method', ['transfer', 'ewallet', 'cash'])->default('transfer')->change();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending')->change();
        });
    }
};
