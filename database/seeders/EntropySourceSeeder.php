<?php

namespace Database\Seeders;

use App\Models\EntropySource;
use Illuminate\Database\Seeder;

class EntropySourceSeeder extends Seeder
{
    public function run(): void
    {
        EntropySource::updateOrCreate(
            ['name' => 'lava_lamp'],
            [
                'description' => 'Camara apuntando a lampara de lava',
                'is_active'   => true,
            ]
        );
    }
}
