<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class WeeklyPlanningCalendar extends Component
{
    public string $selectedWeek = '';

    public string $datePicker = '';

    #[Locked]
    public string $selectedDate = '';

    public function mount(): void
    {
        $this->goToToday();

        $date = request()->query('date');

        if ($date !== null && Validator::make(['date' => $date], ['date' => ['required', 'date_format:Y-m-d']])->passes()) {
            $this->datePicker = $date;
            $this->updatedDatePicker();
        }
    }

    public function previousWeek(): void
    {
        $this->selectedWeek = $this->selectedWeekStart()->subWeek()->format('o-\WW');
    }

    public function nextWeek(): void
    {
        $this->selectedWeek = $this->selectedWeekStart()->addWeek()->format('o-\WW');
    }

    public function goToToday(): void
    {
        $today = CarbonImmutable::now();
        $this->selectedWeek = $today->format('o-\WW');
        $this->selectedDate = $today->toDateString();
        $this->datePicker = $this->selectedDate;
    }

    public function selectDay(int $day): void
    {
        if ($day >= 1 && $day <= 7) {
            $this->selectedDate = $this->selectedWeekStart()->addDays($day - 1)->toDateString();
            $this->datePicker = $this->selectedDate;
        }
    }

    public function updatedDatePicker(): void
    {
        if (Validator::make(['date' => $this->datePicker], ['date' => ['required', 'date_format:Y-m-d']])->fails()) {
            $this->datePicker = $this->selectedDate;

            return;
        }

        $this->selectedDate = $this->datePicker;
        $this->selectedWeek = CarbonImmutable::parse($this->selectedDate)->format('o-\WW');
    }

    public function updatedSelectedWeek(): void
    {
        $this->selectedWeek = $this->selectedWeekStart()->format('o-\WW');
    }

    public function render(): View
    {
        $today = CarbonImmutable::now()->locale('nl')->startOfDay();
        $weekStart = $this->selectedWeekStart();
        $currentWeekStart = $today->startOfWeek(CarbonInterface::MONDAY);
        $isCurrentWeek = $weekStart->isSameDay($currentWeekStart);
        $selectedMealDate = CarbonImmutable::parse($this->selectedDate)->locale('nl');
        $user = auth()->user();
        $selectedWeekStart = $selectedMealDate->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        $menus = $user instanceof User && $user->exists
            ? $user->weekMenus()->whereIn('week_start', [$weekStart->toDateString(), $selectedWeekStart])->get()->keyBy('week_start')
            : collect();
        $viewedMenu = $menus->get($weekStart->toDateString());
        $selectedMenu = $menus->get($selectedWeekStart);
        $mealsByDay = collect($viewedMenu?->entries ?? [])
            ->groupBy(fn (array $entry): string => CarbonImmutable::parse($entry['date'])->format('l'));
        // A prep date can fall outside its own week, and several menus can share one.
        $prepDates = $user instanceof User && $user->exists
            ? $user->weekMenus()->whereBetween('prep_date', [$weekStart->toDateString(), $weekStart->addDays(6)->toDateString()])->pluck('prep_date')->unique()->values()
            : collect();
        $selectedPrepMenus = $user instanceof User && $user->exists
            ? $user->weekMenus()->where('prep_date', $this->selectedDate)->orderBy('week_start')->get()
            : collect();

        return view('livewire.weekly-planning-calendar', [
            'today' => $today,
            'weekStart' => $weekStart,
            'isCurrentWeek' => $isCurrentWeek,
            'mealsByDay' => $mealsByDay,
            'selectedMealDate' => $selectedMealDate,
            'selectedMeals' => $selectedMenu?->mealsForDate($this->selectedDate) ?? collect(),
            'viewedMenu' => $viewedMenu,
            'selectedMenu' => $selectedMenu,
            'prepDates' => $prepDates,
            'selectedPrepMenus' => $selectedPrepMenus,
        ]);
    }

    private function selectedWeekStart(): CarbonImmutable
    {
        $currentWeek = CarbonImmutable::now()->locale('nl')->startOfWeek(CarbonInterface::MONDAY)->startOfDay();

        if (! preg_match('/^([1-9][0-9]{3})-W(0[1-9]|[1-4][0-9]|5[0-3])$/D', $this->selectedWeek, $matches)) {
            return $currentWeek;
        }

        $weekStart = $currentWeek->setISODate((int) $matches[1], (int) $matches[2], 1);

        return $weekStart->format('o-\WW') === $this->selectedWeek ? $weekStart : $currentWeek;
    }
}
