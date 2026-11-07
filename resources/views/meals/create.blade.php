@extends('layouts.app', ['title' => __('ui.meals.new').' · '.config('app.name')])

@section('hide-tab-bar', true)

@section('content')
    <x-page :title="__('ui.meals.new')" :back="route('meals.index')" :back-label="__('ui.week_planning.back_meals')" width="narrow">
        <livewire:meal-form />
    </x-page>
@endsection
