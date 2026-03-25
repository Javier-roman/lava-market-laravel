<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run()
    {
        Product::create([
            'name' => 'LAVA_BARBER_PRO',
            'slug' => Str::slug('LAVA_BARBER_PRO'),
            'description' => 'Sistema de agenda y gestión de citas para barberías. Docker-Ready.',
            'category' => 'Barbería',
            'price' => 49.99,
            'docker_image' => 'lavacore/barber-agenda:latest',
        ]);

        Product::create([
            'name' => 'STOCK_MASTER_LAVA',
            'slug' => Str::slug('STOCK_MASTER_LAVA'),
            'description' => 'Control de inventario y almacén en tiempo real con microservicios.',
            'category' => 'Almacén',
            'price' => 75.00,
            'docker_image' => 'lavacore/stock-manager:v2',
        ]);
    }
}