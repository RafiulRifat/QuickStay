@php($payments = DB::table('stay_payments')->where('booking_id',$booking->id)->orderBy('id')->get())
@php($balance = $booking->total_paisa - $payments->whereIn('state',['simulated','reversed'])->sum('paisa'))
@if($payments->count() || $booking->stay_status==='confirmed')
<section class="panel">
    <h3>{{ __('Payment history') }}</h3>
    <p><strong>SIMULATED PAYMENT — NO MONEY MOVES<br>পরীক্ষামূলক পেমেন্ট — কোনো টাকা কাটা হবে না</strong></p>
    @foreach($payments as $payment)
        <p>{{ $payment->method }} · {{ __($payment->state) }} · BDT {{ number_format($payment->paisa/100,2) }}<br><small>{{ $payment->reference }} · {{ $payment->created_at }}</small></p>
    @endforeach
    @if($booking->stay_status==='confirmed')
        <p>{{ __('Demo balance') }} · BDT {{ number_format($balance/100,2) }}</p>
        <p>{{ __('This simulation never changes the amount due at the hotel.') }}</p>
        @if($balance>0)
        <form action="/reservations/{{ $booking->reference }}/simulate" method="post">
            @csrf
            <input type="hidden" name="reference" value="{{ \Illuminate\Support\Str::uuid() }}">
            <label>{{ __('Demo method') }}<select name="method">@foreach(['bKash','Nagad','Rocket','Visa','Mastercard','bank'] as $method)<option>{{ $method }}</option>@endforeach</select></label>
            <label>{{ __('Amount') }}<select name="portion">
                <option value="balance">{{ __('Remaining balance') }}</option>
                @if($balance==$booking->total_paisa)<option value="half">{{ __('50% deposit') }}</option>@endif
            </select></label>
            <label>{{ __('Scenario') }}<select name="result">@foreach(['success','failure','timeout'] as $result)<option value="{{ $result }}">{{ __($result) }}</option>@endforeach</select></label>
            <button class="action">{{ __('Run simulation') }}</button>
        </form>
        @endif
    @endif
</section>
@endif
