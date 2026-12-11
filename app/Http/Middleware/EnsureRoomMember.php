<?php

namespace App\Http\Middleware;

use App\Models\OpenRoom;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoomMember
{
    /**
     * Allow access only to the Open Room Organizer or ACCEPTED room members.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $roomParam = $request->route('room');

        $room = $roomParam instanceof OpenRoom
            ? $roomParam
            : OpenRoom::query()->find($roomParam);

        if (! $user || ! $room) {
            abort(404);
        }

        $room->loadMissing('booking');

        if (! $room->canAccessChat($user)) {
            abort(403, 'Hanya Organizer dan anggota yang telah diterima yang dapat mengakses Chat Room ini.');
        }

        return $next($request);
    }
}
