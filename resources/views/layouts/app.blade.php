@php
    $showNavigation = auth()->check() && ! request()->routeIs('login', 'register');
    $hideTabBar = ! $showNavigation || View::hasSection('hide-tab-bar');
    $navigation = [
        ['route' => 'home.index', 'pattern' => 'home.*', 'icon' => 'home', 'label' => __('ui.nav.home')],
        ['route' => 'products.index', 'pattern' => 'products.*', 'icon' => 'magnifying-glass', 'label' => __('ui.nav.products')],
        ['route' => 'scanner.index', 'pattern' => 'scanner.*', 'icon' => 'qr-code', 'label' => __('ui.nav.scanner'), 'mobileOnly' => true],
        ['route' => 'meals.index', 'pattern' => 'meals.*', 'icon' => 'clipboard-document-list', 'label' => __('ui.nav.meals')],
        ['route' => 'account.index', 'pattern' => 'account.*', 'icon' => 'user-circle', 'label' => __('ui.nav.account')],
    ];
@endphp
<!DOCTYPE html>
<html lang="nl">

    <head>

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#5b956e">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <title>{{ $title ?? config('app.name') }}</title>

        <link rel="stylesheet" href="{{ asset('vendor/bladewind/css/bladewind-ui-no-preflight.min.css') }}">
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @livewireStyles
    </head>

    <body @class([
        'min-h-dvh',
        'pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0' => ! $hideTabBar,
        'pb-[calc(5.5rem+env(safe-area-inset-bottom))] sm:pb-0' => View::hasSection('hide-tab-bar'),
    ])>
        @bladewindScripts

        @if ($showNavigation)
            {{-- Desktop: top bar. Phones: an app bar is not needed because every page has its own header. --}}
            <header class="sticky top-0 z-40 hidden border-b border-slate-200 bg-white/95 backdrop-blur lg:block">
                <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-6">
                    <a href="{{ route('home.index') }}" class="flex items-center gap-2 text-lg font-bold text-slate-900">
                        <x-app-logo class="size-8" />
                        {{ config('app.name') }}
                    </a>

                    <nav class="flex items-center gap-1" aria-label="{{ __('ui.nav.label') }}">
                        @foreach ($navigation as $item)
                            @continue($item['mobileOnly'] ?? false)
                            @php($isActive = request()->routeIs($item['pattern']))
                            <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif
                                @class([
                                    'flex h-10 items-center gap-2 rounded-xl px-3 text-sm font-medium transition-colors',
                                    'bg-primary-50 text-primary-700' => $isActive,
                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $isActive,
                                ])>
                                <x-bladewind::icon :name="$item['icon']" :type="$isActive ? 'solid' : 'outline'" class="size-5" />
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>
            </header>

            @unless ($hideTabBar)
                {{-- Phones and tablets: bottom tab bar with scanning, the in-store task, as the raised centre tab. --}}
                <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="{{ __('ui.nav.label') }}">
                    <ul class="mx-auto grid h-16 max-w-lg grid-cols-5">
                        @foreach ($navigation as $item)
                            @php($isActive = request()->routeIs($item['pattern']))
                            <li class="flex">
                                @if ($item['mobileOnly'] ?? false)
                                    <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif class="flex flex-1 flex-col items-center justify-end gap-0.5 pb-1.5 text-xs font-semibold text-primary-700">
                                        <span class="-mt-5 flex size-14 items-center justify-center rounded-full bg-primary-500 text-white shadow-lg shadow-primary-900/20 ring-4 ring-white">
                                            <x-bladewind::icon :name="$item['icon']" type="solid" class="size-7" />
                                        </span>
                                        {{ $item['label'] }}
                                    </a>
                                @else
                                    <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif
                                        @class([
                                            'flex flex-1 flex-col items-center justify-center gap-1 text-xs',
                                            'font-semibold text-primary-700' => $isActive,
                                            'font-medium text-slate-600' => ! $isActive,
                                        ])>
                                        <span @class(['flex h-8 w-14 items-center justify-center rounded-full transition-colors', 'bg-primary-100' => $isActive])>
                                            <x-bladewind::icon :name="$item['icon']" :type="$isActive ? 'solid' : 'outline'" class="size-6" />
                                        </span>
                                        {{ $item['label'] }}
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endunless
        @endif

        @yield('content')

        @if (session('status'))
            <x-toast :message="session('status')" @class(['bottom-[calc(4.75rem+env(safe-area-inset-bottom))] lg:bottom-6' => ! $hideTabBar]) />
        @endif

        @livewireScripts
    </body>

</html>
