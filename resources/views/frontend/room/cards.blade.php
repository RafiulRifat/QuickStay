<div class="grid">
@forelse ($rooms as $item)
    <a class="tile" href="{{ url('/room/details/'.$item->id).(is_string(request('coupon'))?'?coupon='.urlencode(request('coupon')):'') }}">
        @if($item->image)<figure><img src="{{ asset('upload/roomimg/'.$item->image) }}" loading="lazy" alt="{{ $item->type?->name }}"></figure>@endif
        <h3>{{ $item->type?->name }}</h3>
        <p>{{ $item->total_adult }} {{ __('adults per room') }} · {{ $item->bed_style }}</p>
        <div class="spread"><strong>BDT {{ number_format($item->price,2) }} / {{ __('night(s)') }}</strong><span>↗</span></div>
    </a>
@empty
    <p>{{ __('No rooms available for these dates.') }}</p>
@endforelse
</div>
