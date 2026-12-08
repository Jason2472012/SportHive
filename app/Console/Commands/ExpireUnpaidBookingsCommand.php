<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ExpireUnpaidBookingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:expire-unpaid';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire pending bookings where expires_at has passed and release held slots';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = Carbon::now();

        $expiredBookings = Booking::query()
            ->whereIn('status', ['pending', 'pending_payment', 'PENDING'])
            ->where('expires_at', '<=', $now)
            ->get();

        $count = 0;
        foreach ($expiredBookings as $booking) {
            $booking->status = 'EXPIRED';
            $booking->save();

            // Release slot if held
            if ($booking->slot && strtoupper($booking->slot->status) === 'HELD') {
                $booking->slot->status = 'AVAILABLE';
                $booking->slot->save();
            }

            $count++;
        }

        $this->info("Successfully expired {$count} unpaid booking(s) and released slots.");

        return Command::SUCCESS;
    }
}
