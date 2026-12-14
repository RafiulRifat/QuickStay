@extends('frontend.main_master')
@section('main')
<main class="wrap section">
<span class="kicker">QuickStay Grand Dhaka</span><h1>{{ __('Rooms & suites') }}</h1>
@include('frontend.room.cards')
<h2 class="mt-5">{{ __('Compare rooms') }}</h2>
<div class="sheet"><table><thead><tr>@foreach(['Room','Adults','Children','Bed','View','BDT / night'] as $field)<th>{{ __($field) }}</th>@endforeach</tr></thead>
@foreach($rooms as $room)
<tr><td><a href="/room/details/{{ $room->id }}">{{ $room->type?->name }}</a></td><td>{{ $room->total_adult }}</td><td>{{ $room->total_child }}</td><td>{{ $room->bed_style }}</td><td>{{ $room->view ?: '—' }}</td><td>{{ number_format($room->price,2) }}</td></tr>
@endforeach
</table></div>
</main>
@endsection
