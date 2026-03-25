<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test básico de la aplicación.
 * Reemplaza el ExampleTest original que no tenía RefreshDatabase.
 */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function the_application_returns_a_successful_response(): void
    {
        // La home carga Product::all() así que necesita RefreshDatabase
        // con SQLite en memoria. Sin productos devuelve 200 igualmente.
        $this->get('/')->assertStatus(200);
    }

    /** @test */
    public function la_pagina_de_market_es_accesible(): void
    {
        $this->get('/market')->assertStatus(200);
    }

    /** @test */
    public function la_pagina_de_login_es_accesible(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    /** @test */
    public function la_pagina_de_registro_es_accesible(): void
    {
        $this->get('/register')->assertStatus(200);
    }
}
