<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'admin',     'label' => 'Administrador'],
            ['name' => 'support',   'label' => 'Soporte'],
            ['name' => 'moderator', 'label' => 'Moderador'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], ['label' => $role['label']]);
        }
    }
}
