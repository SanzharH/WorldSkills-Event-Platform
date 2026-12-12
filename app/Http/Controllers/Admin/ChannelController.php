<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChannelController extends Controller
{
    public function create(Event $event): View
    {
        return view('channels.create', compact('event'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate(
            ['name' => ['required', 'string', 'max:45']],
            ['name.required' => 'Name is required.'],
        );

        $event->channels()->create($data);

        return redirect()->route('events.show', $event)->with('success', 'Channel successfully created');
    }
}
