<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use Illuminate\Http\JsonResponse;

class EventController extends ApiController
{
    /** B1a: upcoming events of all organizers, ordered by date ascending. */
    public function index(): JsonResponse
    {
        $events = Event::with('organizer')
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        return response()->json([
            'events' => $events->map(fn (Event $e) => $this->eventSummary($e))->values(),
        ]);
    }

    /** B2a: full event detail. */
    public function show(string $organizerSlug, string $eventSlug): JsonResponse
    {
        $event = $this->findEvent($organizerSlug, $eventSlug);
        $event->load([
            'channels' => fn ($q) => $q->orderBy('id'),
            'channels.rooms' => fn ($q) => $q->orderBy('id'),
            'channels.rooms.sessions',
            'tickets' => fn ($q) => $q->orderBy('id')->withCount('registrations'),
        ]);

        return response()->json([
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date?->format('Y-m-d'),
            'channels' => $event->channels->map(fn ($channel) => [
                'id' => $channel->id,
                'name' => $channel->name,
                'rooms' => $channel->rooms->map(fn ($room) => [
                    'id' => $room->id,
                    'name' => $room->name,
                    'sessions' => $room->sessions->map(fn ($s) => [
                        'id' => $s->id,
                        'title' => $s->title,
                        'description' => $s->description,
                        'speaker' => $s->speaker,
                        'start' => $s->start->format('Y-m-d H:i:s'),
                        'end' => $s->end->format('Y-m-d H:i:s'),
                        'type' => $s->type,
                        'cost' => $s->cost === null ? null : (float) $s->cost,
                    ])->values(),
                ])->values(),
            ])->values(),
            'tickets' => $event->tickets->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'description' => $t->description(),
                'cost' => (float) $t->cost,
                'available' => $t->isAvailable(),
            ])->values(),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }
}
