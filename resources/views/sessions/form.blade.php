@extends('layouts.app')

@section('content')
@include('partials.event-header')

<div class="mb-3 pt-3 pb-2">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
        <h2 class="h4">{{ $session->exists ? 'Edit session' : 'Create new session' }}</h2>
    </div>
</div>

<form class="needs-validation" novalidate method="POST"
      action="{{ $session->exists ? route('sessions.update', [$event, $session->id]) : route('sessions.store', $event) }}">
    @csrf
    @if ($session->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-12 col-lg-4 mb-3">
            <label for="selectType">Type</label>
            <select class="form-control @error('type') is-invalid @enderror" id="selectType" name="type">
                <option value="talk" @selected(old('type', $session->type) == 'talk')>Talk</option>
                <option value="workshop" @selected(old('type', $session->type) == 'workshop')>Workshop</option>
            </select>
            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    @include('partials.field', ['id' => 'inputTitle', 'name' => 'title', 'label' => 'Title', 'value' => $session->title])
    @include('partials.field', ['id' => 'inputSpeaker', 'name' => 'speaker', 'label' => 'Speaker', 'value' => $session->speaker])

    <div class="row">
        <div class="col-12 col-lg-4 mb-3">
            <label for="selectRoom">Room</label>
            <select class="form-control @error('room') is-invalid @enderror" id="selectRoom" name="room">
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected(old('room', $session->room_id) == $room->id)>{{ $room->name }} / {{ $room->channel->name }}</option>
                @endforeach
            </select>
            @error('room') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    @include('partials.field', ['id' => 'inputCost', 'name' => 'cost', 'label' => 'Cost', 'type' => 'number', 'step' => '0.01', 'value' => $session->cost ?? 0])

    <div class="row">
        <div class="col-12 col-lg-6 mb-3">
            <label for="inputStart">Start</label>
            <input type="text" class="form-control @error('start') is-invalid @enderror" id="inputStart" name="start"
                   placeholder="yyyy-mm-dd HH:MM" value="{{ old('start', $session->start?->format('Y-m-d H:i')) }}">
            @error('start') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12 col-lg-6 mb-3">
            <label for="inputEnd">End</label>
            <input type="text" class="form-control @error('end') is-invalid @enderror" id="inputEnd" name="end"
                   placeholder="yyyy-mm-dd HH:MM" value="{{ old('end', $session->end?->format('Y-m-d H:i')) }}">
            @error('end') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-3">
            <label for="textareaDescription">Description</label>
            <textarea class="form-control @error('description') is-invalid @enderror" id="textareaDescription" name="description" rows="5">{{ old('description', $session->description) }}</textarea>
            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <hr class="mb-4">
    <button class="btn btn-primary" type="submit">Save session</button>
    <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
</form>
@endsection
