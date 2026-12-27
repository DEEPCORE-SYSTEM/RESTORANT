<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TurnoCaja;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeguridadPermisosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisosSeeder::class);
    }

    private function crearUsuarioConRol(string $rolNombre, bool $activo = true): User
    {
        $user = User::factory()->create([
            'activo' => $activo,
            'password' => Hash::make('Password123'),
        ]);
        $user->assignRole($rolNombre);

        return $user;
    }

    public function test_supervisor_no_puede_asignar_rol_administrador_ni_editar_admin(): void
    {
        $supervisor = $this->crearUsuarioConRol('supervisor');
        $admin = $this->crearUsuarioConRol('administrador');
        $rolAdmin = Role::where('name', 'administrador')->firstOrFail();

        $this->actingAs($supervisor)
            ->post(route('usuarios.store'), [
                'name' => 'Nuevo Admin',
                'email' => 'nuevo@gmail.com',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
                'role_id' => $rolAdmin->id,
                'activo' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($supervisor)
            ->get(route('usuarios.edit', $admin))
            ->assertForbidden();

        $this->actingAs($supervisor)
            ->put(route('usuarios.update', $admin), [
                'name' => 'Admin Modificado',
                'email' => 'admin.modificado@gmail.com',
                'role_id' => $rolAdmin->id,
                'activo' => 1,
            ])
            ->assertForbidden();
    }

    public function test_supervisor_no_puede_escalar_permisos_en_roles(): void
    {
        $supervisor = $this->crearUsuarioConRol('supervisor');
        $rolSupervisor = Role::where('name', 'supervisor')->firstOrFail();
        $permisoAdmin = Permission::where('name', 'editar configuracion')->firstOrFail();

        $this->actingAs($supervisor)
            ->put(route('usuarios.roles.update', $rolSupervisor), [
                'name' => 'supervisor',
                'permissions' => [$permisoAdmin->id],
            ])
            ->assertForbidden();
    }

    public function test_rutas_criticas_exigen_permisos_adecuados(): void
    {
        $cocina = $this->crearUsuarioConRol('cocina');
        $mesero = $this->crearUsuarioConRol('mesero');

        $mesa = Mesa::create([
            'numero' => 'M1',
            'capacidad' => 4,
            'estado' => 'ocupada',
            'activa' => true,
        ]);

        $pedido = Pedido::create([
            'mesa_id' => $mesa->id,
            'user_id' => $mesero->id,
            'estado' => 'en_preparacion',
            'subtotal' => 50,
            'impuesto' => 9,
            'descuento' => 0,
            'total' => 59,
        ]);

        // Cocina no puede acceder a mesas, pedidos, facturas ni clientes
        $this->actingAs($cocina)->get(route('mesas.create'))->assertForbidden();
        $this->actingAs($cocina)->post(route('mesas.store'), ['numero' => 'M9', 'capacidad' => 4])->assertForbidden();
        $this->actingAs($cocina)->get(route('facturas.boleta', $pedido))->assertForbidden();
        $this->actingAs($cocina)->post(route('facturas.emitir-boleta-electronica', $pedido))->assertForbidden();
        $this->actingAs($cocina)->get(route('clientes.buscar'))->assertForbidden();

        // Mesero sin 'anular pedidos' no puede usar cancelarPedido
        $this->actingAs($mesero)
            ->postJson(route('pedidos.cancelar', $pedido), [
                'tipo_cancelacion' => 'completo',
                'motivo' => 'Prueba',
            ])
            ->assertForbidden();

        // Usuario con solo 'ver configuracion' no puede hacer PUT /configuracion
        $soloLectura = User::factory()->create(['activo' => true]);
        $soloLectura->givePermissionTo(['ver configuracion', 'ver productos', 'ver categorias']);

        $this->actingAs($soloLectura)
            ->put(route('configuracion.update'), ['configuraciones' => ['nombre_empresa' => 'Hack']])
            ->assertForbidden();

        $this->actingAs($soloLectura)
            ->post(route('productos.store'), ['nombre' => 'Test'])
            ->assertForbidden();

        $this->actingAs($soloLectura)
            ->post(route('categorias.store'), ['nombre' => 'Test'])
            ->assertForbidden();
    }

    public function test_usuario_desactivado_pierde_acceso_inmediatamente(): void
    {
        $usuario = $this->crearUsuarioConRol('mesero', false);

        $this->actingAs($usuario)
            ->get(route('perfil.show'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->actingAs($usuario)
            ->getJson(route('perfil.show'))
            ->assertForbidden();
    }

    public function test_parametros_de_ordenamiento_invalidos_no_rompen_consultas(): void
    {
        $admin = $this->crearUsuarioConRol('administrador');

        $this->actingAs($admin)
            ->get(route('clientes.index', ['orden' => 'nombre', 'direccion' => 'asc; DROP TABLE users;--']))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('inventario.index', ['orden' => 'stock_actual', 'direccion' => 'invalid_dir']))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('proveedores.index', ['orden' => 'columna_inexistente', 'direccion' => 'invalid_dir']))
            ->assertOk();
    }

    public function test_configuracion_cifra_secretos_y_filtra_claves_y_svg(): void
    {
        $admin = $this->crearUsuarioConRol('administrador');

        // 1. Clave arbitraria ignorada y clave SOL cifrada
        $this->actingAs($admin)
            ->put(route('configuracion.update'), [
                'configuraciones' => [
                    'clave_no_permitida' => 'valor',
                    'greenter_clave_sol' => 'MiClaveSecreta123',
                ],
            ])
            ->assertRedirect(route('configuracion.index'));

        $this->assertDatabaseMissing('configuraciones', ['clave' => 'clave_no_permitida']);

        $registro = Configuracion::where('clave', 'greenter_clave_sol')->firstOrFail();
        $this->assertNotSame('MiClaveSecreta123', $registro->valor);
        $this->assertSame('MiClaveSecreta123', Configuracion::obtener('greenter_clave_sol'));

        // 2. Enviar campo vacío conserva el secreto cifrado
        $this->actingAs($admin)
            ->put(route('configuracion.update'), [
                'configuraciones' => [
                    'greenter_clave_sol' => '',
                ],
            ])
            ->assertRedirect(route('configuracion.index'));

        $this->assertSame('MiClaveSecreta123', Configuracion::obtener('greenter_clave_sol'));

        // 3. Ruta fuera de storage/app/certificados es rechazada
        $this->actingAs($admin)
            ->put(route('configuracion.update'), [
                'configuraciones' => [
                    'greenter_ruta_certificado' => '/etc/passwd',
                ],
            ])
            ->assertSessionHasErrors('configuraciones.greenter_ruta_certificado');

        // 4. SVG rechazado en logo_archivo
        $svg = UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml');
        $this->actingAs($admin)
            ->put(route('configuracion.update'), [
                'configuraciones' => ['nombre_empresa' => 'Resto'],
                'logo_archivo' => $svg,
            ])
            ->assertSessionHasErrors('logo_archivo');
    }

    public function test_locale_bloquea_open_redirect_en_referer_externo(): void
    {
        $response = $this->withHeader('Referer', 'https://evil.example.com/phishing')
            ->get(route('locale.change', 'en'));

        $response->assertRedirect(url('/'));
    }

    public function test_menu_publico_oculta_productos_inactivos_o_internos(): void
    {
        $categoria = Categoria::create(['nombre' => 'Insumos', 'activa' => true, 'orden' => 1]);
        $insumo = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Harina 50kg',
            'precio' => 100,
            'tiempo_preparacion' => 0,
            'activo' => true,
            'disponible' => true,
            'es_para_venta' => false,
            'controlar_stock' => true,
        ]);

        $this->get(route('menu.plato', $insumo))->assertNotFound();
    }

    public function test_perfil_exige_contrasena_actual_para_cambiar_contrasena(): void
    {
        $user = $this->crearUsuarioConRol('mesero');

        $this->actingAs($user)
            ->put(route('perfil.update'), [
                'name' => 'Juan Perez',
                'email' => $user->email,
                'password' => 'NuevaPass123',
                'password_confirmation' => 'NuevaPass123',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_modelos_cache_default_total_no_negativo_y_turno_sin_auth(): void
    {
        // Cache de Configuracion::obtener no contamina distintos defaults
        $this->assertSame('primero', Configuracion::obtener('clave_inexistente_test', 'primero'));
        $this->assertSame('segundo', Configuracion::obtener('clave_inexistente_test', 'segundo'));

        // TurnoCaja::getTurnoAbierto sin auth devuelve null
        $this->assertNull(TurnoCaja::getTurnoAbierto());

        // Pedido::calcularTotal nunca produce total negativo
        $user = $this->crearUsuarioConRol('mesero');
        $pedido = Pedido::create([
            'user_id' => $user->id,
            'estado' => 'borrador',
            'subtotal' => 0,
            'impuesto' => 0,
            'descuento' => 500,
            'total' => 0,
        ]);
        $pedido->calcularTotal();
        $this->assertGreaterThanOrEqual(0, (float) $pedido->total);
    }
}
