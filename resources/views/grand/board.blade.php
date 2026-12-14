@extends('frontend.main_master')
@section('main')
<main class="wrap py-5">
    <span class="kicker">Grand Dhaka · {{ $today }}</span>
    <div class="spread"><h1>{{ __('Operations') }}</h1>
    @if($desk)<a class="action" href="/booking/list">{{ __('Reservations') }} →</a>@endif</div>
    @if(auth()->user()->role==='admin')
        <div class="spread mb-4"><a href="/room/type/list">Inventory</a><a href="/all/team">Team</a><a href="/book/area">Homepage</a><a href="/admin/profile">Admin profile</a></div>
    @endif
    <div class="grid mb-4">
    @foreach($metrics as $label=>$metric)
        <div class="stat"><span class="tag">{{ __($label) }}</span><strong>{{ $metric }}</strong></div>
    @endforeach
    </div>
    @if($units->count())
        <h2>{{ __('Room board') }}</h2>
        <div class="grid mb-5">
        @foreach($units as $unit)
            <div class="stat unit-{{ $unit->state }}">
                <h3>{{ $unit->room_no }}</h3><span class="tag">{{ __($unit->state) }}</span>
                @if($unit->state!=='occupied' && \App\Services\Hotel::can('housekeeping','maintenance') && ($unit->condition!=='maintenance'||\App\Services\Hotel::can('maintenance')))
                    <form action="/operations/rooms/{{ $unit->id }}" method="post">@csrf
                        <select name="condition" aria-label="{{ $unit->room_no }}">
                        @foreach(\App\Http\Controllers\OperationsController::CONDITIONS as $state)
                            @if($state!=='maintenance'||\App\Services\Hotel::can('maintenance'))
                            <option value="{{ $state }}" @selected($state===$unit->condition)>{{ __($state) }}</option>
                            @endif
                        @endforeach
                        </select>
                        <button class="action">{{ __('Update') }}</button>
                    </form>
                @endif
            </div>
        @endforeach
        </div>
    @endif
    @if($desk)
        <section class="panel">
        <h2>{{ __('Cash collections') }} · BDT</h2>
        <p>{{ __('Rolling periods ending today in Dhaka. Simulations excluded.') }}</p>
        <div class="sheet"><table><thead><tr>@foreach(['Days','Cash','Refunds','Net'] as $label)<th>{{ __($label) }}</th>@endforeach</tr></thead>
        <tbody>@foreach($sales as $row)<tr>@foreach($row as $value)<td>{{ number_format($value,$loop->first?0:2) }}</td>@endforeach</tr>@endforeach</tbody></table></div>
        @if(\App\Services\Hotel::can('accounts'))<a href="/operations/cash.csv">{{ __('Export CSV') }}</a>@endif
        <button onclick="window.print()" class="action no-print">{{ __('Print or save PDF') }}</button>
        </section>
    @endif
    @if($services)
        <h2>{{ __('Service requests') }}</h2>
        @forelse($orders as $order)
            <article class="panel">
            <span class="kicker">#{{ $order->id }} · {{ __($order->state) }}</span>
            <h3>{{ __($order->selection) }}</h3>
            <p>{{ $order->day }} · {{ $order->slot }} · {{ $order->party }} {{ __('Guests') }} · BDT {{ number_format($order->amount/100,2) }}</p>
            <p>{{ $order->note }}</p><strong>{{ $order->reply }}</strong>
            @if(in_array($order->state,['requested','approved']))
                <form method="post" action="/orders/{{ $order->id }}">@csrf
                <label>{{ __('Reply to guest') }}<input name="reply" maxlength="500" value="{{ $order->reply }}"></label>
                @foreach($order->state==='requested'?['approved','declined']:['completed'] as $state)
                    <button class="action" name="state" value="{{ $state }}">{{ __($state) }}</button>
                @endforeach
                </form>
            @endif
            </article>
        @empty<p>{{ __('No service requests yet.') }}</p>@endforelse
        {{ $orders->links() }}
    @endif
    @if($manager)
    <details class="panel"><summary>Rate policy & homepage offer</summary>
        <form method="post" action="/operations/rates" onsubmit="return confirm('Publish these terms for new quotes?')">@csrf
            <div class="grid">
            @foreach(['season_start'=>now()->toDateString(),'season_end'=>now()->addMonth()->toDateString(),'season_percent'=>0,'service_percent'=>0,'vat_percent'=>0,'coupon'=>'DHAKA10','coupon_percent'=>10,'offer'=>'Dhaka city break','offer_bn'=>'ঢাকায় অবকাশ'] as $key=>$default)
                <label>{{ str_replace('_',' ',$key) }}<input type="{{ in_array($key,['season_start','season_end'])?'date':'text' }}" required name="{{ $key }}" value="{{ old($key,\App\Services\Hotel::setting($key,$default)) }}"></label>
            @endforeach
            </div>
            <button class="action">Publish</button>
        </form>
    </details>
    <details class="panel"><summary>Review moderation</summary>
        @foreach($reviews as $review)
        <form action="/operations/reviews/{{ $review->id }}" method="post">@csrf
            <p>{{ $review->stars }}/5 · {{ $review->comment }}</p>
            <button class="action" name="published" value="{{ $review->published?0:1 }}">{{ $review->published?'Hide':'Publish' }}</button>
        </form>
        @endforeach
        {{ $reviews->links() }}
    </details>
    @if(auth()->user()->role==='admin')
        <details class="panel"><summary>Staff access</summary>
        <form method="post" action="/operations/access">@csrf
            <label>Existing account email<input type="email" name="email" required></label>
            <label>Access<select name="department"><option value="">Guest only</option>
            @foreach(\App\Http\Controllers\OperationsController::ROLES as $role)<option>{{ $role }}</option>@endforeach
            </select></label><button class="action">Update access</button>
        </form></details>
    @endif
    <details class="panel"><summary>Recent staff activity</summary>
        @foreach($logs as $log)<p>{{ $log->created_at }} · #{{ $log->actor }} · {{ $log->event }} · {{ $log->record }}</p>@endforeach
    </details>
    @endif
</main>
@endsection
