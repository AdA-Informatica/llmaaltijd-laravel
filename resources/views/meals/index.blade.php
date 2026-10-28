@extends('layouts.app', ['title' => __('ui.meals.title').' · '.config('app.name')])

@section('content')
    <main class="mx-auto min-h-[calc(100dvh-4rem-env(safe-area-inset-bottom))] max-w-7xl px-6 py-8 lg:min-h-[calc(100vh-4rem)]">

        <div class="flex justify-between mt-5 items-end">
            <div class="flex flex-col">
                <h2 class="text-[#5b956e] text-[1.3rem] font-medium font-sans">{{ __('ui.meals.planning') }}</h2>
                <h1 class="font-bold text-3xl mt-2">{{ __('ui.meals.title') }}</h1>
                <p class="text-gray-500 mt-2">{{ __('ui.meals.planning_description') }}</p>
            </div>

            <a href="{{ route('meals.create') }}" class="bg-[#4029e8] text-[#FAFAFA] rounded-2xl items-center justify-center hover:opacity-80  flex w-full px-5 py-3 gap-1 font-medium cursor-pointer sm:w-auto">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#FAFAFA" class="size-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>

                {{ __('ui.meals.new') }}
            </a>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-2 lg:gap-5">
            @forelse ($meals as $meal)
                <x-bladewind::card radius="xl">

                    <div class="flex justify-between items-center">
                        <div class="flex flex-col ">
                            <h2 class="text-2xl font-bold">{{ $meal->name }}</h2>

                            <div class="flex items-center align-middle mt-2">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#5b956e" class="size-6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 2.994v2.25m10.5-2.25v2.25m-14.252 13.5V7.491a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v11.251m-18 0a2.25 2.25 0 0 0 2.25 2.25h13.5a2.25 2.25 0 0 0 2.25-2.25m-18 0v-7.5a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5m-6.75-6h2.25m-9 2.25h4.5m.002-2.25h.005v.006H12v-.006Zm-.001 4.5h.006v.006h-.006v-.005Zm-2.25.001h.005v.006H9.75v-.006Zm-2.25 0h.005v.005h-.006v-.005Zm6.75-2.247h.005v.005h-.005v-.005Zm0 2.247h.006v.006h-.006v-.006Zm2.25-2.248h.006V15H16.5v-.005Z" />
                                </svg>
                                <p class="text-gray-500 ml-1">{{ __('ui.meals.title') }}</p>

                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#5b956e" class="size-6 ml-2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <p class="text-gray-500 ml-1">{{ $meal->servings }} {{ __('ui.meals.servings') }}</p>
                            </div>
                        </div>


                        <div class="align-top">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#90a1b9" class="size-8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM12.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM18.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                            </svg>
                        </div>
                    </div>

                    <x-nutriments-total></x-nutriments-total>

                    <div class="mt-6 flex flex-wrap gap-2 border-t border-slate-200 pt-5">
                    <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-200 pt-5">
                        @foreach ($meal->ingredients ?? [] as $ingredient)
                            <label for="ingredient" class="bg-[#fbfaf7] p-3 rounded-2xl text-sm font-sans">{{ $ingredient['label'] }} <span class="text-gray-400 text-sm">{{ $ingredient['quantity'] }}{{ $ingredient['unit'] }}</span></label>
                        @endforeach
                    </div>

                    <div class="mt-6 grid grid-cols-2 gap-5 sm:flex sm:flex-wrap">
                        <a href="{{ route('meals.edit', $meal) }}" class="flex items-center align-middle gap-3 border border-gray-300 rounded-2xl py-2 px-3 text-[#45556c] font-medium hover:bg-[#f8fafc]" onclick="">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#45556c" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                            </svg>

                            {{ __('ui.meals.edit') }}
                        </a>


                        <form action="{{ route('meals.destroy', $meal) }}" method="POST" class="flex items-center align-middle w-full sm:w-auto">
                            @csrf
                            @method('DELETE')

                            <button class="flex text-[#a5a1bf] items-center align-middle py-2 px-3 gap-3 border border-transparent hover:bg-[#fff1ef] hover:border-[#ca5b4d] hover:text-[#ca5b4d] hover:rounded-2xl" onclick="">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="size-6 stroke-current">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>

                                {{ __('ui.meals.delete') }}
                            </button>
                        </form>
                    </div>
                </x-bladewind::card>
            @empty
                <div class="lg:col-span-2 mt-5">
                    <x-bladewind::empty-state heading="{{ __('ui.meals.empty') }}" :show_image="false">
                    </x-bladewind::empty-state>
                </div>
            @endforelse
        </div>

        <section class="rounded-3xl w-1xl bg-[#eaf3e9] p-6 shadow-sm mt-8">
            <p class="text-[#467655] font-medium">{{ __('ui.meals.smart') }}</p>
            <h2 class="text-[#24452d] font-medium text-2xl leading-snug mt-3">{{ __('ui.meals.room') }}</h2>
            <p class="text-[#467655] mt-3">{{ __('ui.meals.room_description') }}</p>
        </section>
    </main>
@endsection
