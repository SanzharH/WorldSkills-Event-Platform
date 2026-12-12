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
        $channels = $event->channels()->orderBy('id')->get();

        return view('rooms.create', compact('event', 'channels'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:45'],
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

        Room::create([
            'channel_id' => $data['channel'],
            'name' => $data['name'],
            'capacity' => $data['capacity'],
        ]);

        return redirect()->route('events.show', $event)->with('success', 'Room successfully created');
    }
}
