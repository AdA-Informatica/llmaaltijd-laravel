@props(['index', 'ingredient' => []])

<div data-ingredient-row class="grid min-w-0 grid-cols-2 items-end gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] sm:p-4">
    <div class="min-w-0">
        <label for="ingredient_label_{{ $index }}" class="mb-1 block text-xs text-slate-500">{{ __('ui.meal_form.ingredient') }}</label>
        <x-bladewind::input name="ingredient_label_{{ $index }}" :selected_value="$ingredient['label'] ?? ''" autocomplete="off" required="true" :add_clearing="false" />
    </div>
    <div class="min-w-0">
        <label for="ingredient_quantity_{{ $index }}" class="mb-1 block text-xs text-slate-500">{{ __('ui.meal_form.quantity') }}</label>
        <x-bladewind::input name="ingredient_quantity_{{ $index }}" :selected_value="$ingredient['quantity'] ?? null" numeric="true" required="true" :add_clearing="false" />
    </div>
    <div class="min-w-0">
        <label for="ingredient_unit_{{ $index }}" class="mb-1 block text-xs text-slate-500">{{ __('ui.meal_form.unit') }}</label>
        <select name="ingredient_unit_{{ $index }}" id="ingredient_unit_{{ $index }}" class="bw-raw-select min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-slate-500 focus:outline-none focus:ring-1 focus:ring-slate-500">
            @foreach (['g', 'ml'] as $unit)
                <option value="{{ $unit }}" @selected(($ingredient['unit'] ?? 'g') === $unit)>{{ $unit }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex justify-end">
        <x-bladewind::button type="secondary" color="red" outline="true" icon="trash" circular="true" size="small" radius="medium" class="min-h-11 min-w-11 [&_svg]:text-red-500!" data-remove-ingredient :aria-label="__('ui.meal_form.remove_ingredient')" />
    </div>
</div>
