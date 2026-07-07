<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ClientesStoreDuplicadoTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::create(['name' => 'ver clientes']);
        Permission::create(['name' => 'crear clientes']);

        $this->usuario = User::factory()->create(['activo' => true]);
        $this->usuario->givePermissionTo(['ver clientes', 'crear clientes']);
    }

    public function test_documento_duplicado_devuelve_422_con_cliente_existente(): void
    {
        $existente = Cliente::create([
            'tipo_documento' => 'dni',
            'numero_documento' => '75413089',
            'nombre' => 'MADAI XIOMARA ERAZO CONDORI',
            'activo' => true,
        ]);

        $response = $this->actingAs($this->usuario)
            ->postJson(route('clientes.store'), [
                'tipo_documento' => 'dni',
                'numero_documento' => '75413089',
                'nombre' => 'MADAI XIOMARA ERAZO CONDORI',
                'activo' => 'on',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('cliente_existente.id', $existente->id)
            ->assertJsonPath('cliente_existente.numero_documento', '75413089')
            ->assertJsonPath('cliente_existente.nombre_completo', 'MADAI XIOMARA ERAZO CONDORI');
    }

    public function test_otro_error_de_validacion_no_incluye_cliente_existente(): void
    {
        $response = $this->actingAs($this->usuario)
            ->postJson(route('clientes.store'), [
                'tipo_documento' => 'dni',
                'numero_documento' => '12345678',
                // falta 'nombre', requerido para dni
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('cliente_existente');
    }

    public function test_cliente_nuevo_se_crea_correctamente(): void
    {
        $response = $this->actingAs($this->usuario)
            ->postJson(route('clientes.store'), [
                'tipo_documento' => 'dni',
                'numero_documento' => '87654321',
                'nombre' => 'CLIENTE NUEVO',
                'activo' => 'on',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cliente.numero_documento', '87654321');

        $this->assertDatabaseHas('clientes', ['numero_documento' => '87654321']);
    }
}
