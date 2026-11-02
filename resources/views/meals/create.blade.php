@extends('layouts.app', ['title' => __('ui.meals.new').' · '.config('app.name')])

@section('content')
    <livewire:meal-form />
@endsection
