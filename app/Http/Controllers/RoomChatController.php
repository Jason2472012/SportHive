<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Notification;
use App\Models\OpenRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoomChatController extends Controller
{
    /**
     * Render the focused Chat Room page for an authorized room participant.
     */
    public function show(Request $request, OpenRoom $room): View
    {
        $room->loadMissing([
            'booking.user',
            'booking.court.venue',
            'booking.court.sport',
            'booking.slot.court.venue',
            'booking.slot.court.sport',
            'skillTarget',
            'members.user.sportProfiles.skillLevel',
        ]);

        $this->markRoomChatNotificationsAsRead((int) $request->user()->id, (int) $room->id);

        $messages = $room->chatMessages()
            ->with('sender')
            ->orderBy('id')
            ->limit(150)
            ->get();

        $booking = $room->booking;
        $court = $booking?->court ?? $booking?->slot?->court;
        $sport = $court?->sport;
        $venue = $court?->venue;

        return view('rooms.chat', [
            'room' => $room,
            'booking' => $booking,
            'court' => $court,
            'sport' => $sport,
            'venue' => $venue,
            'messages' => $messages,
            'lastMessageId' => (int) ($messages->last()?->id ?? 0),
        ]);
    }

    /**
     * Return JSON chat messages (incremental polling via ?after_id=).
     */
    public function messages(Request $request, OpenRoom $room): JsonResponse
    {
        $afterId = max(0, (int) $request->query('after_id', 0));
        $userId = (int) $request->user()->id;
        $organizerId = (int) ($room->booking?->user_id ?? 0);

        $this->markRoomChatNotificationsAsRead($userId, (int) $room->id);

        $query = $room->chatMessages()
            ->with('sender')
            ->orderBy('id');

        if ($afterId > 0) {
            $query->where('id', '>', $afterId);
        } else {
            $query->limit(150);
        }

        $messages = $query->get();

        return response()->json([
            'messages' => $messages->map(fn (ChatMessage $msg) => $this->formatMessage($msg, $userId, $organizerId))->values(),
            'last_id' => (int) ($messages->last()?->id ?? $afterId),
            'member_count' => $room->members()->count(),
        ]);
    }

    /**
     * Store a new chat message and notify all other room participants.
     */
    public function store(Request $request, OpenRoom $room): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'Pesan tidak boleh kosong.',
            'body.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $body = trim((string) $validated['body']);
        if ($body === '') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Pesan tidak boleh kosong.',
                    'errors' => ['body' => ['Pesan tidak boleh kosong.']],
                ], 422);
            }

            return back()->withErrors(['body' => 'Pesan tidak boleh kosong.']);
        }

        $sender = $request->user();
        $room->loadMissing(['booking', 'members']);

        $message = ChatMessage::query()->create([
            'room_id' => $room->id,
            'sender_id' => $sender->id,
            'body' => $body,
            'created_at' => now(),
        ]);

        $message->load('sender');

        // Notify all other accepted members + organizer
        $recipientIds = $room->members
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id);

        if ($room->booking?->user_id) {
            $recipientIds->push((int) $room->booking->user_id);
        }

        $recipientIds = $recipientIds
            ->unique()
            ->reject(fn (int $id) => $id === (int) $sender->id)
            ->values();

        $roomTitle = $room->title ?: 'Open Room #'.$room->id;
        $snippet = Str::limit($body, 110);

        foreach ($recipientIds as $recipientId) {
            Notification::sendNotification(
                userId: $recipientId,
                type: 'NEW_CHAT',
                title: 'Pesan Baru di '.Str::limit($roomTitle, 90),
                body: $sender->name.': '.$snippet,
                refType: 'room_chat',
                refId: (int) $room->id
            );
        }

        if ($request->expectsJson()) {
            $organizerId = (int) ($room->booking?->user_id ?? 0);

            return response()->json([
                'message' => $this->formatMessage($message, (int) $sender->id, $organizerId),
            ], 201);
        }

        return redirect()->route('rooms.chat.show', $room);
    }

    /**
     * Mark unread NEW_CHAT notifications for this user and room as read.
     */
    private function markRoomChatNotificationsAsRead(int $userId, int $roomId): void
    {
        Notification::query()
            ->where('user_id', $userId)
            ->where('type', 'NEW_CHAT')
            ->where('ref_type', 'room_chat')
            ->where('ref_id', $roomId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Format a ChatMessage model into a safe frontend JSON structure.
     *
     * @return array<string, mixed>
     */
    private function formatMessage(ChatMessage $msg, int $currentUserId, int $organizerId): array
    {
        $senderName = $msg->sender?->name ?? 'Pemain';

        return [
            'id' => (int) $msg->id,
            'sender_id' => (int) $msg->sender_id,
            'sender_name' => $senderName,
            'sender_initial' => strtoupper(mb_substr($senderName, 0, 1)),
            'is_mine' => (int) $msg->sender_id === $currentUserId,
            'is_organizer' => $organizerId > 0 && (int) $msg->sender_id === $organizerId,
            'body' => $msg->body,
            'time' => $msg->created_at?->format('H:i') ?? '',
            'date' => $msg->created_at?->format('d M Y') ?? '',
        ];
    }
}
