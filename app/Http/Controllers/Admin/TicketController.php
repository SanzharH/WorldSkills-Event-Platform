<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function create(Event $event): View
    {
        return view('tickets.form', ['event' => $event, 'ticket' => new EventTicket(['cost' => 0])]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $event->tickets()->create($this->validated($request));

        return redirect()->route('events.show', $event)->with('success', 'Ticket successfully created');
    }

    public function edit(Event $event, int $ticket): View
    {
        return view('tickets.form', ['event' => $event, 'ticket' => $event->tickets()->findOrFail($ticket)]);
    }

    public function update(Request $request, Event $event, int $ticket): RedirectResponse
    {
        $event->tickets()->findOrFail($ticket)->update($this->validated($request));

        return redirect()->route('events.show', $event)->with('success', 'Ticket successfully updated');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:45'],
            'cost' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'special_validity' => ['nullable', 'in:amount,date'],
            'amount' => ['exclude_unless:special_validity,amount', 'required', 'integer', 'min:1'],
            'valid_until' => ['exclude_unless:special_validity,date', 'required', 'date_format:Y-m-d H:i'],
        ], [
            'name.required' => 'Name is required.',
            'cost.required' => 'Cost is required.',
            'cost.numeric' => 'Cost must be a number.',
            'cost.min' => 'Cost must not be negative.',
            'amount.required' => 'Amount is required.',
            'amount.integer' => 'Amount must be a whole number.',
            'amount.min' => 'Amount must be at least 1.',
            'valid_until.required' => 'Date is required.',
            'valid_until.date_format' => 'Date must have the format yyyy-mm-dd HH:MM.',
        ]);

        return [
            'name' => $data['name'],
            'cost' => $data['cost'],
            'special_validity' => match ($data['special_validity'] ?? null) {
                'amount' => ['type' => 'amount', 'amount' => (int) $data['amount']],
                'date' => ['type' => 'date', 'date' => $data['valid_until']],
                default => null,
            },
        ];
    }
}
