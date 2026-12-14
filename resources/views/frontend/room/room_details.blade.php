@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ $roomdetails->type?->name }}</h1>
    <div class="row g-4">
        <article class="col-lg-7">
            @if($roomdetails->image)<img class="img-fluid rounded" src="{{ $roomdetails->photo_url }}" alt="{{ $roomdetails->type?->name }}">@endif
            <p class="mt-3">{{ strip_tags($roomdetails->description ?? $roomdetails->short_desc ?? '') }}</p>
            <p>{{ $roomdetails->total_adult }} {{ __('adults per room') }} · {{ $roomdetails->bed_style }} · {{ __($roomdetails->view ?? '') }} · {{ $roomdetails->size }}</p>
            <ul>@foreach($facility as $fac)<li>{{ __($fac->facility_name) }}</li>@endforeach</ul>
            @if($multiImage->count())
            <div class="grid mb-4">
                @foreach($multiImage as $image)
                <a data-gallery href="{{ \App\Models\Room::photoPath($image->multi_img,true) }}"><img loading="lazy" class="photo" src="{{ \App\Models\Room::photoPath($image->multi_img,true) }}" alt="{{ __('Gallery') }} {{ $loop->iteration }}"></a>
                @endforeach
            </div>
            @endif
            <section class="panel">
                <h3>{{ __('Nightly availability') }}</h3>
                <p>{{ __('Select a date for one night. Adjust your stay before checkout.') }}</p>
                <div class="calendar">
                @foreach($calendar as $date=>$left)
                    @php($day = \Carbon\Carbon::parse($date))
                    @if($left)
                        <a href="{{ route('search_room_details',['id'=>$roomdetails->id,'check_in'=>$date,'check_out'=>$day->copy()->addDay()->toDateString(),'from'=>array_key_first($calendar)]+request()->only('children','persion','number_of_rooms','coupon')) }}#reserve">
                            {{ $day->format('d M') }}<small>{{ $left }} {{ __('available') }}</small>
                        </a>
                    @else<span>{{ $day->format('d M') }}<small>{{ __('Full') }}</small></span>@endif
                @endforeach
                </div>
                <div class="spread mt-3">
                    <a href="{{ request()->fullUrlWithQuery(['from'=>$first->copy()->subDays(14)->toDateString()]) }}">← {{ __('Earlier') }}</a>
                    <a href="{{ request()->fullUrlWithQuery(['from'=>$first->copy()->addDays(14)->toDateString()]) }}">{{ __('Later') }} →</a>
                </div>
            </section>
            @auth
            <form method="post" action="/saved/{{ $roomdetails->id }}">@csrf<button class="action">{{ __('Save room') }}</button></form>
            @endauth
        </article>
        <aside id="reserve" class="col-lg-5">
            <div class="border rounded p-4">
                <h2>BDT {{ number_format($roomdetails->price,2) }} / {{ __('night(s)') }}</h2>
                @foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
                @guest
                    <a href="/login">{{ __('Sign in to book') }}</a>
                    <p>{{ __('Or continue as a guest. Keep this browser session to view your receipt.') }}</p>
                @endguest
                <form method="post" action="{{ route('user_booking_store') }}">
                    @csrf
                    <input type="hidden" name="room_id" value="{{ $roomdetails->id }}">
                    @foreach(['check_in'=>'Arrival','check_out'=>'Departure','persion'=>'Adults','children'=>'Children','number_of_rooms'=>'Rooms'] as $key=>$label)
                        <label for="{{ $key }}">{{ __($label) }}</label>
                        @if(str_starts_with($key,'check_'))
                            <input class="form-control mb-3" type="date" id="{{ $key }}" name="{{ $key }}" required value="{{ old($key,request($key)) }}">
                        @else
                            <input class="form-control mb-3" type="number" min="{{ $key==='children'?0:1 }}" id="{{ $key }}" name="{{ $key }}" required value="{{ (int)old($key,request($key,$key==='children'?0:1)) }}">
                        @endif
                    @endforeach
                    @if(\App\Services\Hotel::can('reception'))
                    <label>Booking channel<select class="form-control" name="channel"><option value="online">Personal</option><option value="walk_in">Walk-in guest</option><option value="phone">Phone guest</option></select></label>
                    @endif
                    <label>{{ __('Rate plan') }}
    <select class="form-control mb-3" name="plan">
        <option value="flexible">{{ __('Flexible · room only') }}</option>
        <option value="breakfast">{{ __('Breakfast · BDT 850 per adult/night') }}</option>
        <option value="weekend">{{ __('Weekend · 12% off Friday or Saturday arrivals') }}</option>
        <option value="extended">{{ __('Business stay · 15% off five nights or more') }}</option>
        <option value="boishakh">{{ __('Pohela Boishakh · 14% off arrivals on 14 April') }}</option>
        <option value="advance">{{ __('Save 10% · non-refundable') }}</option>
    </select>
</label>
<fieldset class="mb-3"><legend class="fs-6">{{ __('Extras per stay unless noted') }}</legend>
@foreach(['Airport pickup'=>'2,200','Extra bed'=>'1,500/night','Early arrival'=>'1,200','Late departure'=>'1,200'] as $name=>$fee)
    <label class="d-block"><input type="checkbox" name="extras[]" value="{{ $name }}"> {{ __($name) }} · BDT {{ $fee }}</label>
@endforeach</fieldset>
<label>{{ __('Promotion code') }} <input name="coupon" class="form-control mb-3" maxlength="32" value="{{ old('coupon',request('coupon')) }}"></label>
                    <button class="btn btn-primary">{{ __('Review booking') }}</button>
                </form>

            </div>
        </aside>
    </div>
</main>
@endsection
