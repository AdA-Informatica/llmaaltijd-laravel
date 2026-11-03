<x-page
    :title="$product['name'] ?? ($product !== null ? __('ui.scanner.unnamed_product') : __('ui.products.detail_title'))"
    :description="$product !== null ? __('ui.scanner.barcode', ['barcode' => $product['barcode']]) : null"
    :back="route('products.index')"
    :back-label="__('ui.products.back')"
>
    @if ($product !== null)
        <x-slot:actions>
            @if ($saved)
                <x-button variant="secondary" icon="check-circle" disabled>{{ __('ui.products.saved') }}</x-button>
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
    @else
        <x-bladewind::alert type="error" :show_close_icon="false">{{ $error }}</x-bladewind::alert>
    @endif
</x-page>
