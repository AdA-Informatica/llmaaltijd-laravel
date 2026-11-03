@extends('layouts.app', ['title' => __('ui.meals.title').' · '.config('app.name')])

@section('content')
    <x-page :title="__('ui.meals.title')" :description="__('ui.meals.planning_description')">
        <x-slot:actions>
            <x-button :href="route('meals.weeks.create')" variant="secondary" icon="calendar-days">{{ __('ui.week_planning.title') }}</x-button>
            <x-button :href="route('meals.create')" icon="plus">{{ __('ui.meals.new') }}</x-button>
        </x-slot:actions>

        <div class="flex flex-col gap-4 sm:gap-6">
            <x-weekly-progress />

            <section x-data="{ mealToDelete: null }">
                <x-card :title="__('ui.meals.saved')" :description="__('ui.meals.saved_description')">
                    @if ($meals->isEmpty())
                        <div class="flex flex-col items-start gap-4">
                            <p class="text-slate-600">{{ __('ui.meals.empty') }}</p>
                            <x-button :href="route('meals.create')" icon="plus" class="w-full sm:w-auto">{{ __('ui.meals.new') }}</x-button>
                        </div>
                    @else
                        <ul class="-mx-3 -mb-2 grid md:grid-cols-2 md:gap-x-4">
                            @foreach ($meals as $meal)
                                <li class="flex min-w-0 items-center gap-1">
                                    <a href="{{ route('meals.edit', $meal) }}" aria-label="{{ __('ui.meals.edit_named', ['meal' => $meal->name]) }}" class="flex min-h-14 min-w-0 flex-1 items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-slate-50">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                                            <x-bladewind::icon name="clipboard-document-list" class="size-5" />
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block font-medium text-slate-900 wrap-anywhere line-clamp-2">{{ $meal->name }}</span>
                                            <span class="block text-sm text-slate-600">{{ trans_choice('ui.meals.ingredient_count', count($meal->products ?? [])) }}</span>
                                        </span>
                                    </a>
                                    <button type="button" aria-label="{{ __('ui.meals.delete_named', ['meal' => $meal->name]) }}" x-on:click="mealToDelete = { name: @js($meal->name), action: @js(route('meals.destroy', $meal)) }; showModal('delete-meal')" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-slate-500 hover:bg-red-50 hover:text-red-700">
                                        <x-bladewind::icon name="trash" class="size-5" />
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                <x-bladewind::modal name="delete-meal" size="small" show_action_buttons="false" show_close_icon="true">
                    <div class="-mt-3 mb-4">
                        <h3 class="text-xl font-bold text-slate-900">{{ __('ui.meals.delete_confirm') }}</h3>
                        <p class="mt-1 text-slate-600"><span class="font-semibold text-slate-800" x-text="mealToDelete?.name"></span> {{ __('ui.meals.delete_description') }}</p>
                    </div>

                    <form method="POST" x-bind:action="mealToDelete?.action" class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        @csrf
                        @method('DELETE')
                        <x-button variant="secondary" onclick="hideModal('delete-meal')" x-on:click="mealToDelete = null">{{ __('ui.common.cancel') }}</x-button>
                        <x-button submit variant="danger" icon="trash">{{ __('ui.meals.delete_action') }}</x-button>
                    </form>
                </x-bladewind::modal>
            </section>
        </div>
    </x-page>
@endsection
