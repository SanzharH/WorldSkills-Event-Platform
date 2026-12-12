@extends('layouts.app')

@section('content')
@include('partials.event-header')

<div class="mb-3 pt-3 pb-2">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
        <h2 class="h4">{{ $channel->exists ? 'Edit channel' : 'Create new channel' }}</h2>
    </div>
</div>

<form class="needs-validation" novalidate method="POST"
      action="{{ $channel->exists ? route('channels.update', [$event, $channel->id]) : route('channels.store', $event) }}">
    @csrf
    @if ($channel->exists) @method('PUT') @endif

    @include('partials.field', ['id' => 'inputName', 'name' => 'name', 'label' => 'Name', 'value' => $channel->name])

    <hr class="mb-4">
    <button class="btn btn-primary" type="submit">Save channel</button>
    <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
</form>
@endsection
