<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\OpenRoom;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendScheduleRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rooms:send-schedule-reminders {--hours=2 : Kirim pengingat untuk sesi yang mulai dalam X jam ke depan}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengirim notifikasi pengingat jadwal main untuk peserta Open Room yang segera dimulai';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $now = Carbon::now();
        $windowEnd = $now->copy()->addHours($hours);

        $rooms = OpenRoom::query()
            ->whereIn('status', ['OPEN', 'FULL'])
            ->whereHas('booking', fn ($q) => $q->whereIn('status', ['PAID', 'CONFIRMED', 'paid', 'confirmed']))
            ->with([
                'booking.court.venue',
                'booking.slot.court.venue',
                'members',
            ])
            ->get();

        $sentCount = 0;

        foreach ($rooms as $room) {
            $startAt = $room->getPlayStartAt();
            if (! $startAt || $startAt->lessThanOrEqualTo($now) || $startAt->greaterThan($windowEnd)) {
                continue;
            }

            $recipientIds = $room->members
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id);

            if ($room->booking?->user_id) {
                $recipientIds->push((int) $room->booking->user_id);
            }

            $recipientIds = $recipientIds->unique()->values();

            $court = $room->booking?->court ?? $room->booking?->slot?->court;
            $venueName = $court?->venue?->name ?? 'Venue';
            $roomTitle = $room->title ?: 'Open Room #'.$room->id;
            $timeLabel = $startAt->format('d M Y, H:i').' WIB';

            foreach ($recipientIds as $userId) {
                $alreadySent = Notification::query()
                    ->where('user_id', $userId)
                    ->where('type', 'SCHEDULE_REMINDER')
                    ->where('ref_type', 'open_room')
                    ->where('ref_id', $room->id)
                    ->exists();

                if ($alreadySent) {
                    continue;
                }

                Notification::sendNotification(
                    userId: $userId,
                    type: 'SCHEDULE_REMINDER',
                    title: 'Pengingat Jadwal Main',
                    body: 'Sesi "'.$roomTitle.'" di '.$venueName.' akan dimulai pada '.$timeLabel.'. Jangan lupa hadir tepat waktu!',
                    refType: 'open_room',
                    refId: (int) $room->id
                );

                $sentCount++;
            }
        }

        $this->info("Berhasil mengirim {$sentCount} notifikasi pengingat jadwal.");

        return self::SUCCESS;
    }
}
