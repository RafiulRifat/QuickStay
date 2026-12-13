<section class="wrap section">
    <span class="kicker">{{ __('Stay with us') }}</span>
    <div class="spread"><h2>{{ __('Rooms & suites') }}</h2><a href="/rooms">{{ __('Compare rooms') }} →</a></div>
    @include('frontend.room.cards', ['rooms'=>App\Models\Room::with('type')->where('status',1)->whereNotNull('price')->orderBy('id')->limit(3)->get()])
</section>
