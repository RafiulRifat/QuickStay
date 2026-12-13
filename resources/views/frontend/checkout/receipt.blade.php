@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>Booking {{ $booking->stay_status }}</h1>
    <p>Reference <strong>{{ $booking->reference }}</strong></p>
    <p>{{ $booking->name }} · {{ $booking->check_in }} – {{ $booking->check_out }}</p>
    <p>{{ $booking->number_of_rooms }} room(s) · {{ $booking->persion }} guest(s)</p>
    <p>Pay at the hotel · BDT {{ number_format($booking->total_paisa/100, 2) }}</p>
    <a href="/">Home</a>
</main>
@endsection
