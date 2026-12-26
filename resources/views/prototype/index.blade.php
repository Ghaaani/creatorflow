@extends('layouts.base')
@section('title', 'Prototype index')
@section('body')
<main id="main" class="container py-5" style="max-width:900px">
    <x-logo />
    <h1 class="h3 mt-4">Phase 2 — screen index</h1>
    <p class="text-muted">Static prototype screens. Switch interface language with the links on each row.</p>
    <div class="cf-card">
        <table class="table cf-table">
            <thead><tr><th>Screen</th><th>Route</th><th>AR</th><th>FR</th><th>EN</th></tr></thead>
            <tbody>
            @foreach(collect(Route::getRoutes())->filter(fn ($r) => in_array('GET', $r->methods()) && $r->getName() && ! str_contains($r->uri(), '{') && ! str_starts_with($r->getName(), 'storage') && $r->getName() !== 'prototype.index') as $r)
                <tr><td class="fw-semibold">{{ $r->getName() }}</td><td><code>/{{ ltrim($r->uri(), '/') }}</code></td>
                @foreach(['ar', 'fr', 'en'] as $l)<td><a href="{{ url($r->uri()) }}?lang={{ $l }}">{{ strtoupper($l) }}</a></td>@endforeach</tr>
            @endforeach
            </tbody>
        </table>
    </div>
</main>
@endsection
