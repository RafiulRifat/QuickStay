@extends('frontend.main_master')
@section('main')
<main class="container py-5" style="max-width: 680px">
    <h1>{{ __('Review your booking') }}</h1>
    @if(($draft['channel']??'online')!=='online')<p>Staff booking · {{ $draft['channel'] }} · Enter guest contact details</p>@endif
    @guest<p>{{ __('Guest checkout. Print your receipt before signing in or leaving this browser.') }}</p>@endguest
    <h2>{{ $room->type?->name }}</h2>
    <p>{{ $draft['check_in'] }} – {{ $draft['check_out'] }} · {{ $draft['number_of_rooms'] }} {{ __('room(s)') }} · {{ $draft['persion'] }} {{ __('guest(s)') }}</p>
    <div class="panel">
    <p>{{ __(ucfirst($draft['quote']['plan'])) }} · {{ $draft['children'] }} {{ __('Children') }}</p>
    @foreach($draft['quote']['lines'] as $label=>$paisa)
        <div class="spread"><span>{{ __($label) }}</span><span>BDT {{ number_format($paisa/100,2) }}</span></div>
    @endforeach
    </div>
    <h3>{{ __('Pay at the hotel') }} · BDT {{ number_format($draft['total']/100, 2) }}</h3>
    <p>{{ __('No payment is taken online. Your room is reserved only after confirmation.') }}</p>
    @if($draft['quote']['plan']==='advance')
    <p>{{ __('This discounted booking cannot be cancelled.') }}</p>
    @else
    <p>{{ __('Free cancellation before the arrival date, Bangladesh time. Contact the hotel for same-day changes.') }}</p>
    @endif
    @foreach($errors->all() as $message)<p role="alert">{{ $message }}</p>@endforeach
    <form method="post" action="{{ route('checkout.confirm') }}">
        @csrf
        <input type="hidden" name="reference" value="{{ $draft['reference'] }}">
        <label for="guest">{{ __('Guest name') }}</label>
        <input class="form-control mb-3" id="guest" name="name" autocomplete="name" required maxlength="100" value="{{ old('name', ($draft['channel']??'online')==='online'?auth()->user()?->name:'') }}">
        <label for="phone">{{ __('Phone · 01XXXXXXXXX or international with +') }}</label>
        <input class="form-control mb-3" id="phone" name="phone" autocomplete="tel" type="tel" required value="{{ old('phone', ($draft['channel']??'online')==='online'?auth()->user()?->phone:'') }}">
        <label for="requests">{{ __('Special requests, flight details or accessibility needs (optional)') }}</label>
        <textarea class="form-control mb-3" name="requests" id="requests" maxlength="500">{{ old('requests') }}</textarea>
        <label><input type="checkbox" name="terms" required> {{ __('I agree to pay the displayed total at the hotel.') }}</label>
        <div class="mt-4"><button class="btn btn-primary">{{ __('Confirm booking') }}</button></div>
    </form>
</main>
@endsection
