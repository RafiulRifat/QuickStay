@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ __('Available rooms') }}</h1>
    <p>{{ $stay->data['check_in'] }} – {{ $stay->data['check_out'] }} · {{ count($stay->dates) }} {{ __('night(s)') }} · {{ $stay->data['persion'] }} {{ __('guest(s)') }}</p>
    @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
    <div class="row">
    @forelse ($rooms as $room)
        <article class="col-lg-4 col-md-6 mb-4">
            <div class="card h-100">
                @if($room->image)<img src="{{ asset('upload/roomimg/'.$room->image) }}" loading="lazy" class="card-img-top" style="aspect-ratio: 16/10; object-fit: cover" alt="{{ $room->type?->name }}">@endif
                <div class="card-body">
                    <h2>{{ $room->type?->name }}</h2>
                    <p>{{ $room->bed_style }} · {{ $room->total_adult }} {{ __('adults per room') }}</p>
                    <p>{{ $room->short_desc }}</p>
                    <strong>BDT {{ number_format($stay->price($room)/100, 2) }} {{ __('for the stay') }}</strong>
                    <p><a href="{{ route('search_room_details', ['id' => $room->id] + $stay->data) }}">{{ __('View details') }}</a></p>
                    @auth
                    <form action="{{ route('user_booking_store') }}" method="post">
                        @csrf
                        @foreach ($stay->data as $field => $value)<input type="hidden" name="{{ $field }}" value="{{ $value }}">@endforeach
                        <input type="hidden" name="room_id" value="{{ $room->id }}">
                        <button class="btn btn-primary">{{ __('Review booking') }}</button>
                    </form>
                    @else
                    <a class="btn btn-primary" href="{{ route('search_room_details',['id'=>$room->id]+$stay->data) }}">{{ __('Sign in to book') }}</a>
                    @endauth
                </div>
            </div>
        </article>
    @empty
        <p>{{ __('No rooms available for these dates.') }}</p>
    @endforelse
    </div>
    <a href="/">{{ __('Change dates') }}</a>
</main>
@endsection
