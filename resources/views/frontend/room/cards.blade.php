<div class="row g-4">
@forelse ($rooms as $item)
    <div class="col-md-6 col-lg-4">
        <article class="card h-100 shadow-sm border-0 overflow-hidden">
            @if($item->image)
                <img src="{{ asset('upload/roomimg/'.$item->image) }}" loading="lazy" style="width:100%;aspect-ratio:1.6;object-fit:cover" alt="{{ $item->type?->name }}">
            @endif
            <div class="card-body p-4">
                <h3><a href="{{ url('room/details/'.$item->id) }}">{{ $item->type?->name }}</a></h3>
                <p>{{ $item->total_adult }} {{ __('adults per room') }} · {{ $item->bed_style }}</p>
                <strong>BDT {{ number_format($item->price,2) }} / {{ __('night(s)') }}</strong>
                <p class="mt-2 mb-0"><a href="{{ url('room/details/'.$item->id) }}">{{ __('View details') }} →</a></p>
            </div>
        </article>
    </div>
@empty
    <p>{{ __('No rooms available for these dates.') }}</p>
@endforelse
</div>
