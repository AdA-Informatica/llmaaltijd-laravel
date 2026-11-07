@extends('layouts.app', ['title' => __('ui.products.title').' · '.config('app.name')])

@section('content')
    <x-page :title="__('ui.products.title')" :description="__('ui.products.description')">
        <livewire:product-search />
    </x-page>
@endsection
