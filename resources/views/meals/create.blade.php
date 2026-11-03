@extends('layouts.app', ['title' => __('ui.meals.new').' · '.config('app.name')])

@section('body-class', 'bg-white')

@section('content')
    <x-meal-planning-page :title="__('ui.meals.new')">
        <livewire:meal-form />
    </x-meal-planning-page>
@endsection
