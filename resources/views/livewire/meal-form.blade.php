<main class="mx-auto max-w-3xl mt-7 px-4 py-6 sm:px-6 sm:py-8">
    <div class="flex align-middle items-center gap-4">
        <a href="{{ route('meals.index') }}" class="p-2 hover:bg-white rounded-2xl">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#314158" class="size-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
        </a>

        <div class="flex flex-col">
            <h2 class="font-medium text-[1.3rem] text-[#5b956e]">{{ __('ui.meals.meal_planner') }}</h2>
            <h1 class="text-3xl font-bold tracking-tight">{{ $mealId === null ? __('ui.meals.new') : __('ui.meals.edit') }}</h1>
        </div>
    </div>

    <section class="mt-8 w-full border border-slate-200 rounded-2xl p-8 bg-white">
        <form wire:submit="save" class="space-y-5">
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    <p class="font-semibold">{{ __('ui.meals.not_saving_meal') }}</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <label for="name" class="font-medium">{{ __('ui.meals.name') }}</label>
            <x-bladewind::input name="name" id="name" wire:model="name" class="mt-2 rounded-2xl bg-[#fbfaf7]" placeholder="{{ __('ui.meal_form.name_placeholder') }}" required />

            <div class="flex gap-3">
                <div class="flex flex-col w-full">
                    <label for="servings" class="font-medium">{{ __('ui.meals.total_servings') }}</label>
                    <x-bladewind::input name="servings" id="servings" wire:model="servings" class="mt-2 rounded-2xl bg-[#fbfaf7]" numeric="true" placeholder="2" required />
                </div>

                <div class="flex flex-col w-full">
                    <label for="prep_day" class="font-medium">{{ __('ui.meals.prepare_day') }}</label>
                    <select id="prep_day" wire:model="prepDay" class="bw-raw-select h-11 mt-2 w-full rounded-2xl bg-[#fbfaf7]" required>
                        <option value="">{{ __('ui.meals.select_day') }}</option>
                        @foreach ($prepDays as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-end border-t border-slate-200 mt-4 justify-between">
                <div class="flex flex-col mt-8">
                    <h3 class="font-medium text-[1.3rem]">{{ __('ui.meals.ingredient') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('ui.meals.ingredient_description') }}</p>
                </div>

                <button type="button" wire:click="addIngredient" aria-label="{{ __('ui.meal_form.add_ingredient') }}" class="flex gap-3 items-center hover:bg-[#eeeafd] p-2 rounded-2xl">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#4f39f6" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span class="hidden font-medium text-[#4f39f6] text-[1.1rem] min-[576px]:inline">{{ __('ui.meals.create') }}</span>
                </button>
            </div>

            @if ($products->isEmpty())
                <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                    {{ __('ui.meals.products_empty_start') }} <a class="font-semibold underline" href="{{ route('products.index') }}">{{ __('ui.nav.products') }}</a> {{ __('ui.meals.products_empty_end') }}
                </p>
            @endif

            <div class="space-y-8 mt-2" x-data="{ openProductPicker: null, productOptions: @js($productOptions), productToRemove: null, removeProductLabel: @js(__('ui.meal_form.remove_product')) }">
                @foreach ($ingredients as $index => $ingredient)
                    @php($detail = $ingredientDetails[$index] ?? ['product' => null, 'nutrients' => []])
                    @php($selectedProduct = $productsById->get($ingredient['product_id'] ?? ''))
                    <div wire:key="meal-ingredient-{{ $index }}" class="flex flex-wrap gap-3 items-start">
                        <div class="flex w-full min-w-0 items-start gap-2 min-[576px]:flex-1">
                            <div class="relative w-full min-w-0" x-on:click.outside="if (openProductPicker === {{ $index }}) openProductPicker = null">
                                <button type="button" class="bw-raw-select flex h-11 w-full min-w-0 items-center justify-between gap-3 rounded-2xl bg-[#fbfaf7] text-left" aria-haspopup="listbox" x-bind:aria-expanded="openProductPicker === {{ $index }}" x-on:click="openProductPicker = openProductPicker === {{ $index }} ? null : {{ $index }}">
                                    <span class="truncate">{{ $selectedProduct instanceof \App\Models\Product ? $selectedProduct->name.' ('.$selectedProduct->barcode.')' : __('ui.meal_form.select_product') }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>

                                <template x-if="openProductPicker === {{ $index }}">
                                    <div class="absolute left-0 top-full z-50 mt-1 max-h-72 w-fit min-w-full max-w-[min(32rem,calc(100vw-2rem))] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg" role="listbox">
                                        <template x-for="product in productOptions" :key="product.id">
                                            <div class="flex w-full min-w-0 cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-slate-100" role="option" x-on:click="$wire.selectProduct({{ $index }}, product.id); openProductPicker = null">
                                                <span class="min-w-0 flex-1 truncate text-sm text-slate-700" x-text="`${product.name} (${product.barcode})`"></span>
                                                <button type="button" class="ml-auto shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600" x-bind:aria-label="removeProductLabel.replace(':product', product.name)" x-on:click.stop="productToRemove = product; openProductPicker = null; showModal('remove-product-confirmation')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <button wire:click="removeIngredient({{ $index }})" type="button" @disabled(count($ingredients) === 1) class="mt-0 flex size-11 shrink-0 items-center justify-center rounded-2xl text-gray-300 hover:bg-[#fffbfa] hover:text-[#eecdc9] max-[575px]:flex min-[576px]:hidden disabled:opacity-40" aria-label="{{ __('ui.meal_form.remove_ingredient') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="size-6 stroke-current">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="w-24 shrink-0">
                            <x-bladewind::input name="ingredient_quantity_{{ $index }}" id="ingredient_quantity_{{ $index }}" wire:model.blur="ingredients.{{ $index }}.quantity" class="h-11 rounded-2xl bg-[#fbfaf7] w-full" numeric="true" placeholder="{{ __('ui.meal_form.quantity') }}" required />
                        </div>

                        <select wire:model="ingredients.{{ $index }}.unit" id="ingredient_unit_{{ $index }}" aria-label="{{ __('ui.meal_form.unit') }}" class="bw-raw-select h-11 w-20 shrink-0 rounded-2xl bg-[#fbfaf7]">
                            <option value="g">g</option>
                            <option value="ml">ml</option>
                        </select>

                        <button wire:click="removeIngredient({{ $index }})" type="button" @disabled(count($ingredients) === 1) class="hidden size-11 shrink-0 items-center justify-center rounded-2xl text-gray-300 hover:bg-[#fffbfa] hover:text-[#eecdc9] min-[576px]:flex disabled:opacity-40" aria-label="{{ __('ui.meal_form.remove_ingredient') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="size-6 stroke-current">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>

                        {{-- TODO: Add nova-badge.blade.php --}}

                        @if ($detail['product'] !== null)
                            <div class="-mt-3 flex w-full basis-full min-w-0 flex-nowrap items-start gap-1.5 overflow-x-auto max-[575px]:flex-wrap rounded-2xl border border-slate-200 bg-gradient-to-r from-slate-50 to-white px-2 py-2 shadow-sm" aria-live="polite">
                                @foreach ($detail['nutrients'] as $nutrientName => $nutrient)
                                    <div class="flex min-w-0 flex-1 flex-col items-center rounded-xl border border-slate-100 bg-white px-1.5 py-2 text-center max-[575px]:basis-[30%] max-[575px]:flex-none">
                                        <p class="truncate text-[10px] font-medium text-slate-500">{{ __("ui.meals.nutriments.$nutrientName") }}</p>
                                        <p class="mt-1 whitespace-nowrap text-xs font-semibold text-slate-900">
                                            {{ $nutrient['value'] === null ? '-' : number_format($nutrient['value'], 2, ',', '').' '.$nutrient['unit'] }}
                                        </p>
                                        @if ($nutrient['estimated'])
                                            <p class="mt-0.5 text-[9px] text-amber-700">{{ __('ui.scanner.estimated') }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @error("ingredients.$index.product_id")
                            <p class="w-full text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <x-bladewind::modal name="remove-product-confirmation" size="small" show_action_buttons="false" show_close_icon="true">
                    <div class="mb-4 -mt-3">
                        <h3 class="text-xl font-bold text-slate-900">{{ __('ui.meal_form.remove_product_title') }}</h3>
                        <p class="text-slate-500"><span x-text="productToRemove?.name"></span> {{ __('ui.meal_form.remove_product_message') }}</p>
                    </div>

                    <div class="mt-3 flex flex-col gap-3 sm:flex-row">
                        <button type="button" onclick="hideModal('remove-product-confirmation')" x-on:click="productToRemove = null" class="flex-1 rounded-xl border border-slate-300 px-2 py-2 font-medium text-slate-700 transition-colors hover:bg-slate-50">
                            {{ __('ui.common.cancel') }}
                        </button>
                        <button type="button" x-on:click="if (productToRemove) { const productId = productToRemove.id; $wire.removeProductFromCatalog(productId).then(() => { productOptions = productOptions.filter((product) => product.id !== productId); productToRemove = null; hideModal('remove-product-confirmation') }) }" class="flex-1 rounded-xl bg-red-600 px-4 py-2 font-medium text-white transition-colors hover:bg-red-700">
                            {{ __('ui.common.delete') }}
                        </button>
                    </div>
                </x-bladewind::modal>
            </div>

            <x-nutriments-total :nutriments="$totalNutriments" />

            <div class="flex gap-4 items-start justify-end mt-2">
                <a href="{{ route('meals.index') }}" class="rounded-xl border border-slate-300 px-4 py-3 text-[0.8rem] font-medium text-slate-700 transition-colors hover:bg-slate-50">
                    {{ __('ui.meals.cancel') }}
                </a>
                <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-[#4f39f6] px-4 py-3 font-medium text-[0.8rem] text-white transition-colors hover:bg-[#402bd8] disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">{{ __('ui.meals.save') }}</span>
                    <span wire:loading wire:target="save">{{ __('ui.meals.saving') }}</span>
                </button>
            </div>
        </form>
    </section>
</main>
