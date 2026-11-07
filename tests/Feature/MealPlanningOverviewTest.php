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
        [$weekday, $day] = explode(' ', $today);
        $view->assertSeeInOrder(['aria-current="date"', $weekday, $day], false);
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

        $view = $this->view('meals.index', ['meals' => new Collection]);

        $view->assertSeeInOrder(['Week plannen', 'Nieuwe maaltijd', 'Deze week', 'Mijn maaltijden']);
        $view->assertSee(route('meals.weeks.create'))->assertSee(route('meals.create'));
        $view->assertDontSeeText(['Your saved meals', 'Slim voorbereid']);
    }

    public function test_week_layout_has_day_assignments_portions_and_a_prep_date_with_saving_enabled(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->make()->setRelation('meals', new Collection));
        $meal = Meal::factory()->make(['id' => 'saved-meal', 'name' => '<script>Recipe</script>']);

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
        $view->assertSee('name="entries[1][servings]" x-model.number="portions" value="1"', false);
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

    public function test_create_meal_renders_the_livewire_form_without_a_prep_day(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('meals.create'));

        $response->assertOk()->assertSeeText(['Nieuwe maaltijd', 'Naam van de maaltijd', 'Voeg de ingrediënten voor één portie toe.', 'Ingrediënt toevoegen', 'Opslaan'])
            ->assertSee('wire:submit="save"', false)
            ->assertSee(route('meals.index'))
            ->assertDontSee('name="servings"', false)
            ->assertDontSee('prep_day', false)
            ->assertDontSee('prepDay', false);
        $user->delete();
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
