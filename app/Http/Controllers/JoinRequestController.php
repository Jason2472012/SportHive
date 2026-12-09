<?php

namespace App\Http\Controllers;

use App\Models\JoinRequest;
use App\Models\Notification;
use App\Models\OpenRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JoinRequestController extends Controller
{
    /**
     * Submit a join request for an available Open Room (Player / Member side).
     */
    public function store(Request $request, OpenRoom $room): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:255'],
        ], [
            'message.max' => 'Catatan perkenalan maksimal 255 karakter.',
        ]);

        $user = $request->user();
        $note = isset($validated['message']) ? trim((string) $validated['message']) : null;
        if ($note === '') {
            $note = null;
        }

        $result = DB::transaction(function () use ($room, $user, $note): array {
            $lockedRoom = OpenRoom::query()
                ->with(['booking.slot'])
                ->whereKey($room->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRoom->isOrganizer($user)) {
                return ['type' => 'error', 'text' => 'Anda adalah Organizer dari Open Room ini.'];
            }

            if ($lockedRoom->hasMember($user)) {
                return ['type' => 'info', 'text' => 'Anda sudah tergabung di dalam Open Room ini.'];
            }

            $existing = JoinRequest::query()
                ->where('room_id', $lockedRoom->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->status === 'PENDING') {
                    return ['type' => 'info', 'text' => 'Anda sudah mengajukan permintaan bergabung untuk room ini.'];
                }

                if ($existing->status === 'ACCEPTED') {
                    return ['type' => 'info', 'text' => 'Permintaan bergabung Anda sudah diterima oleh Organizer.'];
                }

                return ['type' => 'error', 'text' => 'Permintaan bergabung Anda sebelumnya telah ditolak oleh Organizer.'];
            }

            $booking = $lockedRoom->booking;
            $isPaid = in_array(strtoupper((string) $booking?->status), ['PAID', 'CONFIRMED'], true);

            if ($lockedRoom->status !== 'OPEN' || ! $isPaid || ! $lockedRoom->isUpcoming()) {
                return ['type' => 'error', 'text' => 'Open Room ini sudah tidak menerima permintaan bergabung baru.'];
            }

            if ($lockedRoom->getRemainingSlots() <= 0) {
                return ['type' => 'error', 'text' => 'Maaf, kuota pemain di Open Room ini sudah penuh.'];
            }

            JoinRequest::query()->create([
                'room_id' => $lockedRoom->id,
                'user_id' => $user->id,
                'message' => $note,
                'status' => 'PENDING',
                'created_at' => now(),
            ]);

            if ($booking && (int) $booking->user_id !== (int) $user->id) {
                $roomTitle = $lockedRoom->title ?: 'Open Room #'.$lockedRoom->id;
                $body = $user->name.' mengajukan permintaan bergabung ke "'.$roomTitle.'".';
                if ($note) {
                    $body .= ' Catatan: "'.$note.'"';
                }

                Notification::sendNotification(
                    userId: (int) $booking->user_id,
                    type: 'JOIN_REQUEST',
                    title: 'Permintaan Gabung Baru',
                    body: mb_substr($body, 0, 250),
                    refType: 'open_room',
                    refId: (int) $lockedRoom->id
                );
            }

            return ['type' => 'success', 'text' => 'Permintaan bergabung berhasil dikirim! Menunggu konfirmasi dari Organizer.'];
        });

        return redirect()
            ->route('rooms.show', $room)
            ->with($result['type'], $result['text']);
    }

    /**
     * Cancel a pending join request submitted by the authenticated player.
     */
    public function destroy(Request $request, OpenRoom $room): RedirectResponse
    {
        $user = $request->user();

        $joinRequest = JoinRequest::query()
            ->where('room_id', $room->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $joinRequest) {
            return redirect()
                ->route('rooms.show', $room)
                ->with('info', 'Tidak ada permintaan bergabung yang dapat dibatalkan.');
        }

        if ($joinRequest->status !== 'PENDING') {
            return redirect()
                ->route('rooms.show', $room)
                ->with('error', 'Hanya permintaan bergabung berstatus menunggu (PENDING) yang dapat dibatalkan.');
        }

        $joinRequest->delete();

        return redirect()
            ->route('rooms.show', $room)
            ->with('success', 'Permintaan bergabung ke Open Room berhasil dibatalkan.');
    }
}
