@extends('layouts.app', ['title' => __('ui.meals.edit').' · '.config('app.name')])

@section('body-class', 'bg-white')

@section('content')
    <x-meal-planning-page :title="__('ui.meals.edit')">
        <livewire:meal-form :meal="$meal" />
    </x-meal-planning-page>
@endsection
