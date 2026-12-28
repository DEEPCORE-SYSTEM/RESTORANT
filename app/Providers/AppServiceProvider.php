<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    
    public function register(): void
    {

    }

    
    public function boot(): void
    {

        View::composer('layouts.partials.header', function ($view) {
            if (auth()->check()) {
                $user = auth()->user();
                $primerRol = $user->roles->first();
                $view->with('primer_rol_nombre', $primerRol ? ucfirst($primerRol->name) : __('common.no_role'));
            }
        });

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\PagoCompletado::class,
            \App\Listeners\ActualizarEstadoMesaListener::class
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\PagoCompletado::class,
            \App\Listeners\DescontarInventarioListener::class
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\PagoCompletado::class,
            \App\Listeners\GenerarFacturaAutomaticaListener::class
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\DetalleComandaMarcadoPreparando::class,
            [\App\Listeners\RegistrarAuditoriaDetalleComandaListener::class, 'handleDetalleComandaMarcadoPreparando']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\DetalleComandaMarcadoListo::class,
            [\App\Listeners\RegistrarAuditoriaDetalleComandaListener::class, 'handleDetalleComandaMarcadoListo']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ComandaCompletada::class,
            \App\Listeners\RegistrarAuditoriaComandaCompletadaListener::class
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ComandaGenerada::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handleComandaGenerada']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\CuentaSolicitada::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handleCuentaSolicitada']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\PedidoListoParaCobro::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handlePedidoListo']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\PedidoActualizado::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handlePedidoActualizado']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\PagoCompletado::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handlePagoCompletado']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\PagoParcial::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handlePagoParcial']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\DetalleComandaMarcadoPreparando::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handleDetallePreparando']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\DetalleComandaMarcadoListo::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handleDetalleListo']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ComandaCompletada::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handleComandaCompletada']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\CajaAbierta::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handleCajaAbierta']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\CajaCerrada::class,
            [\App\Listeners\RegistrarNotificacionCajaListener::class, 'handleCajaCerrada']
        );
    }
}
