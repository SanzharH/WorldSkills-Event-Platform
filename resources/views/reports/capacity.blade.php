@extends('layouts.app')

@section('content')
@include('partials.event-header')

<div class="mb-3 pt-3 pb-2">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
        <h2 class="h4">Room Capacity</h2>
    </div>
</div>

@if ($rows->isEmpty())
    <p class="text-muted">This event has no sessions yet.</p>
@else
    <div style="position: relative; height: 480px;">
        <canvas id="capacityChart"></canvas>
    </div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('assets/js/Chart.min.js') }}"></script>
<script>
    (function () {
        var rows = @json($rows);
        var canvas = document.getElementById('capacityChart');
        if (!canvas) return;

        var GREEN = 'rgba(193, 223, 162, 1)';
        var RED = 'rgba(240, 128, 128, 1)';
        var BLUE = 'rgba(160, 196, 245, 1)';

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: rows.map(function (r) { return r.title; }),
                datasets: [{
                    label: 'Attendees',
                    data: rows.map(function (r) { return r.attendees; }),
                    // A7b: attendees above capacity are highlighted red.
                    backgroundColor: rows.map(function (r) { return r.attendees > r.capacity ? RED : GREEN; })
                }, {
                    label: 'Capacity',
                    data: rows.map(function (r) { return r.capacity; }),
                    backgroundColor: BLUE
                }]
            },
            options: {
                maintainAspectRatio: false,
                legend: { position: 'right', labels: { generateLabels: function (chart) {
                    return [
                        { text: 'Attendees', fillStyle: GREEN, strokeStyle: GREEN, datasetIndex: 0 },
                        { text: 'Capacity', fillStyle: BLUE, strokeStyle: BLUE, datasetIndex: 1 }
                    ];
                } } },
                scales: {
                    xAxes: [{ scaleLabel: { display: true, labelString: 'Sessions' }, ticks: { autoSkip: false, maxRotation: 45, minRotation: 45 } }],
                    yAxes: [{ scaleLabel: { display: true, labelString: 'Capacity' }, ticks: { beginAtZero: true } }]
                }
            }
        });
    })();
</script>
@endpush
