@extends('Layouts.app', ['title' => 'LLMaaltijd · Registrerenscherm'])

@section('content')

    <main class="mx-auto flex min-h-[calc(100vh-80px)] max-w-6xl items-center justify-center px-5 py-8">
        <section class="w-full max-w-xl rounded-3xl border border-slate-200 bg-white p-8 shadow-sm sm:p-8">

            <div class="flex gap-2 items-center text-center">
                <div class="bg-[#4f39f6] p-2 rounded-2xl">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="#FFFFFF" class="size-8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                    </svg>
                </div>

                <h1 class="font-bold text-2xl">LLMaaltijd</h1>
            </div>

            <div class="mt-5">
                <h2 class="text-[1.3rem] font-medium">Maak je account aan</h2>
                <p class="text-1xl text-gray-500">Maak een account aan en begin het beheren van je boodschappen</p>
            </div>

            <form class="mt-6 space-y-3" action="{{ route('register.store') }}" method="post">
                @csrf

                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700" for="name">Naam</label>
                    <x-bladewind::input class="pl-10" name="name" value="{{ old('name') }}" type="text" placeholder="Jouw naam" prefix="user" prefix_is_icon="true" required="true"/>

                    @error('name')
                        <p class="text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700" for="email">E-mailadres</label>
                    <x-bladewind::input class="pl-10" name="email" type="email" placeholder="JohnDoe@example.com" prefix="envelope" prefix_is_icon="true" required="true"/>

                    @error('email')
                        <p class="text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-0">
                    <label for="password">Wachtwoord</label>
                    <x-bladewind::input class="pl-10" name="password" type="password" placeholder="Maak een sterk wachtwoord" prefix="key" prefix_is_icon="true" min="8" viewable="true" required="true"/>
                </div>

                <div class="flex -mt-3 gap-1 items-center gap">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#6a7282" class="size-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>

                    <p class="text-gray-500">Wachtwoord moet minimaal 8 tekens bevatten</p>
                </div>

                @error('password')
                <p class="text-sm text-red-500">{{ $message }}</p>
                @enderror

                <div class="mt-8">
                    <label for="password_confirm">Wachtwoord bevestigen</label>
                    <x-bladewind::input class="pl-10" name="password_confirmation" type="password" placeholder="Herhaal je wachtwoord" prefix="key" prefix_is_icon="true" min="8" error_message="Je moet 8 tekens bevatten" show_error_line="true" viewable="true" autocomplete="new-password" required="true"/>

                    @error('password')
                        <p class="text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex mt-8">
                    <x-bladewind::checkbox name="terms" value="1" />
                    Ik ga akkoord met de <a href="#" class="ms-2 text-[#4f39f6]">Algemene voorwaarden</a>
                </div>

                @error('terms')
                    <p class="text-sm text-red-500">{{ $message }}</p>
                @enderror

                <button type="submit" class="mt-5 flex w-full rounded-2xl py-2 items-center justify-center text-center text-[1.3rem] text-white bg-[#4f39f6]">Account aanmaken</button>
            </form>

            <div class="my-6 flex items-center gap-4">
                <div class="h-px flex-1 bg-slate-200"></div>

                <span class="text-sm-2 text-slate-400">of</span>

                <div class="h-px flex-1 bg-slate-200"></div>
            </div>

            <div class="mt-6 flex gap-2 items-center text-center justify-center">
                <p class="text-gray-600">Heb je al een account?</p>
                <a class="text-[#4f39f6]" href="{{ route('login') }}">Inloggen</a>
            </div>

        </section>
    </main>

@endsection
