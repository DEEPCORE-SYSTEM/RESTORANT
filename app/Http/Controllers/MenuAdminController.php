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

        $response = Http::timeout(10)->get($url);

        if (! $response->successful()) {
            return back()->with('error', 'No se pudo generar el código QR del menú general.');
        }

        return response($response->body(), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="menu-general-qr.png"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function descargarMesa(Mesa $mesa)
    {
        $urlMesa = route('menu.mesa', $mesa->id);
        $url = 'https://api.qrserver.com/v1/create-qr-code/?size=600x600&data=' . urlencode($urlMesa);

        $response = Http::timeout(10)->get($url);

        if (! $response->successful()) {
            return back()->with('error', 'No se pudo generar el código QR para la mesa seleccionada.');
        }

        $numeroSeguro = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $mesa->numero) ?: (string) $mesa->id;
        $fileName = 'mesa-' . $numeroSeguro . '-qr.png';

        return response($response->body(), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

