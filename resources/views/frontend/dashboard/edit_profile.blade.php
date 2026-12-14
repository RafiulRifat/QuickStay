@extends('frontend.main_master')
@section('main')
<main class="wrap section split">
    @include('frontend.dashboard.user_menu')
    <form method="post" action="{{ route('profile.store') }}" class="panel" enctype="multipart/form-data">
        @csrf
        <h1>{{ __('Profile') }}</h1>
        @foreach(['name'=>'Guest name','email'=>'Email','phone'=>'Phone','address'=>'Address'] as $key=>$label)
            <label>{{ __($label) }}<input type="{{ $key==='email'?'email':'text' }}" name="{{ $key }}" @required(in_array($key,['name','email'])) value="{{ old($key,$profileData->$key) }}"></label>
        @endforeach
        @unless(env('VERCEL'))<label>{{ __('Photo') }}<input type="file" accept="image/png,image/jpeg,image/webp" name="photo"></label>@endunless
        <button class="action">{{ __('Update') }}</button>
    </form>
</main>
@endsection
