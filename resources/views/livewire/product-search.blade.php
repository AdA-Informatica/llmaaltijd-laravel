<div class="flex flex-col gap-6">
    <form wire:submit="search" role="search" class="flex gap-2">
        <label for="product-search" class="sr-only">{{ __('ui.products.search_label') }}</label>
        <div class="relative min-w-0 flex-1">
            <x-bladewind::icon name="magnifying-glass" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-500" />
            <input
                id="product-search"
                type="search"
                wire:model="form.searchTerm"
                placeholder="{{ __('ui.products.search_placeholder') }}"
                autocomplete="off"
                enterkeyhint="search"
                @error('form.searchTerm') aria-invalid="true" aria-describedby="product-search-error" @enderror
                class="app-control w-full pl-11"
            >
        </div>
        <x-button submit icon="magnifying-glass" class="shrink-0 px-4! sm:px-5! [&>span]:sr-only sm:[&>span]:not-sr-only" wire:loading.attr="disabled" wire:target="search">
            {{ __('ui.products.search') }}
        </x-button>
    </form>

    @error('form.searchTerm')
        <p id="product-search-error" class="-mt-4 flex items-center gap-1 text-sm font-medium text-red-700">
            <x-bladewind::icon name="exclamation-circle" class="size-4 shrink-0" />
            {{ $message }}
        </p>
    @enderror

    <div wire:loading.flex wire:target="search,searchCategory" class="flex-col gap-2" role="status" aria-label="{{ __('ui.products.loading') }}">
        @foreach (range(1, 4) as $placeholder)
            <div class="h-20 animate-pulse rounded-2xl bg-slate-200/70"></div>
        @endforeach
    </div>

    <div wire:loading.remove wire:target="search,searchCategory">
        @if ($error !== null)
            <x-bladewind::alert type="error" :show_close_icon="false">{{ $error }}</x-bladewind::alert>
        @elseif ($products === null)
            <x-card :title="__('ui.products.saved_title')" :description="__('ui.products.saved_description')">
                @if ($savedProducts->isEmpty())
                    <div class="flex flex-col items-start gap-4">
                        <p class="text-slate-600">
                            <span class="lg:hidden">{{ __('ui.products.saved_empty') }}</span>
                            <span class="hidden lg:inline">{{ __('ui.products.saved_empty_lg') }}</span>
                        </p>
                        <div class="lg:hidden">
                            <x-button :href="route('scanner.index')" variant="secondary" icon="qr-code" class="w-full lg:hidden">{{ __('ui.products.scan') }}</x-button>n>
                        </div>
                    </div>
                @else
                    <ul class="-mx-3 -mb-2">
                        @foreach ($savedProducts as $product)
                            <li>
                                <x-link-row :href="route('products.show', $product->barcode)" icon="shopping-bag" :title="$product->name ?? __('ui.scanner.unnamed_product')" :description="__('ui.scanner.barcode', ['barcode' => $product->barcode])" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        @elseif ($products === [])
            <x-card>
                <p class="text-slate-600">{{ __('ui.products.empty') }}</p>
            </x-card>
        @else
            <h2 class="mb-3 text-lg font-semibold text-slate-900">{{ __('ui.products.results') }}</h2>
            <p class="mb-3 flex items-start gap-2 rounded-xl bg-slate-100 px-3 py-2.5 text-sm text-slate-700" data-source-notice>
                <x-bladewind::icon name="information-circle" class="mt-0.5 size-4 shrink-0" />
                <span>
                    {{ __('ui.products.source_notice') }}
                    <a href="https://world.openfoodfacts.org" target="_blank" rel="noopener" class="font-medium text-primary-700 underline hover:text-primary-800">{{ __('ui.products.source_link') }}</a>
                </span>
            </p>
            @if ($categoryPills !== [])
                <div class="mb-4 flex gap-2 overflow-x-auto pb-1" aria-label="Productcategorieën">
                    @foreach ($categoryPills as $category)
                        <button
                            type="button"
                            wire:click="searchCategory('{{ $category['value'] }}')"
                            wire:loading.attr="disabled"
                            wire:target="searchCategory('{{ $category['value'] }}')"
                            class="shrink-0 rounded-full bg-primary-50 px-3 py-1 text-sm font-medium text-primary-800 transition hover:bg-primary-100 disabled:cursor-wait disabled:opacity-50"
                        >
                            {{ $category['label'] }}
                        </button>
                    @endforeach
                </div>
            @endif
            <ul class="grid gap-3 lg:grid-cols-2">
                @foreach ($products as $product)
                    @php($isSaved = in_array($product['barcode'], $savedBarcodes, true))
                    <li wire:key="product-{{ $product['barcode'] }}" class="flex min-w-0 items-center gap-2 rounded-2xl border border-slate-200 bg-white p-2 pl-4">
                        <a href="{{ route('products.show', array_filter([$product['barcode'], 'q' => $query])) }}" class="flex min-w-0 flex-1 items-center gap-3 py-2">
                            <x-prep-score-badge :total="$product['prep_score']['total']" />
                            <span class="min-w-0">
                                <span class="line-clamp-2 font-semibold text-slate-900 wrap-anywhere">{{ $product['name'] ?? __('ui.scanner.unnamed_product') }}</span>
                                <span class="mt-0.5 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                                    {{ $product['barcode'] }}
                                    @if ($product['prep_score']['based_on_estimates'])
                                        <x-estimated-badge />
                                    @endif
                                </span>
                            </span>
                        </a>
                        @if ($isSaved)
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl text-primary-600" title="{{ __('ui.products.saved') }}">
                                <x-bladewind::icon name="check-circle" type="solid" class="size-6" />
                                <span class="sr-only">{{ __('ui.products.saved') }}</span>
                            </span>
                        @else
                            <button type="button" wire:click="addToCatalog('{{ $product['barcode'] }}')" wire:loading.attr="disabled" wire:target="addToCatalog('{{ $product['barcode'] }}')" class="flex size-12 shrink-0 items-center justify-center rounded-xl text-primary-700 hover:bg-primary-50 disabled:opacity-50">
                                <x-bladewind::icon name="plus-circle" class="size-7" />
                                <span class="sr-only">{{ __('ui.products.save_to_catalog') }}</span>
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
