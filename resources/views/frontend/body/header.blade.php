<header style="background:#123e41;color:white">
    <nav class="container d-flex flex-wrap justify-content-between py-2" aria-label="QuickStay">
        <a class="text-white" href="/">QuickStay</a>
        <div class="d-flex flex-wrap gap-3">
            <a class="text-white" href="{{ request()->fullUrlWithQuery(['lang'=>'en']) }}" lang="en">English</a>
            <a class="text-white" href="{{ request()->fullUrlWithQuery(['lang'=>'bn']) }}" lang="bn">বাংলা</a>
            @auth
                <a class="text-white" href="{{ route('reservations') }}">{{ __('My reservations') }}</a>
                <a class="text-white" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
                <form action="{{ route('logout') }}" method="post">@csrf<button class="text-white bg-transparent border-0">{{ __('Logout') }}</button></form>
            @else
                <a class="text-white" href="{{ route('login') }}">{{ __('Login') }}</a>
                <a class="text-white" href="{{ route('register') }}">{{ __('Register') }}</a>
            @endauth
        </div>
    </nav>
</header>
