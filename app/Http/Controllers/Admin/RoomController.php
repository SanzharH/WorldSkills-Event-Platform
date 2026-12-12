<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function create(Event $event): View
    {
        return $this->form($event, new Room);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        Room::create($this->validated($request, $event));

        return redirect()->route('events.show', $event)->with('success', 'Room successfully created');
    }

    public function edit(Event $event, int $room): View
    {
        return $this->form($event, $this->find($event, $room));
    }

    public function update(Request $request, Event $event, int $room): RedirectResponse
    {
        $this->find($event, $room)->update($this->validated($request, $event));

        return redirect()->route('events.show', $event)->with('success', 'Room successfully updated');
    }

    /** Rooms are only reachable through the organizer's own event. */
    private function find(Event $event, int $id): Room
    {
        return $event->rooms()->findOrFail($id);
    }

    private function form(Event $event, Room $room): View
    {
        $channels = $event->channels()->orderBy('id')->get();

        return view('rooms.form', compact('event', 'room', 'channels'));
    }

    private function validated(Request $request, Event $event): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:45'],
            // The channel must belong to this event, never to another tenant's event.
            'channel' => ['required', 'integer', Rule::in($event->channels()->pluck('id'))],
            'capacity' => ['required', 'integer', 'min:1'],
        ], [
            'name.required' => 'Name is required.',
            'channel.required' => 'Channel is required.',
            'channel.in' => 'Channel is required.',
            'capacity.required' => 'Capacity is required.',
            'capacity.integer' => 'Capacity must be a whole number.',
            'capacity.min' => 'Capacity must be at least 1.',
        ]);

        return [
            'channel_id' => (int) $data['channel'],
            'name' => $data['name'],
            'capacity' => (int) $data['capacity'],
        ];
    }
}
