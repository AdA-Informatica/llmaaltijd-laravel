@extends('layouts.app', ['title' => __('ui.scanner.title').' · '.config('app.name')])

@section('content')
    <x-drawer
        x-data
        x-on:drawer-state-changed="$refs.scanner.dispatchEvent(new Event($event.detail.state === 'expanded' ? 'barcode-scanner:disable' : 'barcode-scanner:enable'))"
        x-on:scanner-restart="$refs.scanner.dispatchEvent(new Event('barcode-scanner:restart'))"
        content-id="scan-drawer-content"
        initial-state="split"
        :peek="64"
        :label="__('ui.scanner.drawer_label')"
        :handle-label="__('ui.scanner.drawer_handle')"
        class="h-[calc(100dvh-4rem-env(safe-area-inset-bottom))] bg-slate-950 lg:hidden"
    >
        <x-slot:background>
            <x-barcode-scanner x-ref="scanner" :data-restore-barcode="$restoreBarcode" class="h-full w-full" />
        </x-slot:background>

        <livewire:scanner-product />
    </x-drawer>
@endsection
