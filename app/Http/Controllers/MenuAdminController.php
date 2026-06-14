<?php

namespace App\Http\Controllers;

use App\Models\Mesa;
use Illuminate\Support\Facades\Http;

class MenuAdminController extends Controller
{
    
    public function index()
    {
        $urlMenuGeneral = route('menu.index');

        $mesas = Mesa::query()
            ->where('activa', true)
            ->orderBy('numero')
            ->get();

        return view('menu.admin', compact('urlMenuGeneral', 'mesas'));
    }

    
    public function descargarGeneral()
    {
        $url = 'https://api.qrserver.com/v1/create-qr-code/?size=600x600&data=' . urlencode(route('menu.index'));

        $response = Http::get($url);

        if (! $response->successful()) {
            return back()->with('error', 'No se pudo generar el código QR del menú general.');
        }

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type', 'image/png'),
            'Content-Disposition' => 'attachment; filename="menu-general-qr.png"',
        ]);
    }

    
    public function descargarMesa(Mesa $mesa)
    {
        $urlMesa = route('menu.mesa', $mesa->id);
        $url = 'https://api.qrserver.com/v1/create-qr-code/?size=600x600&data=' . urlencode($urlMesa);

        $response = Http::get($url);

        if (! $response->successful()) {
            return back()->with('error', 'No se pudo generar el código QR para la mesa seleccionada.');
        }

        $fileName = 'mesa-' . $mesa->numero . '-qr.png';

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type', 'image/png'),
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}

