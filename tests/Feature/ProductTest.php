<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_be_created_through_controller(): void
    {
        $response = $this->post('/products', [
            'name' => 'Laptop',
            'price' => 15000000,
            'stock' => 10,
        ]);

        $response->assertRedirect('/products');

        $this->assertDatabaseHas('products', [
            'name' => 'Laptop',
            'price' => 15000000,
            'stock' => 10,
        ]);
    }

    public function test_products_can_be_displayed(): void
    {
        Product::factory()->create([
            'name' => 'Laptop',
            'price' => 15000000,
            'stock' => 10,
        ]);

        $response = $this->get('/products');

        $response->assertOk();

        $response->assertViewIs('products.index');

        $response->assertViewHas('products');

        $response->assertSee('Laptop');
    }

    public function test_product_can_be_updated_through_controller(): void
    {
        $product = Product::factory()->create([
            'name' => 'Laptop',
            'price' => 15000000,
            'stock' => 10,
        ]);

        $response = $this->put("/products/{$product->id}", [
            'name' => 'MacBook Pro',
            'price' => 25000000,
            'stock' => 5,
        ]);

        $response->assertRedirect('/products');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'MacBook Pro',
            'price' => 25000000,
            'stock' => 5,
        ]);
    }

    public function test_product_can_be_deleted_through_controller(): void
    {
        $product = Product::factory()->create([
            'name' => 'Laptop',
            'price' => 15000000,
            'stock' => 10,
        ]);

        $response = $this->delete("/products/{$product->id}");

        $response->assertRedirect('/products');

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }
}