@php($feature = \App\Models\BookArea::find(1))
@if($feature)
<section class="wrap panel">
    <span class="kicker">{{ $feature->short_title }}</span>
    <h2>{{ $feature->main_title }}</h2>
    <p>{{ $feature->short_desc }}</p>
    @if($feature->image)<img class="photo" loading="lazy" src="{{ asset(str_replace('public/','storage/',$feature->image)) }}" alt="">@endif
    @if(str_starts_with($feature->link_url??'','https://'))<a href="{{ $feature->link_url }}">{{ __('Explore') }} →</a>@endif
</section>
@endif
