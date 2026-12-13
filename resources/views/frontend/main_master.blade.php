<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0b1f33">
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
</body>
</html>
