@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">@include('frontend.dashboard.user_menu')</div>
        <div class="col-lg-8">
            <h1>{{ __('My reservations') }}</h1>
            <div class="row g-3">
                @foreach(['confirmed', 'cancelled', 'checked_in', 'checked_out'] as $status)
                    <div class="col-6">
                        <div class="border rounded p-3">
                            <strong class="fs-2">{{ $counts[$status] ?? 0 }}</strong>
                            <div>{{ __(str_replace('_', ' ', $status)) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <a class="btn btn-primary mt-4" href="{{ route('reservations') }}">{{ __('View details') }}</a>
        </div>
    </div>
</main>
@endsection
