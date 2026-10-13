@extends('layouts.app', ['title' => __('ui.nav.account').' · '.config('app.name')])

@section('content')

    <main class="mx-auto min-h-[calc(100dvh-4rem-env(safe-area-inset-bottom))] max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:min-h-[calc(100vh-4rem)]">
        <div class="mt-5">
            <h2 class="text-[#5b956e] text-[1.3rem] font-medium font-sans">Mijn account</h2>
            <h1 class="font-bold text-3xl mt-2">Profiel</h1>
            <p class="text-gray-500 mt-2">Beheer je accountgegevens en houd je maaltijdplanning persoonlijk.</p>

            <div class="grid gap-5 mt-8 lg:grid-cols-3">
                <section class="rounded-3xl min-w-0 border border-slate-200 bg-white p-4 sm:p-6 shadow-sm flex flex-col lg:col-span-2">
                    <div class="flex gap-4 items-center">
                        <div class="bg-[#eeeafd] p-2 rounded-2xl flex shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#4f39f6" class="size-7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                        </div>

                        <div class="flex min-w-0 flex-col">
                            <h2 class="font-bold text-[1.3rem]">Accountgegevens</h2>
                            <p class="text-gray-500">De gegevens die bij je account horen.</p>
                        </div>

                    </div>

                    <div class="grid gap-3 mt-8 sm:grid-cols-2">
                        <div class="rounded-3xl min-w-0 bg-[#fbfaf7] p-4 sm:p-6">
                            <h3 class="text-[#90a1b9] font-medium">Naam</h3>
                            <h3 class="text-[#141b24] font-medium mt-2 wrap-anywhere">{{ auth()->user()->name }}</h3>
                        </div>

                        <div class="rounded-3xl min-w-0 bg-[#fbfaf7] p-4 sm:p-6">
                            <h3 class="text-[#90a1b9] font-medium">E-mailadres</h3>
                            <h3 class="text-[#141b24] font-medium mt-2 wrap-anywhere">{{ auth()->user()->email }}</h3>
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl min-w-0 bg-[#eaf3e9] p-4 sm:p-6 shadow-sm">
                    <p class="text-[#467655] font-medium">Kleine stap, vers verschil</p>
                    <h2 class="text-[#24452d] font-medium text-2xl leading-snug mt-3">Plan met wat er al in je keuken ligt.</h2>
                    <p class="text-[#33172b] mt-3">Van je volgende maaltijd tot je boodschappenlijst: alles overzichtelijk op één plek.</p>
                </section>
            </div>

            <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mt-8 rounded-3xl border border-slate-200 bg-[#fbfaf7] p-4 sm:p-6 shadow-sm">
                <div class="flex min-w-0 flex-col">
                    <h2 class="font-bold text-[1.3rem]">Sessie</h2>
                    <p class="text-gray-500">Log uit wanneer je klaar bent op dit apparaat.</p>
                </div>
                <button type="button" onclick="showModal('logout-confirmation')" class="bg-[#4029e8] text-[#FAFAFA] rounded-2xl items-center justify-center hover:opacity-80 flex w-full shrink-0 px-4 py-3 gap-1 font-medium cursor-pointer sm:w-auto">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#FAFAFA" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15m-3 0-3-3m0 0 3-3m-3 3H15" />
                    </svg>

                    Uitloggen
                </button>
            </section>
        </div>

    </main>

@endsection
