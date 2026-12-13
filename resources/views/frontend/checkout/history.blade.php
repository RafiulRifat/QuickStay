@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ __('My reservations') }}</h1>
    @forelse($bookings as $booking)
        <p><a href="{{ route('receipt', $booking->reference) }}">{{ $booking->check_in }} – {{ $booking->check_out }} · {{ __($booking->stay_status) }} · {{ $booking->reference }}</a></p>
    @empty
        <p>{{ __('You have no reservations yet.') }}</p>
    @endforelse
    {{ $bookings->links() }}
</main>
@endsection
