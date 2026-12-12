@extends('layouts.app')

@php
    $validity = old('special_validity', $ticket->validityType() ?? '');
    $amount = $ticket->validityType() === 'amount' ? $ticket->special_validity['amount'] : 0;
    $validUntil = $ticket->validityType() === 'date' ? $ticket->validUntil()->format('Y-m-d H:i') : '';
@endphp

@section('content')
@include('partials.event-header')

<div class="mb-3 pt-3 pb-2">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
        <h2 class="h4">{{ $ticket->exists ? 'Edit ticket' : 'Create new ticket' }}</h2>
    </div>
</div>

<form class="needs-validation" novalidate method="POST"
      action="{{ $ticket->exists ? route('tickets.update', [$event, $ticket->id]) : route('tickets.store', $event) }}">
    @csrf
    @if ($ticket->exists) @method('PUT') @endif

    @include('partials.field', ['id' => 'inputName', 'name' => 'name', 'label' => 'Name', 'value' => $ticket->name])
    @include('partials.field', ['id' => 'inputCost', 'name' => 'cost', 'label' => 'Cost', 'type' => 'number', 'step' => '0.01', 'value' => $ticket->cost ?? 0])

    <div class="row">
        <div class="col-12 col-lg-4 mb-3">
            <label for="selectSpecialValidity">Special Validity</label>
            <select class="form-control @error('special_validity') is-invalid @enderror" id="selectSpecialValidity" name="special_validity">
                <option value="" @selected($validity == '')>None</option>
                <option value="amount" @selected($validity == 'amount')>Limited amount</option>
                <option value="date" @selected($validity == 'date')>Purchaseable till date</option>
            </select>
            @error('special_validity')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    @include('partials.field', ['id' => 'inputAmount', 'name' => 'amount', 'label' => 'Maximum amount of tickets to be sold', 'type' => 'number', 'value' => $amount])
    @include('partials.field', ['id' => 'inputValidTill', 'name' => 'valid_until', 'label' => 'Tickets can be sold until', 'placeholder' => 'yyyy-mm-dd HH:MM', 'value' => $validUntil])

    <hr class="mb-4">
    <button class="btn btn-primary" type="submit">Save ticket</button>
    <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
</form>
@endsection
