@extends('frontend.main_master')
@section('main')
<main class="container py-5" style="max-width: 680px">
    <h1>{{ __('Review your booking') }}</h1>
    <h2>{{ $room->type?->name }}</h2>
    <p>{{ $draft['check_in'] }} – {{ $draft['check_out'] }} · {{ $draft['number_of_rooms'] }} {{ __('room(s)') }} · {{ $draft['persion'] }} {{ __('guest(s)') }}</p>
    <h3>{{ __('Pay at the hotel') }} · BDT {{ number_format($draft['total']/100, 2) }}</h3>
    <p>{{ __('No payment is taken online. Your room is reserved only after confirmation.') }}</p>
    <p>{{ __('Free cancellation before the arrival date, Bangladesh time. Contact the hotel for same-day changes.') }}</p>
    @foreach($errors->all() as $message)<p role="alert">{{ $message }}</p>@endforeach
    <form method="post" action="{{ route('checkout.confirm') }}">
        @csrf
        <input type="hidden" name="reference" value="{{ $draft['reference'] }}">
        <label for="guest">{{ __('Guest name') }}</label>
        <input class="form-control mb-3" id="guest" name="name" autocomplete="name" required maxlength="100" value="{{ old('name', auth()->user()->name) }}">
        <label for="phone">{{ __('Phone · 01XXXXXXXXX or international with +') }}</label>
        <input class="form-control mb-3" id="phone" name="phone" autocomplete="tel" type="tel" required value="{{ old('phone', auth()->user()->phone) }}">
        <label><input type="checkbox" name="terms" required> {{ __('I agree to pay the displayed total at the hotel.') }}</label>
        <div class="mt-4"><button class="btn btn-primary">{{ __('Confirm booking') }}</button></div>
    </form>
</main>
@endsection
