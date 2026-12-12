<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChannelController extends Controller
{
    public function create(Event $event): View
    {
        return view('channels.form', ['event' => $event, 'channel' => new Channel]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $event->channels()->create($this->validated($request));

        return redirect()->route('events.show', $event)->with('success', 'Channel successfully created');
    }

    public function edit(Event $event, int $channel): View
    {
        return view('channels.form', ['event' => $event, 'channel' => $event->channels()->findOrFail($channel)]);
    }

    public function update(Request $request, Event $event, int $channel): RedirectResponse
    {
        $event->channels()->findOrFail($channel)->update($this->validated($request));

        return redirect()->route('events.show', $event)->with('success', 'Channel successfully updated');
    }

    private function validated(Request $request): array
    {
        return $request->validate(
            ['name' => ['required', 'string', 'max:45']],
            ['name.required' => 'Name is required.'],
        );
    }
}
