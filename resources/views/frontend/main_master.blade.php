<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0b1f33">
    <link rel="icon" href="/grand/hotel.svg" type="image/svg+xml">
    <link rel="manifest" href="/grand/site.webmanifest">
    <title>QuickStay Grand Dhaka · Hotel demo</title>
    <link rel="stylesheet" href="/frontend/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/grand/theme.css">
</head>
<body>
    @include('frontend.body.header')
    @if(!request()->is('/'))
        <div class="notice">{{ __('Fictional hotel demo. Use sample details only. No real reservations or charges.') }}</div>
    @endif
    @if(session('message'))<div role="status" class="container alert alert-info">{{ session('message') }}</div>@endif
    @if($errors->any())
        <div role="alert" class="container alert alert-danger">
            @foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach
        </div>
    @endif
    @yield('main')
    @include('frontend.body.footer')
    <dialog id="gallery-view"><img alt=""><div class="spread">
        <button class="action" data-step="-1" aria-label="{{ __('Earlier') }}">←</button>
        <button class="action" data-close>{{ __('Close') }}</button>
        <button class="action" data-step="1" aria-label="{{ __('Later') }}">→</button>
    </div></dialog>
    <script src="/grand/guest.js" defer></script>
</body>
</html>
