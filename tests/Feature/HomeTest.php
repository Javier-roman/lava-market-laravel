<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test básico de que la aplicación arranca correctamente.
 * Reemplaza el ExampleTest original que no usaba RefreshDatabase.
 */
class HomeTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function la_home_carga_correctamente(): void
    {
        $this->get('/')->assertOk();
    }

    /** @test */
    public function la_home_con_productos_carga_correctamente(): void
    {
        Product::factory(3)->create();

        $this->get('/')->assertOk();
    }

    /** @test */
    public function el_market_carga_correctamente(): void
    {
        $this->get(route('products.index'))->assertOk();
    }
}
