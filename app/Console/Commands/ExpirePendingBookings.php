<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bengkel:expire-pending-bookings';

    protected $description = 'Batalkan booking Pending yang kedaluwarsa (perjalanan A15)';

    public function handle(): int
    {
        $branchId = '00000000-0000-0000-000000000001';

        $expired = DB::table('bookings')
            ->where('branch_id', $branchId)
            ->where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        $count = 0;

        foreach ($expired as $booking) {
            DB::table('bookings')
                ->where('id', $booking->id)
                ->update([
                    'status' => 'cancelled',
                    'cancel_reason' => 'Kedaluwarsa tanpa konfirmasi',
                    'updated_at' => now(),
                ]);

            Log::info('booking.expired', [
                'booking_id' => $booking->id,
                'booking_no' => $booking->booking_no,
                'reason' => 'Kedaluwarsa tanpa konfirmasi',
            ]);

            $count++;
        }

        $this->info("$count booking Pending kedaluwarsa telah dibatalkan.");

        return self::SUCCESS;
    }
}
