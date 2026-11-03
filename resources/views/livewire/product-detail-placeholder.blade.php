<x-page :title="__('ui.products.detail_title')" :back="$backUrl ?: route('products.index')" :back-label="$backLabel ?: __('ui.products.back')">
    <div class="grid gap-4 lg:grid-cols-2 lg:gap-6" role="status" aria-label="{{ __('ui.products.detail_loading') }}">
        <div class="h-72 animate-pulse rounded-2xl bg-slate-200/70"></div>
        <div class="flex flex-col gap-4 lg:gap-6">
            <div class="h-40 animate-pulse rounded-2xl bg-slate-200/70"></div>
            <div class="h-28 animate-pulse rounded-2xl bg-slate-200/70"></div>
        </div>
    </div>
</x-page>
