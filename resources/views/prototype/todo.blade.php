@extends('layouts.base')
@section('body')
<main id="main" class="container py-5 text-center">
    <div class="cf-empty"><div class="cf-empty-ico"><i class="bi bi-hourglass-split"></i></div>
    <h1 class="h4">{{ $title }}</h1><p class="text-muted">Screen planned in the next increment of Phase 2.</p>
    <a class="btn btn-primary" href="{{ url()->previous() }}">{{ __('common.back') }}</a></div>
</main>
@endsection
