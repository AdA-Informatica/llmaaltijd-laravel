@extends('layouts.app', ['title' => __('ui.meals.edit').' · '.config('app.name')])

@section('hide-tab-bar', true)

@section('content')
    <x-page :title="$meal->name" :back="route('meals.index')" :back-label="__('ui.week_planning.back_meals')" width="narrow">
        <livewire:meal-form :meal="$meal" />
    </x-page>
@endsection
