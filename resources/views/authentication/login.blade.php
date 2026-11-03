@extends('layouts.app', ['title' => __('ui.auth.login').' · '.config('app.name')])

@section('content')
    <x-auth-card :title="__('ui.auth.login_title')" :description="__('ui.auth.login_description')">
        <form class="space-y-5" action="{{ route('login.store') }}" method="post" novalidate>
            @csrf

            <x-field :label="__('ui.auth.email')" for="email" error="email">
                <x-bladewind::input name="email" type="email" :selected_value="old('email')" autocomplete="email" inputmode="email" enterkeyhint="next" required="true" :add_clearing="false" />
            </x-field>

            <x-field :label="__('ui.auth.password')" for="password" error="password">
                <x-bladewind::input name="password" type="password" autocomplete="current-password" enterkeyhint="go" viewable="true" required="true" :add_clearing="false" />
            </x-field>

            <x-bladewind::checkbox name="remember" :label="__('ui.auth.remember')" />

            <x-button submit block>{{ __('ui.auth.login') }}</x-button>
        </form>

        <x-slot:footer>
            {{ __('ui.auth.no_account') }}
            <a class="font-semibold text-primary-700 underline-offset-4 hover:underline" href="{{ route('register') }}">{{ __('ui.auth.register') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
