@extends('frontend.main_master')
@section('main')
<main class="container py-5">
    <h1>{{ __('Rooms') }}</h1>
    @include('frontend.room.cards')
</main>
@endsection
