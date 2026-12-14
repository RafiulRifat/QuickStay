<footer id="visit"><div class="wrap spread">
    <a class="brand" href="/">QuickStay<small>GRAND DHAKA</small></a>
    <span>Gulshan · Dhaka · Bangladesh<br>{{ __('Arrival') }} 14:00 · {{ __('Departure') }} 12:00</span>
    <a href="https://www.google.com/maps/search/?api=1&query=Gulshan+Dhaka+Bangladesh">{{ __('Explore the area') }} ↗</a>
    @auth<a href="/reservations">{{ __('My reservations') }}</a>@else
        @foreach(session('guest_receipts',[]) as $ref)
            <a href="{{ route('receipt',$ref) }}">{{ __('Booking') }} {{ substr($ref,0,8) }}</a>
        @endforeach
    @endauth
    @guest<a href="/register">{{ __('Register') }}</a>@endguest
    @if(preg_match('/^[1-9][0-9]{7,14}$/D',config('services.hotel.whatsapp')??''))
        <a rel="noopener noreferrer" href="https://wa.me/{{ config('services.hotel.whatsapp') }}">WhatsApp</a>
    @endif
</div></footer>
