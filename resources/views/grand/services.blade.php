@extends('frontend.main_master')
@section('main')
<main class="wrap section">
    <span class="kicker">QuickStay Grand Dhaka · {{ __('Local time in Dhaka') }}</span>
    <h1>{{ __(ucfirst($service)) }}</h1>
    <div class="spread mb-4">
        @foreach(['dining','wellness','events','concierge'] as $category)
            <a href="/services/{{ $category }}?day={{ $day }}">{{ __(ucfirst($category)) }}</a>
        @endforeach
    </div>
    <form class="panel" method="get">
        <label>{{ __('Choose a date') }}<input type="date" name="day" required min="{{ now('Asia/Dhaka')->toDateString() }}" value="{{ $day }}"></label>
        <button class="action">{{ __('Check availability') }}</button>
    </form>
    <p>{{ __('Estimates only. Requests need hotel approval. Pay at the venue.') }}</p>
    <div class="grid">
    @foreach($menu as $title=>[$price,$slots,$limit])
        <article class="panel">
            @if($service==='dining')
                <img loading="lazy" class="photo mb-3" src="/frontend/assets/img/restaurant/{{ ['breakfast-img1','lunch-img2','dinner-img3','drink-img2','dinner-img1','breakfast-img3'][$loop->index] }}.jpg" alt="">
            @endif
            <h3>{{ __($title) }}</h3>
            <p>{{ __('Capacity') }} {{ $limit }} · BDT {{ number_format($price) }} / {{ __('person') }}</p>
            <form method="post" action="/services/{{ $service }}" oninput="this.estimate.value='BDT '+(this.party.value * {{ $price }}).toLocaleString()">
                @csrf
                <input type="hidden" name="day" value="{{ $day }}">
                <input type="hidden" name="selection" value="{{ $title }}">
                <label>{{ $day }}<select name="slot" required>
                @foreach($slots as $slot)
                    @php($used = $taken->get($title.$slot,collect())->sum('party'))
                    @php($remaining = ($used && $service==='events') || ($day.' '.$slot <= now('Asia/Dhaka')->format('Y-m-d H:i')) ? 0 : $limit-$used)
                    <option value="{{ $slot }}" @disabled($remaining<=0)>{{ $slot }} · {{ $remaining }} {{ __('available') }}</option>
                @endforeach
                </select></label>
                <label>{{ __('Guests') }}<input type="number" min="1" max="{{ $limit }}" required name="party" value="1"></label>
                @auth
                @if(str_starts_with($title,'Room '))
                    <label>{{ __('Stay') }}<select name="booking_id" required>
                    <option value="">{{ __('Choose a matching stay') }}</option>
                    @foreach($stays as $stay)
                        @if(!str_starts_with($title,'Room service') || $stay->stay_status==='checked_in')
                            <option value="{{ $stay->id }}">{{ $stay->check_in }} · {{ substr($stay->reference,0,8) }}</option>
                        @endif
                    @endforeach
                    </select></label>
                @endif
                <label>{{ $service==='events'?__('Seating and catering requests'):__('Preferences or occasion') }}<textarea name="note" maxlength="500"></textarea></label>
                @endauth
                <p>{{ __('Estimate') }} · <output name="estimate">BDT {{ number_format($price) }}</output></p>
                @auth<button class="action">{{ __('Send request') }}</button>
                @else<a class="action" href="/login">{{ __('Sign in to book') }}</a>@endauth
            </form>
        </article>
    @endforeach
    </div>
</main>
@endsection
