<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('status')->default('pending_vendor_approval')->change();
        });
    }

    public function down(): void
    {
        DB::table('bookings')
            ->whereIn('status', ['pending_vendor_approval', 'approved', 'rejected'])
            ->update([
                'status' => 'cancelled',
                'reserved_date' => null,
                'payment_deadline' => null,
            ]);

        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', [
                'pending_payment',
                'deposit_paid',
                'confirmed',
                'completed',
                'cancelled',
                'expired',
            ])->default('pending_payment')->change();
        });
    }
};
