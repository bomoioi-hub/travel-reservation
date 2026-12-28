<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * booking_item_id terisi bila pengajuan berasal dari operator dan hanya mengenai satu bagian booking.
     */
    public function up(): void
    {
        Schema::table('cancellation_requests', function (Blueprint $table) {
            $table->foreignId('booking_item_id')->nullable()->after('booking_id')->constrained('booking_items')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->after('booking_item_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('booking_items', function (Blueprint $table) {
            $table->foreignId('cancellation_request_id')->nullable()->after('subtotal')->constrained('cancellation_requests')->restrictOnDelete();
        });

        // Pengajuan lama semuanya berasal dari customer dan mencakup seluruh booking.
        DB::table('cancellation_requests')->orderBy('id')->each(function (object $request): void {
            DB::table('cancellation_requests')->where('id', $request->id)->update([
                'requested_by' => DB::table('bookings')->where('id', $request->booking_id)->value('customer_id'),
            ]);

            if ($request->status === 'APPROVED') {
                DB::table('booking_items')->where('booking_id', $request->booking_id)->update(['cancellation_request_id' => $request->id]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancellation_request_id');
        });

        Schema::table('cancellation_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requested_by');
            $table->dropConstrainedForeignId('booking_item_id');
        });
    }
};
