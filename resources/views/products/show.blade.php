@extends('layouts.app', ['title' => __('ui.products.title').' · '.config('app.name')])

@section('content')
    <livewire:product-detail :barcode="$barcode" lazy />
@endsection
