<form wire:submit="save" class="flex flex-col gap-4 sm:gap-6" novalidate>
    @if ($errors->any())
        <x-bladewind::alert type="error" :show_close_icon="false">
            <p class="font-semibold">{{ __('ui.meals.not_saving_meal') }}</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-bladewind::alert>
    @endif

    <x-card>
        <x-field :label="__('ui.meal_form.name')" for="name" error="name">
            <x-bladewind::input name="name" wire:model="name" :selected_value="$name" :placeholder="__('ui.meal_form.name_placeholder')" maxlength="100" autocomplete="off" enterkeyhint="done" required="true" :add_clearing="false" />
        </x-field>
    </x-card>

    <x-card :title="__('ui.meal_form.ingredients_title')" :description="__('ui.meal_form.ingredients_per_portion')">
        <div x-data="{ openProductPicker: null, productOptions: @js($productOptions), productToRemove: null, removeProductLabel: @js(__('ui.meal_form.remove_product')) }">
            @if ($products->isEmpty())
                <p class="mb-4 flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2.5 text-sm text-amber-900">
                    <x-bladewind::icon name="information-circle" class="mt-0.5 size-4 shrink-0" />
                    <span>{{ __('ui.meals.products_empty_start') }} <a class="font-semibold underline" href="{{ route('products.index') }}">{{ __('ui.nav.products') }}</a> {{ __('ui.meals.products_empty_end') }}</span>
                </p>
            @endif

            @if ($ingredients !== [])
                <ul class="flex flex-col gap-3">
                    @foreach ($ingredients as $index => $ingredient)
                        @php($detail = $ingredientDetails[$index] ?? ['product' => null, 'nutrients' => []])
                        @php($selectedProduct = $productsById->get($ingredient['product_id'] ?? ''))
                        <li wire:key="meal-ingredient-{{ $index }}" class="grid min-w-0 grid-cols-[minmax(0,1fr)_5.5rem_3rem] items-end gap-x-2 gap-y-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_5.5rem_3rem] sm:gap-x-3">
                            <div class="col-span-3 min-w-0 sm:col-span-1">
                                <span id="ingredient_product_label_{{ $index }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('ui.meal_form.ingredient') }}</span>
                                <div class="relative min-w-0" x-on:click.outside="if (openProductPicker === {{ $index }}) openProductPicker = null" x-on:keydown.escape="openProductPicker = null">
                                    <button type="button" aria-labelledby="ingredient_product_label_{{ $index }}" aria-haspopup="listbox" x-bind:aria-expanded="openProductPicker === {{ $index }}" x-on:click="openProductPicker = openProductPicker === {{ $index }} ? null : {{ $index }}"
                                        @class(['app-control flex w-full min-w-0 items-center justify-between gap-3 text-left', 'border-red-600!' => $errors->has("ingredients.$index.product_id")])>
                                        <span @class(['truncate', 'text-slate-500' => ! $selectedProduct instanceof \App\Models\Product])>{{ $selectedProduct instanceof \App\Models\Product ? $selectedProduct->name : __('ui.meal_form.select_product') }}</span>
                                        <x-bladewind::icon name="chevron-up-down" class="size-5 shrink-0 text-slate-500" />
                                    </button>

                                    <template x-if="openProductPicker === {{ $index }}">
                                        <div class="absolute inset-x-0 top-full z-30 mt-1 max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg sm:right-auto sm:w-max sm:min-w-full sm:max-w-md" role="listbox">
                                            <template x-for="product in productOptions" :key="product.id">
                                                <div class="flex min-h-12 w-full min-w-0 cursor-pointer items-center gap-2 rounded-lg px-3 hover:bg-slate-100" role="option" x-on:click="$wire.selectProduct({{ $index }}, product.id); openProductPicker = null">
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block truncate text-slate-900" x-text="product.name"></span>
                                                        <span class="block text-xs text-slate-500" x-text="product.barcode"></span>
                                                    </span>
                                                    <button type="button" class="flex size-10 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-700" x-bind:aria-label="removeProductLabel.replace(':product', product.name)" x-on:click.stop="productToRemove = product; openProductPicker = null; showModal('remove-product-confirmation')">
                                                        <x-bladewind::icon name="x-mark" class="size-4" />
                                                    </button>
                                                </div>
                                            </template>
                                            <p x-show="productOptions.length === 0" class="px-3 py-3 text-sm text-slate-600">{{ __('ui.meals.products_empty_start') }} {{ __('ui.nav.products') }} {{ __('ui.meals.products_empty_end') }}</p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="min-w-0">
                                <label for="ingredient_quantity_{{ $index }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('ui.meal_form.quantity') }}</label>
                                <input id="ingredient_quantity_{{ $index }}" type="text" inputmode="decimal" autocomplete="off" wire:model.live.blur="ingredients.{{ $index }}.quantity" value="{{ $ingredient['quantity'] }}"
                                    @error("ingredients.$index.quantity") aria-invalid="true" @enderror class="app-control w-full tabular-nums">
                            </div>

                            <div class="min-w-0">
                                <label for="ingredient_unit_{{ $index }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('ui.meal_form.unit') }}</label>
                                <select wire:model="ingredients.{{ $index }}.unit" id="ingredient_unit_{{ $index }}" class="bw-raw-select w-full">
                                    <option value="g">g</option>
                                    <option value="ml">ml</option>
                                </select>
                            </div>

                            <button type="button" wire:click="removeIngredient({{ $index }})" aria-label="{{ __('ui.meal_form.remove_ingredient') }}{{ $selectedProduct instanceof \App\Models\Product ? ': '.$selectedProduct->name : '' }}" class="flex size-12 items-center justify-center rounded-xl text-slate-500 hover:bg-red-50 hover:text-red-700">
                                <x-bladewind::icon name="trash" class="size-5" />
                            </button>

                            @if ($detail['product'] !== null && $detail['nutrients'] !== [])
                                <dl class="col-span-full grid grid-cols-3 gap-1.5 sm:grid-cols-6" aria-live="polite">
                                    @foreach ($detail['nutrients'] as $nutrientName => $nutrient)
                                        <div class="min-w-0 rounded-lg bg-slate-50 px-1.5 py-2 text-center">
                                            <dt class="truncate text-xs text-slate-600">{{ __("ui.meals.nutriments.$nutrientName") }}</dt>
                                            <dd class="mt-0.5 text-sm font-semibold whitespace-nowrap tabular-nums text-slate-900">
                                                {{ $nutrient['value'] === null ? '–' : number_format($nutrient['value'], 1, ',', '').' '.$nutrient['unit'] }}
                                            </dd>
                                            @if ($nutrient['estimated'])
                                                <dd class="text-[11px] font-medium text-amber-800">{{ __('ui.scanner.estimated') }}</dd>
                                            @endif
                                        </div>
                                    @endforeach
                                </dl>
                            @endif

                            @error("ingredients.$index.product_id")
                                <p class="col-span-full text-sm font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-button variant="secondary" icon="plus" wire:click="addIngredient" wire:loading.attr="disabled" wire:target="addIngredient" @class(['w-full', 'mt-3' => $ingredients !== []])>{{ __('ui.meal_form.add_ingredient') }}</x-button>

            <x-bladewind::modal name="remove-product-confirmation" size="small" show_action_buttons="false" show_close_icon="true">
                <div class="-mt-3 mb-4">
                    <h3 class="text-xl font-bold text-slate-900">{{ __('ui.meal_form.remove_product_title') }}</h3>
                    <p class="mt-1 text-slate-600"><span class="font-semibold text-slate-800" x-text="productToRemove?.name"></span> {{ __('ui.meal_form.remove_product_message') }}</p>
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-button variant="secondary" onclick="hideModal('remove-product-confirmation')" x-on:click="productToRemove = null">{{ __('ui.common.cancel') }}</x-button>
                    <x-button variant="danger" icon="trash" x-on:click="if (productToRemove) { const productId = productToRemove.id; $wire.removeProductFromCatalog(productId).then(() => { productOptions = productOptions.filter((product) => product.id !== productId); productToRemove = null; hideModal('remove-product-confirmation') }) }">{{ __('ui.common.delete') }}</x-button>
                </div>
            </x-bladewind::modal>
        </div>
    </x-card>

    @if ($ingredients !== [])
        <x-card>
            <x-nutriments-total :nutriments="$totalNutriments" />
        </x-card>
    @endif

    <x-action-bar>
        <x-button :href="route('meals.index')" variant="secondary">{{ __('ui.common.cancel') }}</x-button>
        <x-button submit icon="check" :disabled="$ingredients === []" wire:loading.attr="disabled" wire:target="save" :aria-label="__('ui.meals.save')">{{ __('ui.common.save') }}</x-button>
    </x-action-bar>
</form>
