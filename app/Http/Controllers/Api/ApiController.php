<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    protected function message(string $message, int $status): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }

    /** Stops the request with a JSON {"message": ...} response. */
    protected function fail(string $message, int $status): never
    {
        throw new HttpResponseException($this->message($message, $status));
    }

    /** Attendee owning the ?token= query parameter, or null. */
    protected function attendee(Request $request): ?Attendee
    {
        $token = (string) $request->query('token', '');

        return $token === '' ? null : Attendee::where('login_token', $token)->first();
    }

    /** Resolves organizer + event slugs with the 404 messages from the spec. */
    protected function findEvent(string $organizerSlug, string $eventSlug): Event
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first()
            ?? $this->fail('Organizer not found', 404);

        return $organizer->events()->where('slug', $eventSlug)->first()
            ?? $this->fail('Event not found', 404);
    }

    protected function eventSummary(Event $event): array
    {
        return [
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date?->format('Y-m-d'),
            'organizer' => [
                'id' => $event->organizer->id,
                'name' => $event->organizer->name,
                'slug' => $event->organizer->slug,
            ],
        ];
    }
}
