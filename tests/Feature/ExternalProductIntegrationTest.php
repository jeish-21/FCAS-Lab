<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ExternalProductIntegrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_external_product_page_requires_authentication(): void
    {
        $this->get(route('external-products.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_ten_products_from_dummyjson(): void
    {
        $products = [];

        for ($id = 1; $id <= 12; $id++) {
            $products[] = [
                'id' => $id,
                'title' => 'Remote product '.$id,
                'price' => 10 + $id,
            ];
        }

        Http::fake([
            'https://dummyjson.com/products*' => Http::response([
                'products' => $products,
            ]),
        ]);

        $user = User::factory()->create([
            'role' => 'student',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($user)
            ->get(route('external-products.index'));

        $response
            ->assertOk()
            ->assertSee('Product ID')
            ->assertSee('Name')
            ->assertSee('Remote product 1')
            ->assertSee('Remote product 10')
            ->assertDontSee('Remote product 11')
            ->assertSee('$11.00');

        $this->assertSame(11, substr_count($response->getContent(), '<tr>'));

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === 'https://dummyjson.com/products?limit=10');
    }

    public function test_upstream_http_errors_show_a_friendly_message_and_are_logged(): void
    {
        Http::fake([
            'https://dummyjson.com/products*' => Http::response([
                'message' => 'Sensitive upstream details',
            ], 503),
        ]);
        Log::shouldReceive('warning')->once();

        $user = User::factory()->create([
            'role' => 'student',
            'status' => 'approved',
        ]);

        $this->actingAs($user)
            ->get(route('external-products.index'))
            ->assertStatus(502)
            ->assertSee('Products are temporarily unavailable')
            ->assertDontSee('Sensitive upstream details');
    }

    public function test_connection_failures_show_a_friendly_message_and_are_logged(): void
    {
        Http::fake([
            'https://dummyjson.com/products*' => Http::failedConnection(),
        ]);
        Log::shouldReceive('warning')->once();

        $user = User::factory()->create([
            'role' => 'student',
            'status' => 'approved',
        ]);

        $this->actingAs($user)
            ->get(route('external-products.index'))
            ->assertStatus(503)
            ->assertSee('Products are temporarily unavailable');
    }
}
