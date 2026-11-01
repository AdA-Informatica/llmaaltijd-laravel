<form action="{{ $action }}" method="POST" class="space-y-6" data-meal-form>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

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
            <x-bladewind::input name="name" :label="__('ui.meal_form.name')" :placeholder="__('ui.meal_form.name_placeholder')" :selected_value="old('name', $meal->name)" maxlength="100" required="true" :add_clearing="false" />
        </div>

        <section class="mt-6 sm:mt-8">
            <div class="flex sm:justify-end">
                <x-bladewind::button type="secondary" outline="true" icon="plus" size="small" radius="medium" :uppercasing="false" class="w-full shrink-0 sm:w-auto [&_svg]:text-slate-600!" data-add-ingredient>{{ __('ui.meal_form.add_ingredient') }}</x-bladewind::button>
            </div>

            <div class="mt-6 space-y-3" data-ingredient-list>
                @foreach (old('ingredients', $meal->ingredients) as $index => $ingredient)
                    <x-meal-ingredient-row :index="$index" :ingredient="$ingredient" />
                @endforeach
            </div>

            <template data-ingredient-template>
                <x-meal-ingredient-row index="__INDEX__" />
            </template>
        </section>

        <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:flex sm:justify-end">
            <x-bladewind::button tag="a" :href="route('meals.index')" type="secondary" outline="true" icon="x-mark" size="small" radius="medium" :uppercasing="false" class="inline-flex! min-h-11 min-w-0 items-center justify-center gap-2 [&>svg]:m-0! [&>span]:grow-0 [&_svg]:text-slate-600!">{{ __('ui.common.cancel') }}</x-bladewind::button>
            <x-bladewind::button can_submit="true" icon="check" size="small" radius="medium" :uppercasing="false" :disabled="count(old('ingredients', $meal->ingredients)) === 0" class="inline-flex! min-h-11 min-w-0 items-center justify-center gap-2 [&>svg]:m-0! [&>span]:grow-0" data-save-meal :aria-label="$submitLabel">{{ __('ui.common.save') }}</x-bladewind::button>
        </div>
    </x-bladewind::card>
</form>
