<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class CategoriasProductosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
        $categorias = [
            ['nombre' => 'Entradas', 'descripcion' => 'Platos para empezar', 'orden' => 1],
            ['nombre' => 'Principales', 'descripcion' => 'Platos principales', 'orden' => 2],
            ['nombre' => 'Bebidas', 'descripcion' => 'Bebidas frías y calientes', 'orden' => 3],
            ['nombre' => 'Postres', 'descripcion' => 'Dulces y postres', 'orden' => 4],
            ['nombre' => 'Especiales', 'descripcion' => 'Platos especiales del día', 'orden' => 5],
        ];

        foreach ($categorias as $catData) {
            $categoria = Categoria::updateOrCreate(
                ['nombre' => $catData['nombre']],
                [
                    'descripcion' => $catData['descripcion'],
                    'orden' => $catData['orden'],
                    'activa' => true,
                ]
            );

            
            $productos = $this->getProductosPorCategoria($categoria->nombre);
            
            foreach ($productos as $prodData) {
                Producto::updateOrCreate(
                    ['nombre' => $prodData['nombre'], 'categoria_id' => $categoria->id],
                    [
                        'descripcion' => $prodData['descripcion'] ?? null,
                        'precio' => $prodData['precio'],
                        'disponible' => true,
                        'tiempo_preparacion' => $prodData['tiempo_preparacion'] ?? 15,
                        'activo' => true,
                    ]
                );
            }
        }
    }

    private function getProductosPorCategoria(string $categoriaNombre): array
    {
        $productos = [
            'Entradas' => [
                ['nombre' => 'Tequeños', 'precio' => 9.00, 'descripcion' => 'Tequeños de queso', 'tiempo_preparacion' => 10],
                ['nombre' => 'Ceviche', 'precio' => 25.00, 'descripcion' => 'Ceviche de pescado', 'tiempo_preparacion' => 15],
                ['nombre' => 'Alitas', 'precio' => 18.00, 'descripcion' => 'Alitas de pollo', 'tiempo_preparacion' => 20],
                ['nombre' => 'Papas fritas', 'precio' => 12.00, 'descripcion' => 'Papas fritas crujientes', 'tiempo_preparacion' => 10],
            ],
            'Principales' => [
                ['nombre' => 'Lomo saltado', 'precio' => 35.00, 'descripcion' => 'Lomo saltado con papas y arroz', 'tiempo_preparacion' => 25],
                ['nombre' => 'Arroz con pollo', 'precio' => 28.00, 'descripcion' => 'Arroz con pollo a la brasa', 'tiempo_preparacion' => 20],
                ['nombre' => 'Chaufa', 'precio' => 30.00, 'descripcion' => 'Arroz chaufa mixto', 'tiempo_preparacion' => 18],
                ['nombre' => 'Tallarines saltados', 'precio' => 32.00, 'descripcion' => 'Tallarines saltados con pollo', 'tiempo_preparacion' => 22],
                ['nombre' => 'Pollo a la brasa', 'precio' => 40.00, 'descripcion' => '1/4 de pollo a la brasa', 'tiempo_preparacion' => 30],
            ],
            'Bebidas' => [
                ['nombre' => 'Inca Kola', 'precio' => 5.00, 'descripcion' => 'Inca Kola 500ml', 'tiempo_preparacion' => 2],
                ['nombre' => 'Coca Cola', 'precio' => 5.00, 'descripcion' => 'Coca Cola 500ml', 'tiempo_preparacion' => 2],
                ['nombre' => 'Jarra de limonada', 'precio' => 12.00, 'descripcion' => 'Limonada fresca 1 litro', 'tiempo_preparacion' => 5],
                ['nombre' => 'Jarra de chicha morada', 'precio' => 12.00, 'descripcion' => 'Chicha morada 1 litro', 'tiempo_preparacion' => 5],
                ['nombre' => 'Cerveza Cusqueña', 'precio' => 15.00, 'descripcion' => 'Cerveza Cusqueña 650ml', 'tiempo_preparacion' => 2],
            ],
            'Postres' => [
                ['nombre' => 'Tres leches', 'precio' => 15.00, 'descripcion' => 'Pastel tres leches', 'tiempo_preparacion' => 5],
                ['nombre' => 'Suspiro limeño', 'precio' => 18.00, 'descripcion' => 'Suspiro limeño tradicional', 'tiempo_preparacion' => 5],
                ['nombre' => 'Mazamorra morada', 'precio' => 12.00, 'descripcion' => 'Mazamorra morada con arroz con leche', 'tiempo_preparacion' => 5],
            ],
            'Especiales' => [
                ['nombre' => 'Combo especial', 'precio' => 45.00, 'descripcion' => 'Lomo saltado + gaseosa + postre', 'tiempo_preparacion' => 30],
                ['nombre' => 'Pollo entero', 'precio' => 70.00, 'descripcion' => 'Pollo entero a la brasa', 'tiempo_preparacion' => 45],
            ],
        ];

        return $productos[$categoriaNombre] ?? [];
    }
}

