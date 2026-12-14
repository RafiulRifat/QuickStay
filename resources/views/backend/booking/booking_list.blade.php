@extends('frontend.main_master')
@section('main')
<main class="wrap section">
    <div class="spread"><h1>{{ __('Reservations') }}</h1><a href="/operations">{{ __('Operations') }}</a>
        @if(\App\Services\Hotel::can('reception'))<a class="action" href="/rooms">{{ __('Walk-in or phone booking') }}</a>@endif
    </div>
    <form class="panel spread" method="get">
        <label>{{ __('Reference or name') }}<input name="q" value="{{ request('q') }}"></label>
        <label>{{ __('Stay date') }}<input type="date" name="date" value="{{ request('date') }}"></label>
        <button class="action">{{ __('Search') }}</button>
    </form>
    @forelse($allData as $booking)
        <article class="panel">
            <span class="kicker">{{ __($booking->stay_status ?? 'Legacy') }} · {{ $booking->channel }} · {{ $booking->code }}</span>
            <h3>{{ $booking->name }} · {{ $booking->check_in }} – {{ $booking->check_out }}</h3>
            <p>{{ $booking->phone }} · {{ __('Rooms') }} {{ DB::table('room_numbers')->whereIn('id',$booking->assign_rooms->pluck('room_number_id'))->pluck('room_no')->join(', ') }}</p>
            <p>{{ $booking->requests }}</p>
            @foreach(json_decode($booking->package??'{}',true)['extras']??[] as $extra)<span>{{ __($extra) }} · </span>@endforeach
            <p>BDT {{ number_format(($booking->total_paisa??$booking->total_price*100)/100,2) }} · {{ __($booking->payment_status??'Legacy') }}</p>
            @if($booking->reference)
                @php($day = now('Asia/Dhaka')->toDateString())
                <form method="post" action="{{ route('desk.update',$booking->reference) }}" onsubmit="return confirm('Confirm this desk action?')">
                    @csrf
                    @if($booking->stay_status==='confirmed' && \App\Services\Hotel::can('reception'))
                        @if($booking->check_in <= $day && $booking->check_out > $day)
                            <button class="action" name="action" value="arrive">{{ __('Check in') }}</button>
                        @endif
                        @if($booking->check_in < $day)<button class="action" name="action" value="no_show">{{ __('No show') }}</button>@endif
                        @if((json_decode($booking->package??'{}',true)['plan']??'')!=='advance')
                            <button class="btn btn-outline-danger" name="action" value="cancel">{{ __('Cancel booking') }}</button>
                        @endif
                    @elseif($booking->stay_status==='checked_in' && $booking->payment_status==='unpaid')
                        <button class="action" name="action" value="collect">{{ __('Record full cash payment') }}</button>
                    @elseif($booking->stay_status==='checked_in' && \App\Services\Hotel::can('reception'))
                        <button class="action" name="action" value="depart">{{ __('Check out') }}</button>
                    @elseif($booking->stay_status==='checked_out' && $booking->payment_status==='paid' && \App\Services\Hotel::can())
                        <button class="btn btn-outline-danger" name="action" value="refund">{{ __('Record full refund') }}</button>
                    @endif
                </form>
            @endif
        </article>
    @empty<p>{{ __('No reservations yet.') }}</p>@endforelse
    {{ $allData->links() }}
</main>
@endsection
