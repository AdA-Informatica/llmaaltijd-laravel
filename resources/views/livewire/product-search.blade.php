<div>
    <form wire:submit="search" class="flex flex-col gap-3 sm:flex-row">
        <label for="product-search" class="sr-only">{{ __('ui.products.search_label') }}</label>
        <input
            id="product-search"
            type="search"
            wire:model="form.searchTerm"
            placeholder="{{ __('ui.products.search_placeholder') }}"
            autocomplete="off"
            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:border-slate-500 focus:ring-2 focus:ring-slate-200 focus:outline-none"
        >
        <x-bladewind::button class="w-full sm:w-auto" can_submit="true" type="primary" icon="magnifying-glass" radius="medium" uppercasing="false">
            {{ __('ui.products.search') }}
        </x-bladewind::button>
    </form>

    @error('form.searchTerm')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror

    <p wire:loading wire:target="search" class="mt-6 text-sm font-medium text-slate-500" role="status">
        {{ __('ui.products.loading') }}
    </p>

    <div wire:loading.remove wire:target="search" class="mt-6">
        @if ($error !== null)
            <x-bladewind::alert type="error" :show_close_icon="false">{{ $error }}</x-bladewind::alert>
        @elseif ($products === null)
            <p class="text-sm text-slate-500">{{ __('ui.products.intro') }}</p>
        @elseif ($products === [])
            <x-bladewind::empty-state heading="{{ __('ui.products.empty') }}" :show_image="false" />
        @else
            <ul class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                @foreach ($products as $product)
                    <li wire:key="product-{{ $product['barcode'] }}" class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                        <a href="{{ route('products.show', array_filter([$product['barcode'], 'q' => $query])) }}" class="flex min-w-0 items-center justify-between gap-4">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900">{{ $product['name'] ?? __('ui.scanner.unnamed_product') }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ __('ui.scanner.barcode', ['barcode' => $product['barcode']]) }}</p>
                                @if ($product['prep_score']['based_on_estimates'])
                                    <x-estimated-badge class="mt-2" />
                                @endif
                            </div>
                            <x-prep-score-badge :total="$product['prep_score']['total']" />
                        </a>
                        @if (in_array($product['barcode'], $savedBarcodes, true))
                            <span class="shrink-0 text-sm font-medium text-emerald-700">{{ __('ui.products.saved_to_catalog') }}</span>
                        @else
                            <x-bladewind::button type="secondary" radius="medium" uppercasing="false" wire:click="addToCatalog('{{ $product['barcode'] }}')" wire:loading.attr="disabled" wire:target="addToCatalog">
                                {{ __('ui.products.save_to_catalog') }}
                            </x-bladewind::button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
