<form wire:submit="save" class="space-y-6">
    @if ($errors->any())
        <x-bladewind::alert type="error" :show_close_icon="false">
            <p class="font-semibold">{{ __('ui.meals.not_saving_meal') }}</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-bladewind::alert>
    @endif

    <x-bladewind::card radius="xl" :has_shadow="false" :has_border="false" padding="p-4 sm:p-8" class="min-w-0 border border-slate-200 bg-white">
        <div>
            <x-bladewind::input name="name" wire:model="name" :selected_value="$name" :label="__('ui.meal_form.name')" :placeholder="__('ui.meal_form.name_placeholder')" maxlength="100" required="true" :add_clearing="false" />
        </div>

        <section class="mt-6 sm:mt-8" x-data="{ openProductPicker: null, productOptions: @js($productOptions), productToRemove: null, removeProductLabel: @js(__('ui.meal_form.remove_product')) }">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-slate-500">{{ __('ui.meal_form.ingredients_per_portion') }}</p>
                <x-bladewind::button type="secondary" outline="true" icon="plus" size="small" radius="medium" :uppercasing="false" class="w-full shrink-0 sm:w-auto [&_svg]:text-slate-600!" wire:click="addIngredient">{{ __('ui.meal_form.add_ingredient') }}</x-bladewind::button>
            </div>

            @if ($products->isEmpty())
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                    {{ __('ui.meals.products_empty_start') }} <a class="font-semibold underline" href="{{ route('products.index') }}">{{ __('ui.nav.products') }}</a> {{ __('ui.meals.products_empty_end') }}
                </p>
            @endif

            <div class="mt-6 space-y-3">
                @foreach ($ingredients as $index => $ingredient)
                    @php($detail = $ingredientDetails[$index] ?? ['product' => null, 'nutrients' => []])
                    @php($selectedProduct = $productsById->get($ingredient['product_id'] ?? ''))
                    <div wire:key="meal-ingredient-{{ $index }}" class="grid min-w-0 grid-cols-[minmax(0,1fr)_5rem_3rem] items-end gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_5rem_3rem] sm:p-4">
                        <div class="col-span-3 min-w-0 sm:col-span-1">
                            <span id="ingredient_product_label_{{ $index }}" class="mb-1 block text-xs text-slate-500">{{ __('ui.meal_form.ingredient') }}</span>
                            <div class="relative min-w-0" x-on:click.outside="if (openProductPicker === {{ $index }}) openProductPicker = null">
                                <button type="button" aria-labelledby="ingredient_product_label_{{ $index }}" aria-haspopup="listbox" x-bind:aria-expanded="openProductPicker === {{ $index }}" x-on:click="openProductPicker = openProductPicker === {{ $index }} ? null : {{ $index }}"
                                    class="flex min-h-12 w-full min-w-0 items-center justify-between gap-3 rounded-xl border border-slate-300 bg-white px-3 text-left text-sm focus:border-slate-500 focus:outline-none focus:ring-1 focus:ring-slate-500">
                                    <span @class(['truncate', 'text-slate-400' => ! $selectedProduct instanceof \App\Models\Product])>{{ $selectedProduct instanceof \App\Models\Product ? $selectedProduct->name : __('ui.meal_form.select_product') }}</span>
                                    <x-bladewind::icon name="chevron-down" class="size-4 shrink-0 text-slate-500" />
                                </button>

                                <template x-if="openProductPicker === {{ $index }}">
                                    <div class="absolute left-0 top-full z-50 mt-1 max-h-72 w-fit min-w-full max-w-[min(32rem,calc(100vw-2rem))] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg" role="listbox">
                                        <template x-for="product in productOptions" :key="product.id">
                                            <div class="flex w-full min-w-0 cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-slate-100" role="option" x-on:click="$wire.selectProduct({{ $index }}, product.id); openProductPicker = null">
                                                <span class="min-w-0 flex-1 truncate text-sm text-slate-700" x-text="`${product.name} (${product.barcode})`"></span>
                                                <button type="button" class="ml-auto shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600" x-bind:aria-label="removeProductLabel.replace(':product', product.name)" x-on:click.stop="productToRemove = product; openProductPicker = null; showModal('remove-product-confirmation')">
                                                    <x-bladewind::icon name="x-mark" class="size-4" />
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label for="ingredient_quantity_{{ $index }}" class="mb-1 block text-xs text-slate-500">{{ __('ui.meal_form.quantity') }}</label>
                            <x-bladewind::input name="ingredient_quantity_{{ $index }}" wire:model.live.blur="ingredients.{{ $index }}.quantity" :selected_value="$ingredient['quantity']" numeric="true" required="true" :add_clearing="false" />
                        </div>
                        <div class="min-w-0">
                            <label for="ingredient_unit_{{ $index }}" class="mb-1 block text-xs text-slate-500">{{ __('ui.meal_form.unit') }}</label>
                            <select wire:model="ingredients.{{ $index }}.unit" id="ingredient_unit_{{ $index }}" class="bw-raw-select min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-slate-500 focus:outline-none focus:ring-1 focus:ring-slate-500">
                                <option value="g">g</option>
                                <option value="ml">ml</option>
                            </select>
                        </div>
                        <div class="flex justify-end">
                            <x-bladewind::button type="secondary" color="red" outline="true" icon="trash" circular="true" size="small" radius="medium" class="min-h-12 min-w-12 [&_svg]:text-red-500!" wire:click="removeIngredient({{ $index }})" :aria-label="__('ui.meal_form.remove_ingredient')" />
                        </div>

                        @if ($detail['product'] !== null && $detail['nutrients'] !== [])
                            <div class="col-span-full flex min-w-0 flex-wrap gap-1.5 sm:flex-nowrap" aria-live="polite">
                                @foreach ($detail['nutrients'] as $nutrientName => $nutrient)
                                    <div class="flex min-w-0 basis-[30%] flex-col items-center rounded-lg bg-slate-50 px-1.5 py-2 text-center sm:flex-1 sm:basis-auto">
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
                            <p class="col-span-full text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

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
        </section>

        @if ($ingredients !== [])
            <x-nutriments-total :nutriments="$totalNutriments" />
        @endif

        <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:flex sm:justify-end">
            <x-bladewind::button tag="a" :href="route('meals.index')" type="secondary" outline="true" icon="x-mark" size="small" radius="medium" :uppercasing="false" class="inline-flex! min-h-11 min-w-0 items-center justify-center gap-2 [&>svg]:m-0! [&>span]:grow-0 [&_svg]:text-slate-600!">{{ __('ui.common.cancel') }}</x-bladewind::button>
            <x-bladewind::button can_submit="true" icon="check" size="small" radius="medium" :uppercasing="false" :disabled="$ingredients === []" wire:loading.attr="disabled" wire:target="save" class="inline-flex! min-h-11 min-w-0 items-center justify-center gap-2 [&>svg]:m-0! [&>span]:grow-0" :aria-label="__('ui.meals.save')">{{ __('ui.common.save') }}</x-bladewind::button>
        </div>
    </x-bladewind::card>
</form>
