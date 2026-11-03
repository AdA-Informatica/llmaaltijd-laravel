<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Models\Meal;
use App\Models\Product;
use App\Models\User;
use App\Models\WeekMenu;
use App\Services\WeekMenuService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class WeekMenuControllerTest extends TestCase
{
    /** @var list<string> */
    private array $userIds = [];

    /** @var list<string> */
    private array $productIds = [];

    protected function tearDown(): void
    {
        if ($this->userIds !== []) {
            WeekMenu::query()->whereIn('user_id', $this->userIds)->delete();
            Meal::query()->whereIn('user_id', $this->userIds)->delete();
            User::query()->whereIn('id', $this->userIds)->delete();
        }

        Product::query()->whereIn('id', $this->productIds)->delete();

        parent::tearDown();
    }

    public function test_guest_cannot_create_or_save_a_week_menu(): void
    {
        $this->get(route('meals.weeks.create'))->assertRedirectToRoute('login');
        $this->post(route('meals.weeks.store'), [])->assertRedirectToRoute('login');
    }

    public function test_saving_a_menu_stores_real_dates_portions_and_recipe_snapshots(): void
    {
        $user = $this->createUser();
        $meal = $this->createMeal($user);
        $payload = $this->payload($meal);
        $payload['user_id'] = 'untrusted-owner-id';
        $payload['entries'][] = ['day' => 5, 'meal_id' => (string) $meal->getKey(), 'servings' => 6];

        $response = $this->actingAs($user)->post(route('meals.weeks.store'), $payload);

        $week = $user->weekMenus()->sole();
        $response->assertRedirectToRoute('meals.index', ['date' => '2026-12-28'])
            ->assertSessionHas('status', 'Weekmenu opgeslagen.');
        $this->assertSame('2026-12-28', $week->week_start);
        $this->assertSame('2026-12-27', $week->prep_date);
        $this->assertSame(['2026-12-28', '2027-01-01'], array_column($week->entries, 'date'));
        $this->assertSame([2, 6], array_column($week->entries, 'servings'));
        $this->assertSame('Tomatensoep', $week->entries[0]['name']);
        $this->assertIsArray($week->getAttributes()['entries']);
        $this->assertSame(200.0, $week->mealsForDate('2026-12-28')->first()['products'][0]['amount']);
        $this->assertSame(60.0, $week->mealsForDate('2026-12-28')->first()['products'][1]['amount']);
        $this->assertSame(600.0, $week->mealsForDate('2027-01-01')->first()['products'][0]['amount']);
        $this->assertSame(100.0, $meal->fresh()->products[0]['amount']);

        $meal->update(['name' => 'Gewijzigd recept', 'products' => []]);
        $meal->delete();

        $this->assertSame('Tomatensoep', $week->fresh()->entries[0]['name']);
        $this->assertSame(200.0, $week->fresh()->mealsForDate('2026-12-28')->first()['products'][0]['amount']);
    }

    public function test_unselected_days_are_skipped_without_changing_their_planned_dates(): void
    {
        $user = $this->createUser();
        $meal = $this->createMeal($user);
        $payload = $this->payload($meal);
        $payload['entries'] = [
            ['day' => 1, 'meal_id' => '', 'servings' => ''],
            ['day' => 3, 'meal_id' => (string) $meal->getKey(), 'servings' => 3],
            ['day' => 7, 'meal_id' => null, 'servings' => 0],
        ];

        $response = $this->actingAs($user)->post(route('meals.weeks.store'), $payload);

        $response->assertRedirectToRoute('meals.index', ['date' => '2026-12-30']);
        $this->assertSame(['2026-12-30'], array_column($user->weekMenus()->sole()->entries, 'date'));
    }

    public function test_owner_can_edit_and_update_a_saved_menu(): void
    {
        $user = $this->createUser();
        $meal = $this->createMeal($user);
        $week = WeekMenu::factory()->for($user)->create(['week_start' => '2026-12-28']);
        $this->withoutVite();

        $this->actingAs($user)->get(route('meals.weeks.edit', $week))
            ->assertOk()->assertSeeText('Weekmenu bewerken')->assertSeeText('Tomatensoep');
        $response = $this->put(route('meals.weeks.update', $week), $this->payload($meal, ['prep_date' => '2026-12-26']));

        $response->assertRedirectToRoute('meals.index', ['date' => '2026-12-28'])
            ->assertSessionHas('status', 'Weekmenu bijgewerkt.');
        $this->assertSame(1, $user->weekMenus()->count());
        $this->assertSame('2026-12-26', $week->fresh()->prep_date);
        $this->assertSame((string) $meal->getKey(), $week->fresh()->entries[0]['meal_id']);
    }

    public function test_other_users_cannot_read_or_update_a_menu(): void
    {
        $owner = $this->createUser();
        $other = $this->createUser();
        $meal = $this->createMeal($other);
        $week = WeekMenu::factory()->for($owner)->create(['week_start' => '2026-12-28']);
        $before = $week->entries;

        $this->actingAs($other)->get(route('meals.weeks.edit', $week))->assertNotFound();
        $this->put(route('meals.weeks.update', $week), $this->payload($meal))->assertNotFound();

        $this->assertSame($before, $week->fresh()->entries);
    }

    public function test_a_meal_belonging_to_another_user_cannot_be_planned(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $meal = $this->createMeal($other);

        $response = $this->actingAs($user)->post(route('meals.weeks.store'), $this->payload($meal));

        $response->assertSessionHasErrors(['entries.0.meal_id' => 'Kies een beschikbare maaltijd uit je eigen verzameling.']);
        $this->assertSame(0, $user->weekMenus()->count());
    }

    public function test_create_form_only_offers_the_users_own_meals(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $this->createMeal($user);
        $this->createMeal($other)->update(['name' => 'Geheim recept']);
        $this->withoutVite();

        $response = $this->actingAs($user)->get(route('meals.weeks.create'));

        $response->assertOk()->assertSeeText('Tomatensoep')->assertDontSeeText('Geheim recept');
    }

    public function test_duplicate_weeks_are_rejected_but_other_users_can_plan_the_same_week(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $meal = $this->createMeal($user);
        $otherMeal = $this->createMeal($other);
        WeekMenu::factory()->for($user)->create(['week_start' => '2026-12-28']);

        $response = $this->actingAs($user)->post(route('meals.weeks.store'), $this->payload($meal));

        $response->assertSessionHasErrors(['week_start' => 'Je hebt al een weekmenu voor deze week. Bewerk het bestaande weekmenu.']);
        $this->assertSame(1, $user->weekMenus()->count());

        $this->actingAs($other)->post(route('meals.weeks.store'), $this->payload($otherMeal))->assertSessionHasNoErrors();
        $this->assertSame(1, $other->weekMenus()->count());
    }

    public function test_an_existing_week_opens_its_edit_form(): void
    {
        $user = $this->createUser();
        $week = WeekMenu::factory()->for($user)->create(['week_start' => '2026-12-28']);

        $response = $this->actingAs($user)->get(route('meals.weeks.create', ['week_start' => '2026-12-30']));

        $response->assertRedirectToRoute('meals.weeks.edit', $week);
    }

    public function test_unique_index_conflicts_become_a_validation_error(): void
    {
        $user = $this->createUser();
        $meal = $this->createMeal($user);
        WeekMenu::factory()->for($user)->create(['week_start' => '2026-12-28']);

        try {
            app(WeekMenuService::class)->save($user, $this->payload($meal));
            $this->fail('A duplicate menu should not be saved.');
        } catch (ValidationException $exception) {
            $this->assertSame(['week_start' => ['Je hebt al een weekmenu voor deze week. Bewerk het bestaande weekmenu.']], $exception->errors());
        }

        $this->assertSame(1, $user->weekMenus()->count());
    }

    #[TestWith(['week_start', null, 'week_start'])]
    #[TestWith(['week_start', 'invalid', 'week_start'])]
    #[TestWith(['week_start', '2026-12-29', 'week_start'])]
    #[TestWith(['prep_date', null, 'prep_date'])]
    #[TestWith(['prep_date', '2026-02-30', 'prep_date'])]
    #[TestWith(['entries', [], 'entries'])]
    #[TestWith(['entries', ['invalid'], 'entries.0'])]
    #[TestWith(['entries.0.day', 0, 'entries.0.day'])]
    #[TestWith(['entries.0.day', 8, 'entries.0.day'])]
    #[TestWith(['entries.0.servings', 0, 'entries.0.servings'])]
    #[TestWith(['entries.0.servings', WeekMenu::MAX_SERVINGS + 1, 'entries.0.servings'])]
    #[TestWith(['entries.0.servings', 1.5, 'entries.0.servings'])]
    #[TestWith(['entries.0.date', '2027-02-01', 'entries.0'])]
    #[TestWith(['entries.0.name', 'Client snapshot', 'entries.0'])]
    public function test_invalid_input_is_rejected_without_saving(string $field, mixed $value, string $error): void
    {
        $user = $this->createUser();
        $meal = $this->createMeal($user);
        $payload = $this->payload($meal);
        data_set($payload, $field, $value);

        $response = $this->actingAs($user)->post(route('meals.weeks.store'), $payload);

        $response->assertSessionHasErrors($error);
        $this->assertSame(0, $user->weekMenus()->count());
    }

    public function test_duplicate_days_are_rejected(): void
    {
        $user = $this->createUser();
        $meal = $this->createMeal($user);
        $payload = $this->payload($meal);
        $payload['entries'][] = $payload['entries'][0];

        $response = $this->actingAs($user)->post(route('meals.weeks.store'), $payload);

        $response->assertSessionHasErrors('entries.0.day');
        $this->assertSame(0, $user->weekMenus()->count());
    }

    public function test_dashboard_summarises_this_weeks_planning_nutrition_and_prep_score(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-30 12:00:00', 'Europe/Amsterdam'));
        $user = $this->createUser();
        $soup = $this->createMeal($user, 'Tomatensoep', energy: 300.0, prepScore: 80);
        $curry = $this->createMeal($user, 'Groentecurry', energy: 100.0, prepScore: 40);
        app(WeekMenuService::class)->save($user, $this->payload($soup, ['entries' => [
            ['day' => 1, 'meal_id' => (string) $soup->getKey(), 'servings' => 2],
            ['day' => 5, 'meal_id' => (string) $curry->getKey(), 'servings' => 6],
        ]]));
        $this->withoutVite();

        $response = $this->actingAs($user)->get(route('home.index'));

        $response->assertOk()
            ->assertViewHas('plannedDayCount', 2)
            ->assertViewHas('portionNutriments', fn (array $nutriments): bool => $nutriments['energy']['value'] === 150.0)
            ->assertViewHas('prepScore', 60)
            ->assertSee('Maandag 28 december: Tomatensoep', false)
            ->assertSee('Vrijdag 1 januari: Groentecurry', false)
            ->assertSeeTextInOrder([
                'Planning', '2 van de 7 dagen gepland', 'Nog open: wo 30, do 31, za 2, zo 3',
                'Volgende week · Week 1 · 2027', 'Nog niet gepland',
                'Voeding deze week', 'Energie', '150 kcal', 'Prep-score van je ingrediënten',
            ]);
    }

    public function test_dashboard_shows_the_next_prep_day_with_every_menu_prepared_that_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00:00', 'Europe/Amsterdam'));
        $user = $this->createUser();
        $soup = $this->createMeal($user);
        $service = app(WeekMenuService::class);
        $service->save($user, $this->payload($soup, ['week_start' => '2026-12-21', 'prep_date' => '2026-12-20']));
        $service->save($user, $this->payload($soup));
        $service->save($user, $this->payload($soup, ['week_start' => '2027-01-04', 'entries' => [
            ['day' => 1, 'meal_id' => (string) $soup->getKey(), 'servings' => 3],
            ['day' => 2, 'meal_id' => (string) $soup->getKey(), 'servings' => 4],
        ]]));
        $service->save($user, $this->payload($soup, ['week_start' => '2027-01-11', 'prep_date' => '2027-01-10']));
        $this->withoutVite();

        $response = $this->actingAs($user)->get(route('home.index'));

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Volgende voorbereidingsdag', 'Over 3 dagen · zondag 27 december', '9 porties om te bereiden',
                'Voorbereiding voor week 53 · 2026', 'Tomatensoep 2 porties',
                'Voorbereiding voor week 1 · 2027', 'Tomatensoep 7 porties',
            ])
            ->assertDontSeeText('Voorbereiding voor week 52')
            ->assertDontSeeText('Voorbereiding voor week 2');
    }

    public function test_dashboard_without_plans_invites_to_plan_the_week(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-30 12:00:00', 'Europe/Amsterdam'));
        $this->withoutVite();

        $response = $this->actingAs($this->createUser())->get(route('home.index'));

        $response->assertOk()
            ->assertViewHas('prepScore', null)
            ->assertSeeText([
                'Je hebt nog geen voorbereidingsdag gepland.',
                'Je hebt voor deze week nog niets gepland.',
                'Plan maaltijden voor deze week om hier je voedingswaarden te zien.',
            ])
            ->assertSee(route('meals.weeks.create', ['week_start' => '2026-12-28']), false);
    }

    public function test_dashboard_calendar_shows_todays_meal_and_prep_with_amounts_for_its_portions(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00:00', 'Europe/Amsterdam'));
        $user = $this->createUser();
        app(WeekMenuService::class)->save($user, $this->payload($this->createMeal($user), ['prep_date' => '2026-12-28']));
        $this->withoutVite();

        $response = $this->actingAs($user)->get(route('home.index'));

        $response->assertOk()
            ->assertSeeTextInOrder(['Maandag 28 december', 'Voorbereidingsdag', 'Tomatensoep', 'Tomaten 200', 'Bouillon 60']);
    }

    public function test_large_portion_counts_are_accepted(): void
    {
        $user = $this->createUser();
        $meal = $this->createMeal($user);

        $response = $this->actingAs($user)->post(route('meals.weeks.store'), $this->payload($meal, [
            'entries' => [['day' => 1, 'meal_id' => (string) $meal->getKey(), 'servings' => 250]],
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertSame(25000.0, $user->weekMenus()->sole()->mealsForDate('2026-12-28')->sole()['products'][0]['amount']);
    }

    public function test_dashboard_calendar_marks_todays_prep_for_next_weeks_menu(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-27 12:00:00', 'Europe/Amsterdam'));
        $user = $this->createUser();
        app(WeekMenuService::class)->save($user, $this->payload($this->createMeal($user)));
        $this->withoutVite();

        $response = $this->actingAs($user)->get(route('home.index'));

        $response->assertOk()
            ->assertSee('Zondag 27 december: Geen maaltijd, Voorbereidingsdag', false)
            ->assertSeeTextInOrder(['Zondag 27 december', 'Voorbereidingsdag', 'Voorbereiding voor week 53', 'Tomatensoep']);
    }

    private function createUser(): User
    {
        $user = User::factory()->create();
        $this->userIds[] = (string) $user->getKey();

        return $user;
    }

    private function createMeal(User $user, string $name = 'Tomatensoep', ?float $energy = null, ?int $prepScore = null): Meal
    {
        $tomatoId = '507f1f77bcf86cd799439021';

        if ($prepScore !== null) {
            $product = Product::query()->create(['barcode' => fake()->unique()->ean13(), 'name' => 'Tomaten', 'prep_score' => ['total' => $prepScore]]);
            $this->productIds[] = $tomatoId = (string) $product->getKey();
        }

        return Meal::factory()->for($user)->create([
            'name' => $name,
            'products' => [
                ['product_id' => $tomatoId, 'name' => 'Tomaten', 'amount' => 100.0, 'unit' => 'g'],
                ['product_id' => '507f1f77bcf86cd799439022', 'name' => 'Bouillon', 'amount' => 30.0, 'unit' => 'ml'],
            ],
            'nutriments' => $energy === null ? [] : ['energy' => ['value' => $energy, 'unit' => 'kcal', 'estimated' => false]],
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(Meal $meal, array $overrides = []): array
    {
        return array_replace([
            'week_start' => '2026-12-28', 'prep_date' => '2026-12-27',
            'entries' => [['day' => 1, 'meal_id' => (string) $meal->getKey(), 'servings' => 2]],
        ], $overrides);
    }
}
