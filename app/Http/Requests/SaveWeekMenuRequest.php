<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Meal;
use App\Models\WeekMenu;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveWeekMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        $week = $this->route('week');

        if ($week instanceof WeekMenu && (string) $week->user_id !== (string) $this->user()->getKey()) {
            abort(404);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('entries'))) {
            $this->merge(['entries' => collect($this->input('entries'))
                ->filter(fn (mixed $entry): bool => ! is_array($entry) || ! in_array($entry['meal_id'] ?? null, [null, ''], true))
                ->values()->all()]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $week = $this->route('week');
        $uniqueWeek = Rule::unique(WeekMenu::class, 'week_start')->where('user_id', (string) $this->user()->getKey());

        if ($week instanceof WeekMenu) {
            $uniqueWeek->ignore($week);
        }

        return [
            'week_start' => ['bail', 'required', 'date_format:Y-m-d', function (string $attribute, mixed $value, Closure $fail): void {
                if (CarbonImmutable::parse($value)->dayOfWeekIso !== 1) {
                    $fail(__('messages.week_menus.validation.monday'));
                }
            }, $uniqueWeek],
            'prep_date' => ['required', 'date_format:Y-m-d'],
            'entries' => ['required', 'array', 'min:1', 'max:7'],
            'entries.*' => ['array:day,meal_id,servings'],
            'entries.*.day' => ['required', 'integer', 'between:1,7', 'distinct'],
            'entries.*.meal_id' => ['required', 'string', Rule::exists(Meal::class, 'id')->where('user_id', (string) $this->user()->getKey())],
            'entries.*.servings' => ['required', 'integer', 'between:1,'.WeekMenu::MAX_SERVINGS],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'week_start.required' => __('messages.week_menus.validation.week_required'),
            'week_start.date_format' => __('messages.week_menus.validation.week_invalid'),
            'week_start.unique' => __('messages.week_menus.validation.duplicate'),
            'prep_date.required' => __('messages.week_menus.validation.prep_required'),
            'prep_date.date_format' => __('messages.week_menus.validation.prep_invalid'),
            'entries.required' => __('messages.week_menus.validation.meals_required'),
            'entries.min' => __('messages.week_menus.validation.meals_required'),
            'entries.*.day.between' => __('messages.week_menus.validation.day_invalid'),
            'entries.*.day.distinct' => __('messages.week_menus.validation.day_duplicate'),
            'entries.*.meal_id.exists' => __('messages.week_menus.validation.meal_unavailable'),
            'entries.*.servings.required' => __('messages.week_menus.validation.servings'),
            'entries.*.servings.integer' => __('messages.week_menus.validation.servings'),
            'entries.*.servings.between' => __('messages.week_menus.validation.servings'),
        ];
    }
}
