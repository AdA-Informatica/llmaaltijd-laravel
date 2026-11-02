@extends('layouts.app', ['title' => __('ui.meals.edit').' · '.config('app.name')])

@section('content')
    <livewire:meal-form :meal="$meal" />
@endsection
