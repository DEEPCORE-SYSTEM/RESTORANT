<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Inventario;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnidadesMedidaInventarioTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $mesero;
    private Producto $productoUnd;
    private Producto $productoKg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisosSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'Admin Test',
            'activo' => true,
            'password' => Hash::make('Password123'),
        ]);
        $this->admin->assignRole('administrador');

        $this->mesero = User::factory()->create([
            'name' => 'Mesero Test',
            'activo' => true,
            'password' => Hash::make('Password123'),
        ]);
        $this->mesero->assignRole('mesero');

        $cat = Categoria::create(['nombre' => 'Insumos', 'activa' => true, 'orden' => 1, 'tipo' => 'cocina']);

        $this->productoUnd = Producto::create([
            'categoria_id' => $cat->id,
            'area_produccion' => 'barra',
            'nombre' => 'Gaseosa Personal',
            'precio' => 5.00,
            'activo' => true,
            'disponible' => true,
            'es_para_venta' => true,
            'controlar_stock' => true,
        ]);

        $this->productoKg = Producto::create([
            'categoria_id' => $cat->id,
            'area_produccion' => 'cocina',
            'nombre' => 'Harina de Trigo',
            'precio' => 8.00,
            'activo' => true,
            'disponible' => true,
            'es_para_venta' => false,
            'controlar_stock' => true,
        ]);
    }

    public function test_crud_unidades_de_medida_y_control_de_permisos(): void
    {
        // Mesero sin permiso de inventario recibe 403
        $this->actingAs($this->mesero)->get(route('unidades.index'))->assertForbidden();

        // Admin crea unidad sin decimales (Caja) y unidad con 3 decimales (Metro lineal)
        $this->actingAs($this->admin)
            ->post(route('unidades.store'), [
                'nombre' => 'Caja',
                'abreviatura' => 'cja',
                'permite_decimales' => '0',
                'activa' => '1',
            ])
            ->assertRedirect(route('unidades.index'));

        $caja = UnidadMedida::where('codigo', 'cja')->firstOrFail();
        $this->assertFalse($caja->permite_decimales);
        $this->assertSame(0, $caja->decimalesEfectivos());
        $this->assertSame('1', $caja->pasoInput());
        $this->assertSame('15', $caja->formatearCantidad(15));

        $this->actingAs($this->admin)
            ->post(route('unidades.store'), [
                'nombre' => 'Metro Lineal',
                'abreviatura' => 'mln',
                'permite_decimales' => '1',
                'decimales' => 3,
                'activa' => '1',
            ])
            ->assertRedirect(route('unidades.index'));

        $metro = UnidadMedida::where('codigo', 'mln')->firstOrFail();
        $this->assertTrue($metro->permite_decimales);
        $this->assertSame(3, $metro->decimalesEfectivos());
        $this->assertSame('0.001', $metro->pasoInput());
        $this->assertSame('2.750', $metro->formatearCantidad(2.75));

        // Editar unidad para habilitar decimales
        $this->actingAs($this->admin)
            ->put(route('unidades.update', $caja), [
                'nombre' => 'Caja',
                'abreviatura' => 'cja',
                'codigo' => 'cja',
                'permite_decimales' => '1',
                'decimales' => 2,
                'activa' => '1',
            ])
            ->assertRedirect(route('unidades.index'));

        $this->assertTrue($caja->fresh()->permite_decimales);

        // Eliminar unidad no usada funciona
        $this->actingAs($this->admin)
            ->delete(route('unidades.destroy', $metro))
            ->assertRedirect(route('unidades.index'));
        $this->assertDatabaseMissing('unidades_medida', ['id' => $metro->id]);
    }

    public function test_unidad_entera_rechaza_decimales_y_se_muestra_sin_decimales_en_inventario(): void
    {
        $unidadEntera = UnidadMedida::where('codigo', 'unidad')->firstOrFail();
        $this->assertFalse($unidadEntera->permite_decimales);

        // Intentar guardar decimales en unidad entera falla con validación
        $this->actingAs($this->admin)
            ->post(route('inventario.store'), [
                'producto_id' => $this->productoUnd->id,
                'unidad_medida_id' => $unidadEntera->id,
                'stock_actual' => 21.5,
                'stock_minimo' => 1,
            ])
            ->assertSessionHasErrors(['stock_actual']);

        // Guardar enteros pasa correctamente
        $this->actingAs($this->admin)
            ->post(route('inventario.store'), [
                'producto_id' => $this->productoUnd->id,
                'unidad_medida_id' => $unidadEntera->id,
                'stock_actual' => 21,
                'stock_minimo' => 1,
            ])
            ->assertRedirect(route('inventario.index'));

        $inv = Inventario::where('producto_id', $this->productoUnd->id)->firstOrFail();
        $this->assertSame('21', $inv->stock_actual_formateado);
        $this->assertSame('1', $inv->stock_minimo_formateado);
        $this->assertSame('und', $inv->unidad_etiqueta);

        // En la tabla de inventario aparece 21 (NO 21.00)
        $res = $this->actingAs($this->admin)->get(route('inventario.index'));
        $res->assertOk();
        $res->assertSeeInOrder(['Gaseosa Personal', '21', '1', 'und']);
        $res->assertDontSee('21.00');

        // No permite eliminar unidad que está asignada en inventario
        $this->actingAs($this->admin)
            ->delete(route('unidades.destroy', $unidadEntera))
            ->assertSessionHasErrors(['error']);
    }

    public function test_unidad_con_decimales_acepta_fracciones_y_las_persiste_y_muestra_correctamente(): void
    {
        $unidadKg = UnidadMedida::where('codigo', 'kg')->firstOrFail();
        $this->assertTrue($unidadKg->permite_decimales);

        $this->actingAs($this->admin)
            ->post(route('inventario.store'), [
                'producto_id' => $this->productoKg->id,
                'unidad_medida_id' => $unidadKg->id,
                'stock_actual' => 12.75,
                'stock_minimo' => 2.50,
            ])
            ->assertRedirect(route('inventario.index'));

        $inv = Inventario::where('producto_id', $this->productoKg->id)->firstOrFail();
        $this->assertEquals(12.75, (float) $inv->stock_actual);
        $this->assertSame('12.75', $inv->stock_actual_formateado);
        $this->assertSame('2.50', $inv->stock_minimo_formateado);

        $res = $this->actingAs($this->admin)->get(route('inventario.index'));
        $res->assertOk();
        $res->assertSee('12.75');
        $res->assertSee('2.50');
    }
}
