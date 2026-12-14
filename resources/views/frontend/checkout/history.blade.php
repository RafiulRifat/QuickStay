@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ __('My reservations') }}</h1>
    @forelse($bookings as $booking)
        <a class="panel tile" href="{{ route('receipt',$booking->reference) }}">
            <span class="kicker">{{ __($booking->stay_status) }} · {{ __($booking->payment_status) }}</span>
            <h3>{{ $booking->check_in }} – {{ $booking->check_out }} ↗</h3>
            <div class="spread"><span>{{ $booking->reference }}</span><strong>BDT {{ number_format($booking->total_paisa/100,2) }}</strong></div>
        </a>
    @empty
        <p>{{ __('You have no reservations yet.') }}</p>
    @endforelse
    {{ $bookings->links() }}
</main>
@endsection
