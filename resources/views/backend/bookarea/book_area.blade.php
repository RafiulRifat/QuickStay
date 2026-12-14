@extends('frontend.main_master')
@section('main')
<main class="wrap section">
    <a href="/operations">← Operations</a>
    <h1>Homepage feature</h1>
    <form class="panel" method="post" action="{{ route('book.area.update') }}" enctype="multipart/form-data">@csrf
        @foreach(['short_title','main_title','short_desc','link_url'] as $field)
            <label>{{ str_replace('_',' ',$field) }}<input name="{{ $field }}" required value="{{ old($field,$book->$field) }}"></label>
        @endforeach
        @unless(env('VERCEL'))<label>Image<input type="file" name="image"></label>@endunless
        <button class="action">Publish</button>
    </form>
</main>
@endsection
