@extends('layouts.app', ['title' => __('ui.scanner.title').' · '.config('app.name')])

@section('content')
    <x-drawer
        x-data
        x-on:drawer-state-changed="$refs.scanner.dispatchEvent(new Event($event.detail.state === 'expanded' ? 'barcode-scanner:disable' : 'barcode-scanner:enable'))"
        x-on:scanner-restart="$refs.scanner.dispatchEvent(new Event('barcode-scanner:disable')); $refs.scanner.dispatchEvent(new Event('barcode-scanner:enable'))"
        content-id="scan-drawer-content"
        initial-state="split"
        :label="__('ui.scanner.drawer_label')"
        :handle-label="__('ui.scanner.drawer_handle')"
        class="h-[calc(100dvh-4rem-env(safe-area-inset-bottom))] bg-slate-950 lg:h-[calc(100vh-4rem)] lg:min-h-[32rem]"
    >
        <x-slot:background>
            <x-barcode-scanner x-ref="scanner" class="h-full w-full" />
        </x-slot:background>

        <livewire:scanner-product />
    </x-drawer>
@endsection
