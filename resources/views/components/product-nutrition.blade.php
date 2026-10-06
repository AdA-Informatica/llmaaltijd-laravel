<div class="mx-auto hidden w-full max-w-3xl px-6 py-6" data-product-nutrition>
    <div class="mb-5">
        <p class="text-sm font-medium text-slate-500">
            {{ __('ui.scanner.scanned_product') }}
        </p>

        <h1 class="mt-1 text-3xl font-bold tracking-tight" data-product-name>
            Nutella
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            {{ __('ui.scanner.barcode') }}
            <span class="font-medium text-slate-900" data-product-barcode>
                3017624010701
            </span>
        </p>
    </div>

    <x-bladewind::card :has_shadow="false">
        <div>
            <h2 class="text-xl font-bold">
                {{ __('ui.scanner.nutrition_title') }}
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                {{ __('ui.scanner.per_100g') }}
            </p>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3">
            <div>
                <p class="text-sm text-slate-500">
                    {{ __('ui.scanner.energy') }}
                </p>

                <p class="mt-1 text-lg font-bold">
                    <span data-nutrient="energy">539</span> kcal
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">
                    {{ __('ui.scanner.protein') }}
                </p>

                <p class="mt-1 text-lg font-bold">
                    <span data-nutrient="protein">6.3</span> g
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">
                    {{ __('ui.scanner.carbohydrates') }}
                </p>

                <p class="mt-1 text-lg font-bold">
                    <span data-nutrient="carbohydrates">57.5</span> g
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">
                    {{ __('ui.scanner.fat') }}
                </p>

                <p class="mt-1 text-lg font-bold">
                    <span data-nutrient="fat">30.9</span> g
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">
                    {{ __('ui.scanner.sugars') }}
                </p>

                <p class="mt-1 text-lg font-bold">
                    <span data-nutrient="sugars">56.3</span> g
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">
                    {{ __('ui.scanner.salt') }}
                </p>

                <p class="mt-1 text-lg font-bold">
                    <span data-nutrient="salt">0.11</span> g
                </p>
            </div>
        </div>

        <div class="mt-6">
            <x-bladewind::button
                class="w-full"
                type="secondary"
                icon="qr-code"
                radius="medium"
                uppercasing="false"
                data-scan-again
            >
                {{ __('ui.scanner.scan_again') }}
            </x-bladewind::button>
        </div>
    </x-bladewind::card>
</div>
