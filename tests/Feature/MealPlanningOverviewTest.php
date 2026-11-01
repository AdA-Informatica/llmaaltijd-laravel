<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PrepDay;
use App\Models\Meal;
use App\Models\User;
use App\Models\WeekMenu;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class MealPlanningOverviewTest extends TestCase
{
    #[TestWith(['2026-10-27 12:00:00', 'di. 27', 'Dinsdag 27 oktober'])]
    #[TestWith(['2026-11-01 12:00:00', 'zo. 1', 'Zondag 1 november'])]
    #[TestWith(['2026-11-02 00:00:00', 'ma. 2', 'Maandag 2 november'])]
    public function test_calendar_defaults_to_today_including_week_rollover(
        string $date,
        string $today,
        string $heading,
    ): void {
        $this->travelTo(CarbonImmutable::parse($date, 'Europe/Amsterdam'));

        $view = $this->blade('<x-weekly-progress />');

        $view->assertSeeText($heading);
        $view->assertSeeInOrder(['aria-current="date"', $today], false);
        $view->assertSeeText(['Geen maaltijd gepland voor deze dag.']);
    }

    public function test_calendar_omits_progress_and_day_status_labels(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-27 12:00:00', 'Europe/Amsterdam'));

        $view = $this->blade('<x-weekly-progress />');

        $view->assertDontSeeText(['De voortgang van je week', 'dagen voorbij', 'Nog geen weekmenu gepland', 'Voorbereidingsdag voor volgende week', 'Voorbij', 'Vandaag', 'Komend']);
        $view->assertDontSee('wire:click="goToToday"', false);
    }

    public function test_overview_shows_week_progress_and_cards_without_saved_meals(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->make()->setRelation('meals', new Collection));

        $view = $this->view('meals.index');

        $view->assertSeeInOrder(['Deze week', 'Week plannen', 'Maaltijd maken']);
        $view->assertSee(route('meals.weeks.create'))->assertSee(route('meals.create'));
        $view->assertDontSeeText(['Your saved meals', 'Slim voorbereid']);
    }

    public function test_week_layout_has_day_assignments_portions_and_a_prep_date_with_saving_enabled(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->make()->setRelation('meals', new Collection));
        $meal = Meal::factory()->make(['id' => 'saved-meal', 'name' => '<script>Recipe</script>', 'servings' => 4]);

        $view = $this->view('meals.week-create', [
            'meals' => collect([$meal]),
            'week' => WeekMenu::factory()->make(['user_id' => 'layout-user', 'week_start' => '2026-11-02', 'prep_date' => '2026-11-01', 'entries' => []]),
            'prepDays' => PrepDay::options(),
            'formEntries' => [['day' => 1, 'meal_id' => 'saved-meal', 'servings' => 4]],
            'errors' => new ViewErrorBag,
        ]);

        $view->assertSeeText(['Week en voorbereidingsdag', 'Kies je maaltijden', 'Porties', 'Maandag', 'Zondag']);
        $view->assertSee('name="prep_date"', false)->assertSee('value="2026-11-02"', false);
        $view->assertSee('value="4"', false)->assertSee('name="entries[0][meal_id]"', false);
        $view->assertSee('<script>Recipe</script>')->assertDontSee('<script>Recipe</script>', false);
        $view->assertSee('type="submit"', false)->assertDontSeeText('Opslaan is nog niet beschikbaar in dit voorbeeld.');
    }

    public function test_week_layout_guides_users_without_meals_to_create_one(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->make()->setRelation('meals', new Collection));

        $view = $this->view('meals.week-create', [
            'meals' => collect(),
            'week' => WeekMenu::factory()->make(['user_id' => 'layout-user', 'week_start' => '2026-11-02', 'prep_date' => '2026-11-01', 'entries' => []]),
            'prepDays' => PrepDay::options(),
            'formEntries' => [['day' => 1, 'meal_id' => 'saved-meal', 'servings' => 4]],
            'errors' => new ViewErrorBag,
        ]);

        $view->assertSeeText('Begin met je eerste maaltijd')->assertSee(route('meals.create'));
    }

    public function test_create_meal_renders_the_existing_submission_fields_and_ingredient_editor(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->make())->get(route('meals.create'));

        $response->assertOk()->assertSeeText(['Naam van de maaltijd', 'Ingrediënt toevoegen', 'Opslaan'])
            ->assertSee('action="'.route('meals.store').'"', false)
            ->assertDontSee('name="prep_day"', false)
            ->assertDontSee('name="servings"', false)
            ->assertDontSee('name="ingredient_label_0"', false)
            ->assertDontSee('name="ingredient_quantity_0"', false)
            ->assertDontSee('name="ingredient_unit_0"', false)
            ->assertSee('data-add-ingredient', false)
            ->assertSee('data-ingredient-template', false);
    }

    public function test_create_meal_restores_input_after_validation_errors(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->make())->withSession(['_old_input' => [
            'name' => 'Tomatensoep',
            'servings' => 3,
            'prep_day' => 'Friday',
            'ingredients' => [['label' => 'Tomaten', 'quantity' => 500, 'unit' => 'g']],
        ]])->get(route('meals.create'));

        $response->assertOk()->assertSee('value="Tomatensoep"', false)
            ->assertSee('value="Tomaten"', false)
            ->assertSee('value="500"', false);
    }

    #[TestWith(['meals.index'])]
    #[TestWith(['meals.weeks.create'])]
    #[TestWith(['meals.create'])]
    public function test_planning_pages_require_authentication(string $route): void
    {
        $response = $this->get(route($route));

        $response->assertRedirectToRoute('login');
    }
}
