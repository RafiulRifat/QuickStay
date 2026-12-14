@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">@include('frontend.dashboard.user_menu')</div>
        <div class="col-lg-8">
            @if(\App\Services\Hotel::can(...\App\Http\Controllers\OperationsController::ROLES))
                <a class="action mb-4" href="/operations">{{ __('Operations') }}</a>
            @endif
            <h1>{{ __('My reservations') }}</h1>
            @if(config('services.hotel.confirmations') && config('mail.default')!=='array' && !auth()->user()->hasVerifiedEmail())
                <form action="{{ route('verification.send') }}" method="POST">@csrf
                    <button class="action">{{ __('Verify email for booking confirmations') }}</button>
                    @if(session('status')==='verification-link-sent')<p>{{ __('Check your email.') }}</p>@endif
                </form>
            @endif
            @php($stays = \App\Models\Booking::where('user_id',auth()->id())->whereNotNull('reference'))
            @php($points = (int)floor((clone $stays)->where('stay_status','checked_out')->where('payment_status','paid')->sum('total_paisa')/10000))
            @php($upcoming = (clone $stays)->whereIn('stay_status',['confirmed','checked_in'])->where('check_out','>=',now('Asia/Dhaka')->toDateString())->orderBy('check_in')->first())
            @php($lastStay = (clone $stays)->where('stay_status','checked_out')->latest('check_out')->first())
            @if($lastStay)
                <a href="/room/details/{{ $lastStay->rooms_id }}">{{ __('Explore your previous room category') }} →</a>
            @endif
            @if($upcoming)
                <a class="panel tile" href="{{ route('receipt',$upcoming->reference) }}">
                    <span class="kicker">{{ __('Next stay') }}</span>
                    <h3>{{ $upcoming->check_in }} – {{ $upcoming->check_out }} ↗</h3>
                    BDT {{ number_format($upcoming->total_paisa/100,2) }} · {{ __($upcoming->stay_status) }}
                </a>
            @endif
            <div class="panel">
                <span class="kicker">{{ __('Guest rewards') }} · {{ $points>=1000?'Gold':($points>=250?'Silver':'Classic') }}</span>
                <strong>{{ $points }} {{ __('points') }}</strong>
                <p>{{ __('One demo point per BDT 100 on paid, completed stays. Silver at 250 and Gold at 1,000. No cash value.') }}</p>
            </div>
            <div class="row g-3">
                @foreach(['confirmed', 'cancelled', 'checked_in', 'checked_out'] as $status)
                    <div class="col-6">
                        <div class="border rounded p-3">
                            <strong class="fs-2">{{ $counts[$status] ?? 0 }}</strong>
                            <div>{{ __(str_replace('_', ' ', $status)) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <a class="btn btn-primary mt-4" href="{{ route('reservations') }}">{{ __('View details') }}</a>
            @php($saved = \App\Models\Room::with('type')->whereIn('id',DB::table('saved_rooms')->where('user_id',auth()->id())->select('room_id'))->get())
            <p class="mt-3">{{ __('Open a reservation for invoices and payment history.') }}<br><small>SIMULATED PAYMENT — NO MONEY MOVES / পরীক্ষামূলক পেমেন্ট — কোনো টাকা কাটা হবে না</small></p>
            <h2 class="mt-5">{{ __('Saved rooms') }}</h2>
            @forelse($saved as $room)
                <form method="POST" class="spread mb-2" action="/saved/{{ $room->id }}">@csrf @method('delete')
                    <a href="/room/details/{{ $room->id }}">{{ $room->type?->name }}</a>
                    <button class="btn btn-outline-dark">{{ __('Remove') }}</button>
                </form>
            @empty<p>{{ __('Save a room from its details page.') }}</p>@endforelse
            <h2>{{ __('Service requests') }}</h2>
            @php($orders = DB::table('hotel_orders')->where('user_id',auth()->id())->latest('id')->paginate(10))
            @forelse($orders as $order)
                <article class="panel">
                    <span class="kicker">#{{ $order->id }} · {{ __($order->state) }}</span>
                    <h3>{{ __($order->selection) }}</h3>
                    <p>{{ $order->day }} · {{ $order->slot }} · {{ $order->party }} {{ __('Guests') }} · BDT {{ number_format($order->amount/100,2) }}</p>
                    <p>{{ $order->note }}</p><strong>{{ $order->reply }}</strong>
                    @if($order->state==='requested')
                        <form method="post" action="/orders/{{ $order->id }}">@csrf<button class="action" name="state" value="cancelled">{{ __('Withdraw') }}</button></form>
                    @endif
                </article>
            @empty<p>{{ __('No service requests yet.') }}</p>@endforelse
            {{ $orders->links() }}<button onclick="window.print()" class="action no-print">{{ __('Print or save PDF') }}</button>
        </div>
    </div>
</main>
@endsection
