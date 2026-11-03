<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Tests\TestCase;

final class ProductControllerTest extends TestCase
{
    private const string BARCODE = '8711111111111';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->make());
    }

    public function test_back_link_returns_to_the_same_search(): void
    {
        $response = $this->get(route('products.show', [self::BARCODE, 'q' => 'yoghurt']));

        $response->assertOk()->assertSee(route('products.index', ['q' => 'yoghurt']));
    }

    public function test_back_link_without_search_goes_to_the_empty_search_page(): void
    {
        $response = $this->get(route('products.show', self::BARCODE));

        $response->assertOk()->assertDontSee(route('products.index').'?q=', false);
    }
}
