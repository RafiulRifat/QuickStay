<header><div class="wrap">
    <a class="brand" href="/">QuickStay<small>GRAND DHAKA</small></a>
    <nav aria-label="Hotel">
        <a href="/rooms">{{ __('Rooms & suites') }}</a>
        <a href="/#dining">{{ __('Dining') }}</a>
        <a href="/#wellness">{{ __('Wellness') }}</a>
        <a href="/#events">{{ __('Events') }}</a>
        <a href="/#gallery">{{ __('Gallery') }}</a>
        <a href="/#visit">{{ __('Visit') }}</a>
    </nav>
    <div class="actions">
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
