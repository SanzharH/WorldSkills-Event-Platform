<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $events = $request->user()->events()
            ->withCount('registrations')
            ->orderBy('date')
            ->get();

        return view('events.index', compact('events'));
    }

    public function create(): View
    {
        return view('events.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $event = $request->user()->events()->create($this->validated($request));

        return redirect()->route('events.show', $event)->with('success', 'Event successfully created');
    }

    public function show(Event $event): View
    {
        $event->load([
            'tickets',
            'channels' => fn ($q) => $q->withCount(['rooms', 'sessions']),
            'rooms.channel',
        ]);
        $sessions = $event->sessions()->with('room.channel')->get();

        return view('events.show', compact('event', 'sessions'));
    }

    public function edit(Event $event): View
    {
        return view('events.edit', compact('event'));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->update($this->validated($request, $event));

        return redirect()->route('events.show', $event)->with('success', 'Event successfully updated');
    }

    private function validated(Request $request, ?Event $event = null): array
    {
        $slugMessage = "Slug must not be empty and only contain a-z, 0-9 and '-'";

        return $request->validate([
            'name' => ['required', 'string', 'max:45'],
            'slug' => [
                'required', 'string', 'max:45', 'regex:/^[a-z0-9-]+$/',
                // Unique per organizer (tenant), ignoring the event being edited.
                Rule::unique('events', 'slug')
                    ->where('organizer_id', $request->user()->id)
                    ->ignore($event?->id),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
        ], [
            'name.required' => 'Name is required.',
            'slug.required' => $slugMessage,
            'slug.regex' => $slugMessage,
            'slug.unique' => 'Slug is already used',
            'date.required' => 'Date is required.',
            'date.date_format' => 'Date must have the format yyyy-mm-dd.',
        ]);
    }
}
