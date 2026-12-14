@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ __('Booking') }} {{ __($booking->stay_status) }}</h1>
    <p>{{ __('Reference') }} <strong>{{ $booking->reference }}</strong></p>
    <p>{{ $booking->name }} · {{ $booking->check_in }} – {{ $booking->check_out }}</p>
    <p>{{ $booking->number_of_rooms }} {{ __('room(s)') }} · {{ $booking->persion }} {{ __('guest(s)') }}</p>
    @php($package = json_decode($booking->package ?? '{}',true))
    <div class="panel">
        <div class="spread"><h2>{{ __('Invoice') }}</h2>@auth<canvas hidden id="receipt-code" aria-label="{{ __('Booking') }} QR"></canvas>@endauth</div>
        <script src="/build/receipt.js" defer></script>
        @if($package)
            <p>{{ __(ucfirst($package['plan'])) }} · {{ $package['children'] }} {{ __('Children') }}</p>
            @foreach($package['lines'] as $label=>$amount)
                <div class="spread"><span>{{ __($label) }}</span><span>BDT {{ number_format($amount/100,2) }}</span></div>
            @endforeach
            <p>{{ $booking->requests }}</p>
            @if($package['plan']==='advance')<p>{{ __('Non-refundable rate') }}</p>@endif
        @endif
        @foreach(DB::table('desk_events')->where('booking_id',$booking->id)->whereIn('action',['collect','refund'])->get() as $event)
            <p>{{ __($event->action) }} #{{ $event->id }} · {{ $event->created_at }} · BDT {{ number_format($event->cash_paisa/100,2) }}</p>
        @endforeach
        <hr><strong>{{ __('Original total') }} · BDT {{ number_format($booking->total_paisa/100,2) }}</strong>
        <p>{{ __($booking->payment_status) }} · {{ $booking->email }} · {{ $booking->phone }}</p>
        <button class="action no-print" onclick="window.print()">{{ __('Print or save PDF') }}</button>
    </div>
    @if($booking->stay_status === 'confirmed')
        <p>{{ __('Pay at the hotel') }} · BDT {{ number_format($booking->total_paisa/100, 2) }}</p>
        @if((json_decode($booking->package ?? '{}',true)['plan'] ?? '') !== 'advance' && $booking->check_in > now('Asia/Dhaka')->toDateString() && $booking->payment_status === 'unpaid')
        @auth
        <details class="panel no-print"><summary>{{ __('Change dates') }}</summary>
        <form method="post" action="/reservations/{{ $booking->reference }}/dates">@csrf
            @foreach(['check_in'=>'Arrival','check_out'=>'Departure'] as $field=>$label)
                <label>{{ __($label) }}<input type="date" name="{{ $field }}" required min="{{ now('Asia/Dhaka')->toDateString() }}" value="{{ $booking->$field }}"></label>
            @endforeach
            <button class="action">{{ __('Review new price') }}</button>
        </form></details>
        @endauth
        <form method="post" action="{{ route('cancel', $booking->reference) }}" class="mb-4">
            @csrf
            <label><input type="checkbox" required name="confirm"> {{ __('Release all rooms for this stay. No fee applies.') }}</label>
            <button type="submit" class="btn btn-outline-danger">{{ __('Cancel booking') }}</button>
        </form>
        @endif
    @endif
    @include('grand.ledger')
    @if($booking->stay_status==='checked_out' && !DB::table('stay_reviews')->where('booking_id',$booking->id)->exists())
    <form class="panel" method="post" action="/reservations/{{ $booking->reference }}/review">@csrf
        <h3>{{ __('Rate your stay') }}</h3>
        <label>{{ __('Stars') }}<input type="number" min="1" max="5" name="stars" required></label>
        <label>{{ __('Public review') }}<textarea required name="comment" maxlength="600"></textarea></label>
        <button class="action">{{ __('Submit review') }}</button>
    </form>
    @endif
    @auth<a href="{{ route('reservations') }}">{{ __('My reservations') }}</a> · @endauth
    <a href="/">{{ __('Home') }}</a>
</main>
@endsection
