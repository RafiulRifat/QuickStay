@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>My reservations</h1>
    @forelse($bookings as $booking)
        <p><a href="{{ route('receipt', $booking->reference) }}">{{ $booking->check_in }} – {{ $booking->check_out }} · {{ $booking->stay_status }} · {{ $booking->reference }}</a></p>
    @empty
        <p>You have no reservations yet.</p>
    @endforelse
    {{ $bookings->links() }}
</main>
@endsection
