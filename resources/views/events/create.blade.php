@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Events</h1>
</div>

<div class="mb-3 pt-3 pb-2">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
        <h2 class="h4">Create new event</h2>
    </div>
</div>

<form class="needs-validation" novalidate method="POST" action="{{ route('events.store') }}">
    @csrf
    @include('partials.field', ['id' => 'inputName', 'name' => 'name', 'label' => 'Name'])
    @include('partials.field', ['id' => 'inputSlug', 'name' => 'slug', 'label' => 'Slug'])
    @include('partials.field', ['id' => 'inputDate', 'name' => 'date', 'label' => 'Date', 'placeholder' => 'yyyy-mm-dd'])

    <hr class="mb-4">
    <button class="btn btn-primary" type="submit">Save event</button>
    <a href="{{ route('events.index') }}" class="btn btn-link">Cancel</a>
</form>
@endsection
