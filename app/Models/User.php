<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{

    use HasFactory, Notifiable, HasRoles;


    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'activo',
        'foto',
    ];


    protected $hidden = [
        'password',
        'remember_token',
    ];


    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }


    public function pedidos()
    {
        return $this->hasMany(Pedido::class, 'user_id');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'cajero_id');
    }

    public function movimientosInventario()
    {
        return $this->hasMany(MovimientoInventario::class);
    }

    public function auditorias()
    {
        return $this->hasMany(Auditoria::class);
    }


    public function isMesero()
    {
        return $this->hasRole('mesero');
    }

    public function isCajero()
    {
        return $this->hasRole('cajero');
    }

    public function isCocina()
    {
        return $this->hasRole('cocina');
    }

    public function isSupervisor()
    {
        return $this->hasRole('supervisor');
    }

    public function isAdministrador()
    {
        return $this->hasRole('administrador');
    }
}
