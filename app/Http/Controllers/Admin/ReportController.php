<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * A7: per session, capacity of its room vs. attendees. Talks need no
     * separate registration, so every event registration counts; workshops
     * count their session registrations.
     */
    public function roomCapacity(Event $event): View
    {
        $eventRegistrations = $event->registrations()->count();

        $rows = $event->sessions()
            ->with('room')
            ->withCount('registrations')
            ->get()
            ->map(fn ($session) => [
                'title' => $session->title,
                'capacity' => (int) $session->room->capacity,
                'attendees' => $session->type === 'workshop' ? $session->registrations_count : $eventRegistrations,
            ]);

        return view('reports.capacity', compact('event', 'rows'));
    }
}
