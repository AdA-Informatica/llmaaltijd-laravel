@extends('layouts.app', ['title' => __('ui.products.title').' · '.config('app.name')])

@section('content')
    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-8">
        <a href="{{ route('products.index', array_filter(['q' => $searchTerm])) }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-slate-900">
            <x-bladewind::icon name="arrow-left" size="small" />
            {{ __('ui.products.back') }}
        </a>

        <div class="mt-4">
            <livewire:product-detail :barcode="$barcode" lazy />
        </div>
    </main>
@endsection
