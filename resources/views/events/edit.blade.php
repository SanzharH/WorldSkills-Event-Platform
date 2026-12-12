@extends('layouts.app')

@section('content')
<div class="border-bottom mb-3 pt-3 pb-2">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
        <h1 class="h2">{{ $event->name }}</h1>
    </div>
</div>

<form class="needs-validation" novalidate method="POST" action="{{ route('events.update', $event) }}">
    @csrf
    @method('PUT')
    @include('partials.field', ['id' => 'inputName', 'name' => 'name', 'label' => 'Name', 'value' => $event->name])
    @include('partials.field', ['id' => 'inputSlug', 'name' => 'slug', 'label' => 'Slug', 'value' => $event->slug])
    @include('partials.field', ['id' => 'inputDate', 'name' => 'date', 'label' => 'Date', 'placeholder' => 'yyyy-mm-dd', 'value' => $event->date->format('Y-m-d')])

    <hr class="mb-4">
    <button class="btn btn-primary" type="submit">Save event</button>
    <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
</form>
@endsection
