<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class UsuariosPermisosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
        $permisos = [
            
            'ver mesas',
            'abrir mesas',
            'crear pedidos',
            'editar pedidos',
            'enviar pedidos cocina',
            'solicitar cuenta',
            'transferir mesas',
            'liberar mesas',

            
            'ver cocina',
            'marcar preparando',
            'marcar listo',

            
            'ver barra',
            'marcar preparando barra',
            'marcar listo barra',

            
            'ver caja',
            'abrir caja',
            'cerrar caja',
            'ver historial caja',
            'procesar pagos',
            'aplicar descuentos',
            'dividir cuenta',
            'venta para llevar',

            
            'ver dashboard',
            'ver reportes',

            
            'ver productos',
            'crear productos',
            'editar productos',
            'eliminar productos',
            
            'ver categorias',
            'crear categorias',
            'editar categorias',
            'eliminar categorias',
            
            
            'ver usuarios',
            'crear usuarios',
            'editar usuarios',
            'eliminar usuarios',
            
            'ver roles',
            'crear roles',
            'editar roles',
            'eliminar roles',
            
            
            'ver mesas admin',
            'crear mesas',
            'editar mesas',
            'eliminar mesas',
            
            
            'ver inventario',
            'editar inventario',
            'eliminar inventario',
            
            
            'ver compras',
            'crear compras',
            'editar compras',
            'eliminar compras',
            'pagar compras',
            
            
            'ver clientes',
            'crear clientes',
            'editar clientes',
            'eliminar clientes',
            'ver proveedores',
            'crear proveedores',
            'editar proveedores',
            'eliminar proveedores',
            
            
            'ver configuracion',
            'editar configuracion',

            
            'anular pedidos',
            'autorizar descuentos',
            'corregir pedidos pagados',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso]);
        }

        
        $rolMesero = Role::firstOrCreate(['name' => 'mesero']);
        $rolMesero->syncPermissions([
            'ver mesas',
            'abrir mesas',
            'crear pedidos',
            'editar pedidos',
            'enviar pedidos cocina',
            'solicitar cuenta',
            'transferir mesas',
            'liberar mesas',
        ]);

        $rolCajero = Role::firstOrCreate(['name' => 'cajero']);
        $rolCajero->syncPermissions([
            
            'ver caja',
            'abrir caja',
            'cerrar caja',
            'ver historial caja',
            'procesar pagos',
            'aplicar descuentos',
            'dividir cuenta',
            'venta para llevar',
            'ver reportes',
            'ver dashboard',
            
            'ver mesas',
            'abrir mesas',
            'crear pedidos',
            'editar pedidos',
            'enviar pedidos cocina',
            'solicitar cuenta',
            'liberar mesas',
        ]);

        $rolCocina = Role::firstOrCreate(['name' => 'cocina']);
        $rolCocina->syncPermissions([
            'ver cocina',
            'marcar preparando',
            'marcar listo',
            'ver barra',
            'marcar preparando barra',
            'marcar listo barra',
        ]);

        $rolSupervisor = Role::firstOrCreate(['name' => 'supervisor']);
        $rolSupervisor->syncPermissions([
            'ver mesas',
            'ver caja',
            'abrir caja',
            'cerrar caja',
            'ver historial caja',
            'procesar pagos',
            'aplicar descuentos',
            'autorizar descuentos',
            'dividir cuenta',
            'venta para llevar',
            'anular pedidos',
            'corregir pedidos pagados',
            'ver reportes',
            'ver dashboard',
            'ver usuarios',
            'crear usuarios',
            'editar usuarios',
            'ver roles',
            'crear roles',
            'editar roles',
            'ver inventario',
            'editar inventario',
            'ver compras',
            'crear compras',
            'editar compras',
            'pagar compras',
        ]);

        $rolAdministrador = Role::firstOrCreate(['name' => 'administrador']);
        $rolAdministrador->syncPermissions(Permission::all());

        
        $adminRole = Role::where('name', 'administrador')->first();
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@restaurante.com'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('password'),
                'activo' => true,
            ]
        );
        $adminUser->assignRole($adminRole);
    }
}

