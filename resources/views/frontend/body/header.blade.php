<header><div class="wrap">
    <a class="brand" href="/">QuickStay<small>GRAND DHAKA</small></a>
    <nav id="hotel-menu" aria-label="Hotel">
        <a href="/rooms">{{ __('Rooms & suites') }}</a>
        <a href="/services/dining">{{ __('Dining') }}</a>
        <a href="/services/wellness">{{ __('Wellness') }}</a>
        <a href="/services/events">{{ __('Events') }}</a>
        <a href="/#offers">{{ __('Offers') }}</a>
        <a href="/#gallery">{{ __('Gallery') }}</a>
        <a href="/services/concierge">{{ __('Concierge') }}</a>
        <a href="/#visit">{{ __('Visit') }}</a>
    </nav>
    <div class="actions">
        <button id="menu-button" type="button" aria-controls="hotel-menu" aria-expanded="false">{{ __('Menu') }} ☰</button>
        <a href="{{ request()->fullUrlWithQuery(['lang'=>app()->getLocale()==='bn'?'en':'bn']) }}">{{ app()->getLocale()==='bn'?'EN':'বাংলা' }}</a>
        @auth
        <a href="/dashboard">{{ __('Dashboard') }}</a>
        <form action="/logout" method="post">@csrf<button>{{ __('Logout') }}</button></form>
        @else
        <a href="/login">{{ __('Login') }}</a>
        @endauth
        <a class="action" href="/#book">{{ __('Book now') }}</a>
    </div>
</div></header>
