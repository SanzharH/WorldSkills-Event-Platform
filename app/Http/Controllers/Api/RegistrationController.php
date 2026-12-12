<?php

namespace App\Http\Controllers\Api;

use App\Models\EventTicket;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationController extends ApiController
{
    /** B4a: register for an event and buy a ticket. */
    public function store(Request $request, string $organizerSlug, string $eventSlug): JsonResponse
    {
        $attendee = $this->attendee($request) ?? $this->fail('User not logged in', 401);
        $event = $this->findEvent($organizerSlug, $eventSlug);

        $ticketId = $request->input('ticket_id');
        $sessionIds = $request->input('session_ids', []);

        if (! is_numeric($ticketId) || ! is_array($sessionIds)) {
            return $this->message('Invalid registration data', 422);
        }

        $ticket = $event->tickets()->find((int) $ticketId);
        if (! $ticket) {
            return $this->message('Invalid registration data', 422);
        }

        $sessionIds = array_values(array_unique(array_map('intval', $sessionIds)));
        $validSessions = $event->sessions()->whereIn('id', $sessionIds)->pluck('id')->all();
        if (count($validSessions) !== count($sessionIds)) {
            return $this->message('Invalid registration data', 422);
        }

        return DB::transaction(function () use ($attendee, $event, $ticket, $sessionIds) {
            $alreadyRegistered = Registration::where('attendee_id', $attendee->id)
                ->whereIn('ticket_id', $event->tickets()->select('id'))
                ->exists();

            if ($alreadyRegistered) {
                return $this->message('User already registered', 401);
            }

            // Re-read inside the transaction so the amount rule sees current sales.
            if (! EventTicket::lockForUpdate()->find($ticket->id)->isAvailable()) {
                return $this->message('Ticket is no longer available', 401);
            }

            $registration = Registration::create([
                'attendee_id' => $attendee->id,
                'ticket_id' => $ticket->id,
                'registration_time' => now(),
            ]);
            $registration->sessions()->attach($sessionIds);

            return $this->message('Registration successful', 200);
        });
    }

    /** B4b: registrations of the logged in attendee, ordered by id. */
    public function index(Request $request): JsonResponse
    {
        $attendee = $this->attendee($request) ?? $this->fail('User not logged in', 401);

        $registrations = $attendee->registrations()
            ->with(['ticket.event.organizer', 'sessions'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'registrations' => $registrations->map(fn (Registration $r) => [
                'event' => $this->eventSummary($r->ticket->event),
                'session_ids' => $r->sessions->pluck('id')->sort()->values(),
            ])->values(),
        ]);
    }
}
