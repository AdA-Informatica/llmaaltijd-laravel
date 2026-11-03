<?php

declare(strict_types=1);

namespace Tests\Feature\Livewire;

use App\Livewire\WeeklyPlanningCalendar;
use App\Models\Meal;
use App\Models\User;
use App\Models\WeekMenu;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class WeeklyPlanningCalendarTest extends TestCase
{
    /** @var list<string> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if ($this->userIds !== []) {
            WeekMenu::query()->whereIn('user_id', $this->userIds)->delete();
            Meal::query()->whereIn('user_id', $this->userIds)->delete();
            User::query()->whereIn('id', $this->userIds)->delete();
        }

        parent::tearDown();
    }

    private function createUser(): User
    {
        $user = User::factory()->create();
        $this->userIds[] = (string) $user->getKey();

        return $user;
    }

    /** @return array<string, mixed> */
    private function plannedEntry(Meal $meal, string $date): array
    {
        return [
            'date' => $date, 'meal_id' => (string) $meal->getKey(), 'name' => $meal->name,
            'servings' => 1,
            'products' => $meal->products,
        ];
    }

    public function test_meals_page_renders_the_calendar(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->make()->setRelation('meals', new Collection))->get(route('meals.index'));

        $response->assertOk()->assertSeeLivewire(WeeklyPlanningCalendar::class);
    }

    public function test_calendar_starts_on_this_week_with_today_in_the_date_picker(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class);

        $component->assertSet('selectedWeek', '2026-W44')
            ->assertSeeText('Deze week')
            ->assertSet('datePicker', '2026-10-28')
            ->assertSee('value="2026-10-28"', false)
            ->assertSee('Januari')
            ->assertSee('Maandag')
            ->assertDontSee('bladewind::bladewind.')
            ->assertSee('datetime="2026-10-28"', false)
            ->assertSee('aria-current="date"', false)
            ->assertSet('selectedDate', '2026-10-28');
    }

    #[TestWith(['2026-W44', 'nextWeek', '2026-W45', '2026-11-02'])]
    #[TestWith(['2026-W44', 'previousWeek', '2026-W43', '2026-10-19'])]
    #[TestWith(['2026-W53', 'nextWeek', '2027-W01', '2027-01-04'])]
    #[TestWith(['2027-W01', 'previousWeek', '2026-W53', '2026-12-28'])]
    public function test_arrows_navigate_weeks_including_the_iso_year_boundary(
        string $initialWeek,
        string $action,
        string $expectedWeek,
        string $expectedMonday,
    ): void {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)
            ->set('selectedWeek', $initialWeek)
            ->call($action);

        $component->assertSet('selectedWeek', $expectedWeek)
            ->assertSee('datetime="'.$expectedMonday.'"', false)
            ->assertDontSee('aria-current="date"', false)
            ->assertViewHas('selectedMeals', fn ($meals): bool => $meals->isEmpty());
    }

    public function test_changing_the_viewed_week_does_not_change_the_selected_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)->set('selectedWeek', '2026-W53');

        $component->assertSet('selectedWeek', '2026-W53')
            ->assertSee('datetime="2026-12-28"', false)
            ->assertSee('datetime="2027-01-03"', false)
            ->assertSeeText('Week 53 · 2026')
            ->assertViewHas('selectedMealDate', fn (CarbonImmutable $date): bool => $date->toDateString() === '2026-10-28');
    }

    #[TestWith(['2026-12-31', '2026-W53', 'Donderdag 31 december'])]
    #[TestWith(['2027-01-01', '2026-W53', 'Vrijdag 1 januari'])]
    #[TestWith(['2027-01-04', '2027-W01', 'Maandag 4 januari'])]
    public function test_date_picker_selects_the_date_and_displays_its_iso_week(string $date, string $week, string $heading): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)->set('datePicker', $date);

        $component->assertSet('selectedDate', $date)
            ->assertSet('selectedWeek', $week)
            ->assertSeeText($heading)
            ->assertSee('aria-pressed="true"', false);

        $component->call('nextWeek')->assertSet('selectedDate', $date)->assertSet('datePicker', $date);
    }

    #[TestWith([''])]
    #[TestWith(['not-a-date'])]
    #[TestWith(['2026-02-30'])]
    public function test_invalid_picker_dates_restore_the_existing_selection(string $date): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)->set('datePicker', $date);

        $component->assertSet('selectedDate', '2026-10-28')
            ->assertSet('datePicker', '2026-10-28')
            ->assertSet('selectedWeek', '2026-W44');
    }

    #[TestWith(['2026-W44'])]
    #[TestWith(['2027-W10'])]
    public function test_back_to_today_selects_today_and_hides_the_return_button(string $week): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)
            ->set('selectedWeek', $week)
            ->call('selectDay', 1)
            ->assertSee('aria-label="Terug naar vandaag"', false)
            ->assertSee('wire:click="goToToday"', false)
            ->call('goToToday');

        $component->assertSet('selectedWeek', '2026-W44')
            ->assertSeeText('Deze week')
            ->assertSee('aria-current="date"', false)
            ->assertSet('selectedDate', '2026-10-28')
            ->assertSet('datePicker', '2026-10-28')
            ->assertSeeText('Woensdag 28 oktober')
            ->assertDontSee('wire:click="goToToday"', false);
    }

    #[TestWith(['not-a-week'])]
    #[TestWith(['2025-W53'])]
    #[TestWith(['0000-W01'])]
    public function test_invalid_or_nonexistent_weeks_fall_back_to_this_week(string $week): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)->set('selectedWeek', $week);

        $component->assertSet('selectedWeek', '2026-W44')->assertSeeText('Deze week');
    }

    public function test_day_selection_shows_its_meal_details_and_defaults_to_today(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));
        $soup = Meal::factory()->make([
            'id' => 'monday-meal', 'name' => 'Wortelsoep', 'prep_day' => 'Monday',
            'products' => [['product_id' => 'carrot-product', 'name' => 'Wortelen', 'amount' => 400, 'unit' => 'g']],
        ]);
        $pasta = Meal::factory()->make([
            'id' => 'wednesday-meal', 'name' => 'Pasta', 'prep_day' => 'Wednesday',
            'products' => [['product_id' => 'tomato-product', 'name' => 'Tomaten', 'amount' => 200, 'unit' => 'g']],
        ]);
        $user = $this->createUser();
        WeekMenu::factory()->for($user)->create([
            'week_start' => '2026-10-26',
            'entries' => [$this->plannedEntry($soup, '2026-10-26'), $this->plannedEntry($pasta, '2026-10-28')],
        ]);

        $component = Livewire::actingAs($user)->test(WeeklyPlanningCalendar::class);

        $component->assertSet('selectedDate', '2026-10-28')
            ->assertSeeText(['Wortelsoep', 'Pasta', 'Woensdag 28 oktober', 'Tomaten'])
            ->assertDontSeeText('Wortelen')
            ->assertViewHas('selectedMeals', fn ($meals): bool => $meals->pluck('name')->all() === ['Pasta']);

        $component->call('selectDay', 1)
            ->assertSet('selectedDate', '2026-10-26')
            ->assertSet('datePicker', '2026-10-26')
            ->assertSeeText(['Maandag 26 oktober', 'Wortelen'])
            ->assertDontSeeText('Tomaten')
            ->assertViewHas('selectedMeals', fn ($meals): bool => $meals->pluck('name')->all() === ['Wortelsoep']);
    }

    public function test_selecting_an_empty_day_shows_a_day_specific_empty_state(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)->call('selectDay', 7);

        $component->assertSet('selectedDate', '2026-11-01')
            ->assertSeeText(['Zondag 1 november', 'Geen maaltijd gepland voor deze dag.']);
    }

    public function test_week_navigation_preserves_the_exact_selected_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)->call('selectDay', 5);

        $component->call('nextWeek')
            ->assertSet('selectedDate', '2026-10-30')
            ->assertSeeText('Vrijdag 30 oktober')
            ->assertDontSee('aria-pressed="true"', false)
            ->call('previousWeek')
            ->assertSet('selectedDate', '2026-10-30')
            ->assertSeeText('Vrijdag 30 oktober')
            ->set('selectedWeek', '2026-W53')
            ->assertSet('selectedDate', '2026-10-30')
            ->assertSeeText('Vrijdag 30 oktober')
            ->assertDontSee('aria-pressed="true"', false);
    }

    public function test_undated_meals_are_not_repeated_in_other_weeks(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));
        $meal = Meal::factory()->make(['id' => 'current-meal', 'name' => 'Pasta', 'prep_day' => 'Wednesday']);
        $user = $this->createUser();
        WeekMenu::factory()->for($user)->create([
            'week_start' => '2026-10-26',
            'entries' => [$this->plannedEntry($meal, '2026-10-28')],
        ]);

        $component = Livewire::actingAs($user)->test(WeeklyPlanningCalendar::class)->call('nextWeek');

        $component->assertSeeText(['Pasta', 'Woensdag 28 oktober'])
            ->assertSet('selectedDate', '2026-10-28')
            ->assertViewHas('mealsByDay', fn ($meals): bool => $meals->isEmpty())
            ->assertViewHas('selectedMeals', fn ($meals): bool => $meals->pluck('name')->all() === ['Pasta']);

        $component->call('selectDay', 3)
            ->assertSet('selectedDate', '2026-11-04')
            ->assertDontSeeText('Pasta')
            ->assertSeeText('Woensdag 4 november')
            ->assertViewHas('selectedMeals', fn ($meals): bool => $meals->isEmpty());
    }

    #[TestWith([0])]
    #[TestWith([8])]
    public function test_days_outside_the_week_do_not_change_selection(int $day): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));

        $component = Livewire::test(WeeklyPlanningCalendar::class)->call('selectDay', $day);

        $component->assertSet('selectedDate', '2026-10-28')->assertSeeText('Woensdag 28 oktober');
    }

    public function test_calendar_displays_saved_future_dates_while_preserving_the_selected_meal(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));
        $user = $this->createUser();
        $current = Meal::factory()->make(['id' => 'current', 'name' => 'Huidige soep']);
        $future = Meal::factory()->make(['id' => 'future', 'name' => 'Volgende curry']);
        WeekMenu::factory()->for($user)->create(['week_start' => '2026-10-26', 'entries' => [$this->plannedEntry($current, '2026-10-28')]]);
        $futureMenu = WeekMenu::factory()->for($user)->create(['week_start' => '2026-11-02', 'entries' => [$this->plannedEntry($future, '2026-11-04')]]);

        $component = Livewire::actingAs($user)->test(WeeklyPlanningCalendar::class)->call('nextWeek');

        $component->assertSeeText(['Huidige soep', 'Volgende curry'])
            ->assertSet('selectedDate', '2026-10-28')
            ->assertViewHas('selectedMeals', fn ($meals): bool => $meals->pluck('name')->all() === ['Huidige soep']);

        $component->call('selectDay', 3)
            ->assertSeeText('Volgende curry')
            ->assertDontSeeText('Huidige soep')
            ->assertSee(route('meals.weeks.edit', $futureMenu))
            ->assertSet('selectedDate', '2026-11-04');
    }

    public function test_prep_days_are_marked_and_list_every_menu_prepared_that_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));
        $user = $this->createUser();
        $other = $this->createUser();
        $soup = Meal::factory()->make(['id' => 'soup', 'name' => 'Wortelsoep']);
        $curry = Meal::factory()->make(['id' => 'curry', 'name' => 'Groentecurry']);
        WeekMenu::factory()->for($user)->create([
            'week_start' => '2026-11-02', 'prep_date' => '2026-11-01',
            'entries' => [$this->plannedEntry($soup, '2026-11-02'), $this->plannedEntry($soup, '2026-11-04')],
        ]);
        WeekMenu::factory()->for($user)->create([
            'week_start' => '2026-11-09', 'prep_date' => '2026-11-01',
            'entries' => [$this->plannedEntry($curry, '2026-11-10')],
        ]);
        WeekMenu::factory()->for($other)->create(['week_start' => '2026-11-16', 'prep_date' => '2026-10-29', 'entries' => []]);

        $component = Livewire::actingAs($user)->test(WeeklyPlanningCalendar::class);

        $component->assertViewHas('prepDates', fn ($dates): bool => $dates->all() === ['2026-11-01'])
            ->assertSee('Zondag 1 november: Geen maaltijd, Voorbereidingsdag', false)
            ->call('selectDay', 7)
            ->assertSeeTextInOrder(['Voorbereidingsdag', 'week 45', 'Wortelsoep', '2 porties', 'Voorbereidingsdag', 'week 46', 'Groentecurry', '1 portie'])
            ->call('selectDay', 4)
            ->assertDontSeeText('Voorbereidingsdag');
    }

    public function test_calendar_does_not_show_another_users_menu_or_unscheduled_recipes(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28 12:00:00', 'Europe/Amsterdam'));
        $user = $this->createUser();
        $other = $this->createUser();
        Meal::factory()->for($user)->create(['name' => 'Niet gepland', 'prep_day' => 'Wednesday']);
        $secret = Meal::factory()->make(['id' => 'private', 'name' => 'Andermans maaltijd']);
        WeekMenu::factory()->for($other)->create(['week_start' => '2026-10-26', 'entries' => [$this->plannedEntry($secret, '2026-10-28')]]);

        $component = Livewire::actingAs($user)->test(WeeklyPlanningCalendar::class);

        $component->assertDontSeeText(['Niet gepland', 'Andermans maaltijd'])
            ->assertViewHas('selectedMeals', fn ($meals): bool => $meals->isEmpty());
    }
}
