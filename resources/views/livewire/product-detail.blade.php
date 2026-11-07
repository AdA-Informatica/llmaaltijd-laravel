<x-page
    :title="$product['name'] ?? ($product !== null ? __('ui.scanner.unnamed_product') : __('ui.products.detail_title'))"
    :description="$product !== null ? __('ui.scanner.barcode', ['barcode' => $product['barcode']]) : null"
    :back="$backUrl ?: route('products.index')"
    :back-label="$backLabel ?: __('ui.products.back')"
>
    @if ($product !== null)
        <x-slot:actions>
            @if ($saved)
                <x-button variant="secondary" icon="trash" wire:click="removeFromCatalog" wire:loading.attr="disabled" wire:target="removeFromCatalog">{{ __('ui.products.remove_from_catalog') }}</x-button>
            @else
                <x-button icon="plus" wire:click="saveToCatalog" wire:loading.attr="disabled" wire:target="saveToCatalog">{{ __('ui.products.save_to_catalog') }}</x-button>
            @endif
        </x-slot:actions>

        <div class="grid gap-4 lg:grid-cols-2 lg:gap-6">
            <x-prep-score :prep-score="$product['prep_score']" />
            <div class="flex min-w-0 flex-col gap-4 lg:gap-6">
                <x-nutrition-card :nutrients="$product['nutrients']" />
                <x-nova-badge :nova="$product['nova']" />
            </div>
        </div>

        <div class="mt-4 lg:mt-6">
            <livewire:product-alternatives :barcode="$product['barcode']" :key="'alternatives-'.$product['barcode']" lazy />
        </div>
    @else
        <x-bladewind::alert type="error" :show_close_icon="false">{{ $error }}</x-bladewind::alert>
    @endif
</x-page>
