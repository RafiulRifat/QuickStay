@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ __('Available rooms') }}</h1>
    <p>{{ $stay->data['check_in'] }} – {{ $stay->data['check_out'] }} · {{ count($stay->dates) }} {{ __('night(s)') }} · {{ $stay->data['persion'] }} {{ __('guest(s)') }}</p>
    <p>{{ $stay->data['children'] }} {{ __('Children') }} · {{ $stay->data['number_of_rooms'] }} {{ __('room(s)') }}</p>
    <form class="panel spread mb-4" action="/bookings">
        @foreach($stay->data as $field=>$value)<input type="hidden" name="{{ $field }}" value="{{ $value }}">@endforeach
        <label>{{ __('Maximum stay price') }} · BDT<input name="budget" type="number" min="1" value="{{ request('budget') }}"></label>
        <label>{{ __('Amenity') }}<select name="amenity"><option value="">{{ __('Any') }}</option>
            @foreach(\App\Models\Facility::distinct()->pluck('facility_name') as $name)
                <option @selected(request('amenity')===$name)>{{ $name }}</option>
            @endforeach
        </select></label>
        <button class="action">{{ __('Filter') }}</button>
    </form>
    <div class="row">
    @forelse ($rooms as $room)
        <article class="col-lg-4 col-md-6 mb-4">
            <div class="card h-100">
                @if($room->image)<img src="{{ $room->photo_url }}" loading="lazy" class="card-img-top" style="aspect-ratio: 16/10; object-fit: cover" alt="{{ $room->type?->name }}">@endif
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
                    <a class="btn btn-primary" href="{{ route('search_room_details',['id'=>$room->id]+$stay->data) }}">{{ __('Review booking') }}</a>
                    @endauth
                </div>
            </div>
        </article>
    @empty
        <p>{{ __('No rooms available for these dates.') }}</p>
        @foreach([1,7] as $offset)
            <a href="{{ route('booking.search',['check_in'=>\Carbon\Carbon::parse($stay->data['check_in'])->addDays($offset)->toDateString(),'check_out'=>\Carbon\Carbon::parse($stay->data['check_out'])->addDays($offset)->toDateString()]+$stay->data) }}">{{ __('Try later dates') }} +{{ $offset }}</a>
        @endforeach
    @endforelse
    </div>
    <a href="/">{{ __('Change dates') }}</a>
</main>
@endsection
