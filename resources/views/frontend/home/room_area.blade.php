<section class="container py-5">
    <h2 class="mb-4">{{ __('Rooms') }}</h2>
    @include('frontend.room.cards', ['rooms'=>App\Models\Room::with('type')->where('status',1)->whereNotNull('price')->latest()->limit(4)->get()])
</section>
