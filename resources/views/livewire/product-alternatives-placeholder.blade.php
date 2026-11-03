<x-card :title="trans_choice('ui.alternatives.title', 1)" :description="__('ui.alternatives.loading')">
    <div class="flex items-start gap-3" role="status" aria-label="{{ __('ui.alternatives.loading') }}">
        <div class="size-14 shrink-0 animate-pulse rounded-xl bg-slate-200/70"></div>
        <div class="flex-1">
            <div class="h-5 w-2/3 animate-pulse rounded bg-slate-200/70"></div>
            <div class="mt-2 h-4 w-1/2 animate-pulse rounded bg-slate-200/70"></div>
        </div>
    </div>
</x-card>
