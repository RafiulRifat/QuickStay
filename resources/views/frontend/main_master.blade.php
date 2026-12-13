<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>QuickStay · Bangladesh</title>
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/responsive.css') }}">
    <style>
        body{color:#203b3a;line-height:1.6;overflow-wrap:anywhere}
        a{color:#11645c} .btn-primary,.btn-primary:hover{background:#11645c;border-color:#11645c}
        .form-control,.btn{min-height:44px} .card{border-radius:16px}
        :focus-visible{outline:3px solid #d28c2d!important;outline-offset:3px}
        html[lang=bn] *{font-family:system-ui,sans-serif;letter-spacing:normal}
    </style>
</head>
<body>
    @include('frontend.body.header')
    @include('frontend.body.navbar')
    @if(app()->environment('production') && env('VERCEL'))
        <div class="alert alert-warning text-center">Demo · Use fictional information only. No real rooms or payments. · ডেমো, আসল তথ্য দেবেন না।</div>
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
