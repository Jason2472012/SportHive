<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Valid notification types matching the database enum.
     *
     * @var list<string>
     */
    private const VALID_TYPES = [
        'JOIN_REQUEST',
        'JOIN_STATUS',
        'NEW_CHAT',
        'SCHEDULE_REMINDER',
        'BOOKING',
        'SYSTEM',
    ];

    /**
     * Display the authenticated user's notification center with status and type filters.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', 'unread', 'read'], true)) {
            $status = 'all';
        }

        $type = strtoupper(trim((string) $request->query('type', '')));
        if (! in_array($type, self::VALID_TYPES, true)) {
            $type = '';
        }

        $query = Notification::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($status === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        $notifications = $query->paginate(15)->withQueryString();

        $unreadCount = Notification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'selectedStatus' => $status,
            'selectedType' => $type,
            'typeLabels' => [
                'JOIN_REQUEST' => 'Permintaan Gabung',
                'JOIN_STATUS' => 'Status Request',
                'NEW_CHAT' => 'Pesan Chat Baru',
                'SCHEDULE_REMINDER' => 'Pengingat Jadwal',
                'BOOKING' => 'Pemesanan',
                'SYSTEM' => 'Sistem',
            ],
        ]);
    }

    /**
     * Return unread count and latest notifications for the navbar bell dropdown polling.
     */
    public function unreadSummary(Request $request): JsonResponse
    {
        $user = $request->user();

        $unreadCount = Notification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $recent = Notification::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $recent->map(fn (Notification $n) => [
                'id' => (int) $n->id,
                'type' => $n->type,
                'type_label' => $n->typeLabel(),
                'title' => $n->title ?: $n->typeLabel(),
                'body' => $n->body ?? '',
                'is_read' => $n->isRead(),
                'time_human' => $n->created_at?->diffForHumans() ?? '',
                'open_url' => route('notifications.open', $n),
            ])->values(),
        ]);
    }

    /**
     * Mark a notification as read and redirect to its referenced page.
     */
    public function open(Request $request, Notification $notification): RedirectResponse
    {
        if ((int) $notification->user_id !== (int) $request->user()->id) {
            abort(403, 'Anda tidak berhak mengakses notifikasi ini.');
        }

        $notification->markAsRead();

        return redirect()->to($notification->resolveTargetUrl());
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        if ((int) $notification->user_id !== (int) $request->user()->id) {
            abort(403, 'Anda tidak berhak mengubah notifikasi ini.');
        }

        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'id' => (int) $notification->id]);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $updated = Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'updated' => $updated]);
        }

        return back()->with('success', $updated > 0
            ? 'Semua notifikasi berhasil ditandai sudah dibaca.'
            : 'Tidak ada notifikasi baru yang belum dibaca.');
    }
}
