@extends('layouts.app')

@section('content')
@include('partials.event-header')

<div class="mb-3 pt-3 pb-2">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
        <h2 class="h4">Create new channel</h2>
    </div>
</div>

<form class="needs-validation" novalidate method="POST" action="{{ route('channels.store', $event) }}">
    @csrf
    @include('partials.field', ['id' => 'inputName', 'name' => 'name', 'label' => 'Name'])

    <hr class="mb-4">
    <button class="btn btn-primary" type="submit">Save channel</button>
    <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
</form>
@endsection
