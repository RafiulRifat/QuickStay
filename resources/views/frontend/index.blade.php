@extends('frontend.main_master')
@section('main')
<main>
<section class="hero">
    <img src="/grand/terrace.jpg" alt="Illustration of a rooftop pool overlooking Dhaka" fetchpriority="high">
    <div class="wrap">
        <span class="kicker">Gulshan · Dhaka, Bangladesh</span>
        <h1>{{ __('Above the city.') }}<br><em>{{ __('At home in Dhaka.') }}</em></h1>
        <a href="/rooms">{{ __('Explore rooms & suites') }} &nbsp; ↗</a>
    </div>
</section>
<form id="book" oninput="if(event.target.name==='check_in' && this.check_in.value){const next=new Date(this.check_in.valueAsNumber+86400000).toISOString().slice(0,10);this.check_out.min=next;if(this.check_out.value<next)this.check_out.value=next}" class="wrap searchbar" action="{{ route('booking.search') }}">
    @foreach(['check_in'=>'Arrival','check_out'=>'Departure'] as $key=>$label)
        <label><span class="tag">{{ __($label) }}</span>
            <input type="date" name="{{ $key }}" min="{{ now('Asia/Dhaka')->toDateString() }}" value="{{ now('Asia/Dhaka')->addDays($loop->index)->toDateString() }}" required>
        </label>
    @endforeach
    @foreach(['persion'=>'Adults','children'=>'Children','number_of_rooms'=>'Rooms'] as $key=>$label)
        <label><span class="tag">{{ __($label) }}</span>
            <input type="number" name="{{ $key }}" min="{{ $key==='children'?0:1 }}" max="{{ $key==='number_of_rooms'?10:($key==='children'?20:40) }}" value="{{ $key==='persion'?2:($key==='children'?0:1) }}" required>
        </label>
    @endforeach
    <button class="action">{{ __('Find rooms') }} <span aria-hidden="true">→</span></button>
</form>
<p class="wrap muted mt-3 text-center"><small>{{ __('Fictional hotel demo. Use sample details only. No real reservations or charges.') }}</small></p>
@include('frontend.home.room_area')
<section id="offers" class="wrap panel">
    <span class="kicker">{{ __('Offers') }}</span>
    <h2>{{ app()->getLocale()==='bn'?\App\Services\Hotel::setting('offer_bn','ঢাকায় অবকাশ'):\App\Services\Hotel::setting('offer','Dhaka city break') }}</h2>
    <ul>
        @foreach(['Weekend · 12% off Friday or Saturday arrivals','Business stay · 15% off five nights or more','Pohela Boishakh · 14% off arrivals on 14 April'] as $offer)
            <li>{{ __($offer) }}</li>
        @endforeach
    </ul>
    <p>{{ __('Save on accommodation with a flexible or breakfast rate.') }}</p>
    <a class="action" href="/rooms?coupon={{ \App\Services\Hotel::setting('coupon','DHAKA10') }}">{{ \App\Services\Hotel::setting('coupon','DHAKA10') }} · {{ \App\Services\Hotel::setting('coupon_percent',10) }}% →</a>
</section>
<section class="band section"><div class="wrap">
    <span class="kicker">QuickStay Grand Dhaka</span><h2>{{ __('Life at the Grand') }}</h2>
    <div class="grid">
    @foreach(['dining'=>['Dining','restaurant/breakfast-img1.jpg','Bengali breakfasts and rooftop dinners.'],'wellness'=>['Wellness','specialty/specialty-img3.jpg','Spa rituals, fitness and a rooftop pool.'],'events'=>['Events','blog/blog-img2.jpg','Intimate meetings and wedding celebrations.']] as $id=>$item)
        <article id="{{ $id }}" class="tile"><img src="/frontend/assets/img/{{ $item[1] }}" alt="" loading="lazy">
            <h3><a href="/services/{{ $id }}">{{ __($item[0]) }} ↗</a></h3><p>{{ __($item[2]) }}</p>
        </article>
    @endforeach
    </div>
</div></section>
<section class="wrap section" id="gallery">
    <span class="kicker">{{ __('Gallery') }}</span><h2>{{ __('A closer look') }}</h2>
    <div class="grid">
        @foreach(['room/room-style-img4.jpg','restaurant/breakfast-img4.jpg','blog/blog-item-img3.jpg'] as $photo)
            <a class="tile" href="/frontend/assets/img/{{ $photo }}"><figure><img loading="lazy" src="/frontend/assets/img/{{ $photo }}" alt="{{ __('Gallery') }} {{ $loop->iteration }}"></figure></a>
        @endforeach
    </div>
</section>
<section class="wrap mb-5">
    <span class="kicker">{{ __('Guest book') }}</span>
    <h2>{{ __('Verified stays') }}</h2>
    <div class="grid">
    @forelse(DB::table('stay_reviews')->where('published',true)->latest('id')->limit(3)->get() as $review)
        <blockquote class="panel"><span class="kicker">{{ $review->stars }} / 5</span>{{ $review->comment }}</blockquote>
    @empty<p>{{ __('Reviews appear after a completed stay and moderation.') }}</p>@endforelse
    </div>
</section>
@include('frontend.home.room_area_two')
@include('frontend.home.team')
<section class="wrap">
    <h2>{{ __('Explore Dhaka') }}</h2>
    <p>{{ __('From the airport, follow Airport Road towards Banani and Gulshan. Allow extra time in traffic.') }}</p>
    <div class="spread mb-5">
    @foreach(['Gulshan Lake Park','Hatirjheel','Lalbagh Fort','Ahsan Manzil'] as $spot)
        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($spot.' Dhaka') }}">{{ $spot }} ↗</a>
    @endforeach
    </div>
    <h2>{{ __('Booking information') }}</h2>
    <p>{{ __('No payment is taken online. Your room is reserved only after confirmation.') }}</p>
    <p>{{ __('Flexible and breakfast rates can be cancelled before arrival day. Advance rates cannot be cancelled.') }}</p>
</section>
</main>
@endsection
