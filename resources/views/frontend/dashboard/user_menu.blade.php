<div class="panel">
    <span class="kicker">{{ __('Dashboard') }}</span>
    <h3>{{ auth()->user()->name }}</h3>
    @foreach(['/dashboard'=>'Overview','/reservations'=>'My reservations','/services/concierge'=>'Concierge','/profile'=>'Profile','/user/change/password'=>'Change password'] as $url=>$text)
        <p><a href="{{ $url }}">{{ __($text) }}</a></p>
    @endforeach
</div>
