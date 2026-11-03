@extends('layouts.app', ['title' => __('ui.account.title').' · '.config('app.name')])

@section('content')
    @php($user = auth()->user())
    <x-page :title="__('ui.account.title')" :description="__('ui.account.description')" width="narrow">
        <div class="flex flex-col gap-4 sm:gap-6">
            <x-card>
                <div class="flex items-center gap-4">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-primary-100 text-xl font-bold text-primary-800" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-lg font-semibold text-slate-900 wrap-anywhere">{{ $user->name }}</p>
                        <p class="text-slate-600 break-all">{{ $user->email }}</p>
                    </div>
                </div>

            </x-card>

            <x-card :title="__('ui.account.session')" :description="__('ui.account.session_description')">
                <x-button variant="secondary" icon="arrow-right-start-on-rectangle" onclick="showModal('logout-confirmation')" class="w-full sm:w-auto">{{ __('ui.account.logout') }}</x-button>
            </x-card>
        </div>
    </x-page>

    <x-modals.logout-modal />
@endsection
