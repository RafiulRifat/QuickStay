@extends('frontend.main_master')
@section('main')
<section style="background:linear-gradient(90deg,rgba(8,38,42,.86),rgba(8,38,42,.38)),url('{{ asset('frontend/assets/img/room/room-img1.jpg') }}') center/cover;padding:clamp(3rem,8vw,7rem) 0">
    <div class="container">
        <h1 class="text-white mb-4">{{ __('Plan your stay in Bangladesh') }}</h1>
        <form action="{{ route('booking.search') }}" class="bg-white rounded p-4">
            @foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
            <div class="row g-3 align-items-end">
                @foreach(['check_in'=>'Arrival','check_out'=>'Departure'] as $field=>$label)
                    <div class="col-md-3">
                        <label for="{{ $field }}">{{ __($label) }}</label>
                        <input type="date" class="form-control" id="{{ $field }}" name="{{ $field }}" min="{{ now('Asia/Dhaka')->toDateString() }}" required>
                    </div>
                @endforeach
                @foreach(['persion'=>'Guests','number_of_rooms'=>'Rooms'] as $field=>$label)
                    <div class="col-6 col-md-2">
                        <label for="{{ $field }}">{{ __($label) }}</label>
                        <input class="form-control" id="{{ $field }}" type="number" name="{{ $field }}" min="1" max="{{ $field === 'persion' ? 40 : 10 }}" value="1" required>
                    </div>
                @endforeach
                <div class="col-md-2"><button type="submit" class="btn w-100 text-white" style="background:#11645c">{{ __('Find rooms') }}</button></div>
            </div>
        </form>
    </div>
</section>
<!-- Room Area -->
        @include('frontend.home.room_area')
        <!-- Room Area End -->

        <!-- Book Area Two-->
        @include('frontend.home.room_area_two')
        <!-- Book Area Two End -->

        @include('frontend.home.team')
<section class="container py-4">
    <h2>{{ __('Booking information') }}</h2>
    <p>{{ __('No payment is taken online. Your room is reserved only after confirmation.') }}</p>
    <p>{{ __('Free cancellation before the arrival date, Bangladesh time. Contact the hotel for same-day changes.') }}</p>
</section>
@endsection
