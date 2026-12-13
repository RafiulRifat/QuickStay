@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ $roomdetails->type?->name }}</h1>
    <div class="row g-4">
        <article class="col-lg-7">
            @if($roomdetails->image)<img class="img-fluid rounded" src="{{ asset('upload/roomimg/'.$roomdetails->image) }}" alt="{{ $roomdetails->type?->name }}">@endif
            <p class="mt-3">{{ strip_tags($roomdetails->description ?? $roomdetails->short_desc ?? '') }}</p>
            <p>{{ $roomdetails->total_adult }} {{ __('adults per room') }} · {{ $roomdetails->bed_style }} · {{ $roomdetails->view }}</p>
            <ul>@foreach($facility as $fac)<li>{{ $fac->facility_name }}</li>@endforeach</ul>
            @foreach($multiImage as $image)<img loading="lazy" class="img-fluid rounded my-1" src="{{ asset('upload/roomimg/multi_img/'.$image->multi_img) }}" alt="{{ $roomdetails->type?->name }}">@endforeach
        </article>
        <aside class="col-lg-5">
            <div class="border rounded p-4">
                <h2>BDT {{ number_format($roomdetails->price,2) }} / {{ __('night(s)') }}</h2>
                @foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
                @auth
                <form method="post" action="{{ route('user_booking_store') }}">
                    @csrf
                    <input type="hidden" name="room_id" value="{{ $roomdetails->id }}">
                    @foreach(['check_in'=>'Arrival','check_out'=>'Departure','persion'=>'Guests','number_of_rooms'=>'Rooms'] as $key=>$label)
                        <label for="{{ $key }}">{{ __($label) }}</label>
                        @if(str_starts_with($key,'check_'))
                            <input class="form-control mb-3" type="date" id="{{ $key }}" name="{{ $key }}" required value="{{ old($key,request($key)) }}">
                        @else
                            <input class="form-control mb-3" type="number" min="1" id="{{ $key }}" name="{{ $key }}" required value="{{ (int)old($key,request($key,1)) }}">
                        @endif
                    @endforeach
                    <button class="btn btn-primary">{{ __('Review booking') }}</button>
                </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary">{{ __('Sign in to book') }}</a>
                @endauth
            </div>
        </aside>
    </div>
</main>
@endsection
