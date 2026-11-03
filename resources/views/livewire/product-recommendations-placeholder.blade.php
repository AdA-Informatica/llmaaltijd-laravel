<x-card :title="__('ui.recommendations.title')" :description="__('ui.recommendations.loading')">
    <div class="flex flex-col gap-3" role="status" aria-label="{{ __('ui.recommendations.loading') }}">
        @foreach (range(1, 3) as $placeholder)
            <div class="flex items-center gap-3">
                <div class="size-14 shrink-0 animate-pulse rounded-xl bg-slate-200/70"></div>
                <div class="h-5 flex-1 animate-pulse rounded bg-slate-200/70"></div>
            </div>
        @endforeach
    </div>
</x-card>
