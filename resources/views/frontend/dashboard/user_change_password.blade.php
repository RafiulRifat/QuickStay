@extends('frontend.main_master')
@section('main')
<main class="wrap section split">
    @include('frontend.dashboard.user_menu')
    <form method="post" action="{{ route('password.change.store') }}" class="panel" enctype="multipart/form-data">
        @csrf
        <h1>{{ __('Change password') }}</h1>
        @foreach(['old_password'=>'Current password','new_password'=>'New password','new_password_confirmation'=>'Confirm password'] as $key=>$label)
            <label>{{ __($label) }}<input type="password" name="{{ $key }}" required autocomplete="{{ $key==='old_password'?'current-password':'new-password' }}"></label>
        @endforeach
        <button class="action">{{ __('Update') }}</button>
    </form>
</main>
@endsection
