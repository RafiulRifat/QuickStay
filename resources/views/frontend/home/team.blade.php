@php($members = App\Models\Team::latest()->get())
@if($members->isNotEmpty())
<section class="container py-4">
    <h2>{{ __('Our team') }}</h2>
    <div class="row g-3">
        @foreach ($members as $member)
            <article class="col-sm-6 col-lg-3">
                <img src="{{ asset($member->image) }}" class="img-fluid rounded" loading="lazy" alt="{{ $member->name }}">
                <h3>{{ $member->name }}</h3>
                <p>{{ $member->position }}</p>
                @if(str_starts_with((string)$member->facebook,'https://'))
                    <a href="{{ $member->facebook }}" rel="noopener noreferrer">Facebook</a>
                @endif
            </article>
        @endforeach
    </div>
</section>
@endif
