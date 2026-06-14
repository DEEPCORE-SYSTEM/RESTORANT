<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            ['nombre' => 'mesero', 'descripcion' => 'Usuario encargado de atender mesas y tomar pedidos'],
            ['nombre' => 'cajero', 'descripcion' => 'Usuario que procesa los pagos y genera facturas'],
            ['nombre' => 'cocina', 'descripcion' => 'Usuario que recibe los pedidos y gestiona la preparación'],
            ['nombre' => 'supervisor', 'descripcion' => 'Usuario con permisos especiales de control'],
            ['nombre' => 'administrador', 'descripcion' => 'Encargado del sistema'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['nombre' => $role['nombre']],
                $role
            );
        }
    }
}
