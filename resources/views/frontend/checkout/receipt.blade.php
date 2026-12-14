@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ __('Booking') }} {{ __($booking->stay_status) }}</h1>
    <p>{{ __('Reference') }} <strong>{{ $booking->reference }}</strong></p>
    <p>{{ $booking->name }} · {{ $booking->check_in }} – {{ $booking->check_out }}</p>
    <p>{{ $booking->number_of_rooms }} {{ __('room(s)') }} · {{ $booking->persion }} {{ __('guest(s)') }}</p>
    @php($package = json_decode($booking->package ?? '{}',true))
    <div class="panel">
        <h2>{{ __('Invoice') }}</h2>
        @if($package)
            <p>{{ __(ucfirst($package['plan'])) }} · {{ $package['children'] }} {{ __('Children') }}</p>
            @foreach($package['lines'] as $label=>$amount)
                <div class="spread"><span>{{ __($label) }}</span><span>BDT {{ number_format($amount/100,2) }}</span></div>
            @endforeach
            <p>{{ $booking->requests }}</p>
            @if($package['plan']==='advance')<p>{{ __('Non-refundable rate') }}</p>@endif
        @endif
        <hr><strong>{{ __('Original total') }} · BDT {{ number_format($booking->total_paisa/100,2) }}</strong>
        <p>{{ __($booking->payment_status) }} · {{ $booking->email }} · {{ $booking->phone }}</p>
        <button class="action no-print" onclick="window.print()">{{ __('Print or save PDF') }}</button>
    </div>
    @if($booking->stay_status === 'confirmed')
        <p>{{ __('Pay at the hotel') }} · BDT {{ number_format($booking->total_paisa/100, 2) }}</p>
        @if((json_decode($booking->package ?? '{}',true)['plan'] ?? '') !== 'advance' && $booking->check_in > now('Asia/Dhaka')->toDateString() && $booking->payment_status === 'unpaid')
        <form method="post" action="{{ route('cancel', $booking->reference) }}" class="mb-4">
            @csrf
            <label><input type="checkbox" required name="confirm"> {{ __('Release all rooms for this stay. No fee applies.') }}</label>
            <button type="submit" class="btn btn-outline-danger">{{ __('Cancel booking') }}</button>
        </form>
        @endif
    @endif
    <a href="{{ route('reservations') }}">{{ __('My reservations') }}</a> ·
    <a href="/">{{ __('Home') }}</a>
</main>
@endsection
