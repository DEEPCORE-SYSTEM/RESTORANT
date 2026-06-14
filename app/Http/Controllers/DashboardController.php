<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    public function index()
    {
        return view('dashboard.index');
    }

    public function loadDashboardData(): JsonResponse
    {
        try {
            $datos = $this->dashboardService->obtenerDatosCompletos();
            $datosFormateados = $this->dashboardService->formatearDatosParaRespuesta($datos);
            
            return response()->json([
                'success' => true,
                'data' => $datosFormateados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
