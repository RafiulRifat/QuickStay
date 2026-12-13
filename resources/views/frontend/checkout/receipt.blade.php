@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>Booking {{ $booking->stay_status }}</h1>
    <p>Reference <strong>{{ $booking->reference }}</strong></p>
    <p>{{ $booking->name }} · {{ $booking->check_in }} – {{ $booking->check_out }}</p>
    <p>{{ $booking->number_of_rooms }} room(s) · {{ $booking->persion }} guest(s)</p>
    @if($booking->stay_status === 'confirmed')
        <p>Pay at the hotel · BDT {{ number_format($booking->total_paisa/100, 2) }}</p>
        @if($booking->check_in > now('Asia/Dhaka')->toDateString() && $booking->payment_status === 'unpaid')
        <form method="post" action="{{ route('cancel', $booking->reference) }}" class="mb-4">
            @csrf
            <label><input type="checkbox" required name="confirm"> Release all rooms for this stay. No fee applies.</label>
            <button type="submit" class="btn btn-outline-danger">Cancel booking</button>
        </form>
        @endif
    @endif
    <a href="{{ route('reservations') }}">My reservations</a> ·
    <a href="/">Home</a>
</main>
@endsection
