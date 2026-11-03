@extends('layouts.app', ['title' => __('ui.auth.register').' · '.config('app.name')])

@section('content')
    <x-auth-card :title="__('ui.auth.register_title')" :description="__('ui.auth.register_description')">
        <form class="space-y-5" action="{{ route('register.store') }}" method="post" novalidate>
            @csrf

            <x-field :label="__('ui.auth.name')" for="name" error="name">
                <x-bladewind::input name="name" :selected_value="old('name')" autocomplete="name" enterkeyhint="next" required="true" :add_clearing="false" />
            </x-field>

            <x-field :label="__('ui.auth.email')" for="email" error="email">
                <x-bladewind::input name="email" type="email" :selected_value="old('email')" autocomplete="email" inputmode="email" enterkeyhint="next" required="true" :add_clearing="false" />
            </x-field>

            <x-field :label="__('ui.auth.password')" for="password" :hint="__('ui.auth.password_hint')" error="password">
                <x-bladewind::input name="password" type="password" autocomplete="new-password" enterkeyhint="next" viewable="true" required="true" :add_clearing="false" />
            </x-field>

            <x-field :label="__('ui.auth.password_confirmation')" for="password_confirmation">
                <x-bladewind::input name="password_confirmation" type="password" autocomplete="new-password" enterkeyhint="done" viewable="true" required="true" :add_clearing="false" />
            </x-field>

            <div>
                <x-bladewind::checkbox name="terms" value="1" :label="__('ui.auth.terms')" :checked="(bool) old('terms')" />
                @error('terms')
                    <p class="mt-1.5 flex items-center gap-1 text-sm font-medium text-red-700">
                        <x-bladewind::icon name="exclamation-circle" class="size-4 shrink-0" />
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <x-button submit block>{{ __('ui.auth.register') }}</x-button>
        </form>

        <x-slot:footer>
            {{ __('ui.auth.has_account') }}
            <a class="font-semibold text-primary-700 underline-offset-4 hover:underline" href="{{ route('login') }}">{{ __('ui.auth.login') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
