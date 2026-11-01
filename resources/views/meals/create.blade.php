@extends('layouts.app', ['title' => __('ui.meals.new').' · '.config('app.name')])

@section('body-class', 'bg-white')

@section('content')
    <x-meal-planning-page :title="__('ui.meals.new')">
        @include('meals._form', [
            'action' => route('meals.store'),
            'method' => 'POST',
            'submitLabel' => __('ui.meals.save'),
        ])
    </x-meal-planning-page>
@endsection
