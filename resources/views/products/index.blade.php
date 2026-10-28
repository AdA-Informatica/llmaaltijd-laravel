@extends('layouts.app', ['title' => __('ui.products.title').' · '.config('app.name')])

@section('content')
    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-8">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('ui.products.title') }}</h1>

        <div class="mt-6">
            <livewire:product-search />
        </div>
    </main>
@endsection
