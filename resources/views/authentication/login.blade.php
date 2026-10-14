@extends('Layouts.app', ['title' => 'LLMaaltijd · Loginscherm'])

@section('content')

    <main class="mx-auto flex min-h-[calc(100vh-80px)] max-w-6xl items-center justify-center px-5 py-12">
        <section class="w-full max-w-xl rounded-3xl border border-slate-200 bg-white p-8 shadow-sm sm:p-8">

            <div class="flex gap-2 items-center text-center">
                <div class="bg-[#4f39f6] p-2 rounded-2xl">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="#FFFFFF" class="size-8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                    </svg>
                </div>

                <h1 class="font-bold text-2xl">LLMaaltijd</h1>
            </div>

            <div class="mt-8">
                <h2 class="text-2xl font-medium">Welkom terug</h2>
                <p class="text-1xl text-gray-500">Login op je account om verder te gaan.</p>
            </div>

            <form class="mt-8 space-y-5" action="{{ route('login.store') }}" method="post">
                @csrf

                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700" for="email">E-mailadres</label>
                    <x-bladewind::input class="pl-10" name="email" type="email" value="{{ old('email') }}" placeholder="JohnDoe@example.com" prefix="envelope" prefix_is_icon="true" required="true"/>

                    @error('email')
                        <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password">Wachtwoord</label>
                    <x-bladewind::input class="pl-10" name="password" type="password" placeholder="JohnDoe1" prefix="key" prefix_is_icon="true" min="8" viewable="true" required="true"/>

                    @error('password')
                        <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between mt-8 align-middle">
                    <div class="flex">
                        <x-bladewind::checkbox name="remember"/>
                        <p class="">Onthoud mij</p>
                    </div>

                    <div>
                        <a class="text-[#4f39f6]" href="#">Wachtwoord vergeten?</a>
                    </div>
                </div>

                <button type="submit" class="mt-8 flex w-full rounded-2xl py-2 items-center justify-center text-center text-[1.3rem] text-white bg-[#4f39f6]">Inloggen</button>
            </form>

            <div class="my-6 flex items-center gap-4">
                <div class="h-px flex-1 bg-slate-200"></div>

                <span class="text-sm-2 text-slate-400">of</span>

                <div class="h-px flex-1 bg-slate-200"></div>
            </div>

            <div class="mt-8 flex gap-2 items-center text-center justify-center">
                <p class="text-gray-600">Nog geen account?</p>
                <a class="text-[#4f39f6]" href="{{ route('register') }}">Account aanmaken</a>
            </div>

        </section>
    </main>

@endsection
