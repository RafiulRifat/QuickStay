@extends('frontend.main_master')
@section('main')
<main class="wrap section">
    <h1>{{ __('Change dates') }}</h1>
    <p>{{ $booking->check_in }} – {{ $booking->check_out }} · BDT {{ number_format($booking->total_paisa/100,2) }}</p>
    <div class="panel">
        <h2>{{ $stay->data['check_in'] }} – {{ $stay->data['check_out'] }}</h2>
        @foreach($quote['lines'] as $label=>$amount)
            <div class="spread"><span>{{ __($label) }}</span><span>BDT {{ number_format($amount/100,2) }}</span></div>
        @endforeach
        <strong>BDT {{ number_format($quote['total']/100,2) }}</strong>
        <p>{{ __('Availability is checked on confirmation. Any simulated deposits will be reversed.') }}</p>
        <form method="post" action="/reservations/{{ $booking->reference }}/dates">@csrf
            <input name="check_in" type="hidden" value="{{ $stay->data['check_in'] }}">
            <input name="check_out" type="hidden" value="{{ $stay->data['check_out'] }}">
            <button class="action" name="accept" value="{{ $digest }}">{{ __('Confirm new dates') }}</button>
            <a href="{{ route('receipt',$booking->reference) }}">{{ __('Keep original stay') }}</a>
        </form>
    </div>
</main>
@endsection
