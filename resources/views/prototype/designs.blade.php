@extends('layouts.base')
@section('title', 'Design templates')
@section('body')
<main id="main" class="container py-5">
    <h1 class="h3 mb-4">Design templates — all categories</h1>
    @foreach(\App\Support\Demo\DemoData::setKeys() as $key)
        <h2 class="h5 mt-5 mb-3">{{ $key }}</h2>
        <div class="row g-4">
            @foreach(\App\Support\Demo\DesignPost::set($key) as $post)
                <div class="col-4"><div class="cf-post-frame"><x-design :post="$post" /></div>
                <div class="small text-muted mt-2">{{ $post['layout'] }} · {{ $post['direction'] }}</div></div>
            @endforeach
        </div>
    @endforeach
</main>
@endsection
