<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PrepDay;
use App\Http\Requests\SaveWeekMenuRequest;
use App\Models\WeekMenu;
use App\Services\WeekMenuService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class WeekMenuController
{
    public function create(Request $request): View|RedirectResponse
    {
        $query = $request->validate(['week_start' => ['sometimes', 'date_format:Y-m-d']]);
        $weekStart = isset($query['week_start'])
            ? CarbonImmutable::parse($query['week_start'])->startOfWeek(CarbonInterface::MONDAY)
            : CarbonImmutable::now()->startOfWeek(CarbonInterface::MONDAY)->addWeek();
        $existing = $request->user()->weekMenus()->where('week_start', $weekStart->toDateString())->first();

        if ($existing instanceof WeekMenu) {
            return redirect()->route('meals.weeks.edit', $existing);
        }

        return view('meals.week-create', $this->formData($request, new WeekMenu([
            'week_start' => $weekStart->toDateString(), 'prep_date' => '', 'entries' => [],
        ])));
    }

    public function store(SaveWeekMenuRequest $request, WeekMenuService $service): RedirectResponse
    {
        $week = $service->save($request->user(), $request->validated());

        return redirect()->route('meals.index', ['date' => $week->entries[0]['date']])
            ->with('status', __('messages.week_menus.created'));
    }

    public function edit(Request $request, WeekMenu $week): View
    {
        $week = $request->user()->weekMenus()->findOrFail($week->getKey());

        return view('meals.week-create', $this->formData($request, $week));
    }

    public function update(SaveWeekMenuRequest $request, WeekMenu $week, WeekMenuService $service): RedirectResponse
    {
        $week = $request->user()->weekMenus()->findOrFail($week->getKey());
        $week = $service->save($request->user(), $request->validated(), $week);

        return redirect()->route('meals.index', ['date' => $week->entries[0]['date']])
            ->with('status', __('messages.week_menus.updated'));
    }

    /** @return array<string, mixed> */
    private function formData(Request $request, WeekMenu $week): array
    {
        return [
            'week' => $week,
            'meals' => $request->user()->meals()->orderBy('name')->get(),
            'prepDays' => PrepDay::options(),
            'formEntries' => collect($week->entries)->map(fn (array $entry): array => [
                'day' => CarbonImmutable::parse($entry['date'])->dayOfWeekIso,
                'meal_id' => $entry['meal_id'],
                'servings' => $entry['servings'],
            ])->all(),
        ];
    }
}
