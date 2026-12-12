<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(Event $event): View
    {
        return view('sessions.form', [
            'event' => $event,
            'session' => new EventSession(['type' => 'talk']),
            'rooms' => $this->rooms($event),
        ]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        EventSession::create($this->validated($request, $event));

        return redirect()->route('events.show', $event)->with('success', 'Session successfully created');
    }

    public function edit(Event $event, int $session): View
    {
        return view('sessions.form', [
            'event' => $event,
            'session' => $this->find($event, $session),
            'rooms' => $this->rooms($event),
        ]);
    }

    public function update(Request $request, Event $event, int $session): RedirectResponse
    {
        $model = $this->find($event, $session);
        $model->update($this->validated($request, $event, $model));

        return redirect()->route('events.show', $event)->with('success', 'Session successfully updated');
    }

    /** Sessions are only reachable through the organizer's own event. */
    private function find(Event $event, int $id): EventSession
    {
        return $event->sessions()->findOrFail($id);
    }

    private function rooms(Event $event)
    {
        return $event->rooms()->with('channel')->orderBy('channels.id')->orderBy('rooms.id')->get();
    }

    private function validated(Request $request, Event $event, ?EventSession $session = null): array
    {
        $data = $request->validate([
            'type' => ['required', 'in:talk,workshop'],
            'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:45'],
            // The room must belong to this event, never to another tenant's event.
            'room' => ['required', 'integer', Rule::in($event->rooms()->pluck('rooms.id'))],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'start' => ['required', 'date_format:Y-m-d H:i'],
            'end' => ['required', 'date_format:Y-m-d H:i', 'after:start'],
            'description' => ['required', 'string'],
        ], [
            'type.required' => 'Type is required.',
            'title.required' => 'Title is required.',
            'speaker.required' => 'Speaker is required.',
            'room.required' => 'Room is required.',
            'room.in' => 'Room is required.',
            'cost.numeric' => 'Cost must be a number.',
            'start.required' => 'Start is required.',
            'start.date_format' => 'Start must have the format yyyy-mm-dd HH:MM.',
            'end.required' => 'End is required.',
            'end.date_format' => 'End must have the format yyyy-mm-dd HH:MM.',
            'end.after' => 'End must be after start.',
            'description.required' => 'Description is required.',
        ]);

        $start = $data['start'].':00';
        $end = $data['end'].':00';

        if (EventSession::roomIsBooked((int) $data['room'], $start, $end, $session?->id)) {
            throw ValidationException::withMessages(['room' => 'Room already booked during this time']);
        }

        return [
            'type' => $data['type'],
            'title' => $data['title'],
            'speaker' => $data['speaker'],
            'room_id' => (int) $data['room'],
            'cost' => ($data['cost'] ?? null) === null || (float) $data['cost'] == 0.0 ? null : $data['cost'],
            'start' => $start,
            'end' => $end,
            'description' => $data['description'],
        ];
    }
}
