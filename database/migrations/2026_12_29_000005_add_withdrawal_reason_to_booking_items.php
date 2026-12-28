<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Terisi bila operator membatalkan seluruh produk ketika booking masih menunggu validasi pembayaran.
     */
    public function up(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->text('withdrawal_reason')->nullable()->after('cancellation_request_id');
        });
    }

    public function down(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->dropColumn('withdrawal_reason');
        });
    }
};
