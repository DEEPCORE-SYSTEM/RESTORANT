<?php

namespace App\Http\Controllers;

use App\Models\Inventario;
use App\Models\UnidadMedida;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UnidadesMedidaController extends Controller
{
    public function index(Request $request)
    {
        $query = UnidadMedida::withCount('inventarios');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                    ->orWhere('abreviatura', 'like', "%{$search}%")
                    ->orWhere('codigo', 'like', "%{$search}%");
            });
        }

        if ($request->filled('permite_decimales') && in_array($request->permite_decimales, ['0', '1'], true)) {
            $query->where('permite_decimales', $request->permite_decimales === '1');
        }

        if ($request->filled('estado') && in_array($request->estado, ['activa', 'inactiva'], true)) {
            $query->where('activa', $request->estado === 'activa');
        }

        $unidades = $query->orderBy('nombre')->paginate(20)->appends($request->except('page'));

        return view('unidades.index', compact('unidades'));
    }

    public function store(Request $request)
    {
        $codigoGenerado = $this->normalizarCodigo(
            $request->input('codigo') ?: $request->input('abreviatura') ?: $request->input('nombre')
        );
        $request->merge(['codigo' => $codigoGenerado]);

        $validated = $request->validate([
            'nombre' => 'required|string|max:80',
            'abreviatura' => 'required|string|max:20',
            'codigo' => 'required|string|max:30|unique:unidades_medida,codigo',
            'permite_decimales' => 'nullable|boolean',
            'decimales' => 'nullable|integer|min:0|max:3',
            'activa' => 'nullable|boolean',
        ]);

        $permiteDecimales = $request->boolean('permite_decimales');
        $decimales = $permiteDecimales
            ? max(1, min(3, (int) ($validated['decimales'] ?? 2)))
            : 0;

        $unidad = UnidadMedida::create([
            'nombre' => trim($validated['nombre']),
            'abreviatura' => trim($validated['abreviatura']),
            'codigo' => $validated['codigo'],
            'permite_decimales' => $permiteDecimales,
            'decimales' => $decimales,
            'activa' => $request->has('activa') ? $request->boolean('activa') : true,
        ]);

        AuditoriaService::registrar(
            'crear_unidad_medida',
            'unidades_medida',
            $unidad->id,
            "Unidad de medida '{$unidad->nombre}' ({$unidad->abreviatura}) creada. Permite decimales: " . ($permiteDecimales ? "Sí ({$decimales})" : 'No')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Unidad de medida creada correctamente.',
                'unidad' => $unidad,
            ], 201);
        }

        return redirect()->route('unidades.index')->with('success', 'Unidad de medida creada correctamente.');
    }

    public function update(Request $request, UnidadMedida $unidad)
    {
        $codigoGenerado = $this->normalizarCodigo(
            $request->input('codigo') ?: $unidad->codigo
        );
        $request->merge(['codigo' => $codigoGenerado]);

        $validated = $request->validate([
            'nombre' => 'required|string|max:80',
            'abreviatura' => 'required|string|max:20',
            'codigo' => [
                'required',
                'string',
                'max:30',
                Rule::unique('unidades_medida', 'codigo')->ignore($unidad->id),
            ],
            'permite_decimales' => 'nullable|boolean',
            'decimales' => 'nullable|integer|min:0|max:3',
            'activa' => 'nullable|boolean',
        ]);

        $permiteDecimales = $request->boolean('permite_decimales');
        $decimales = $permiteDecimales
            ? max(1, min(3, (int) ($validated['decimales'] ?? 2)))
            : 0;

        DB::transaction(function () use ($unidad, $validated, $permiteDecimales, $decimales, $request) {
            $codigoAnterior = $unidad->codigo;

            $unidad->update([
                'nombre' => trim($validated['nombre']),
                'abreviatura' => trim($validated['abreviatura']),
                'codigo' => $validated['codigo'],
                'permite_decimales' => $permiteDecimales,
                'decimales' => $decimales,
                'activa' => $request->has('activa') ? $request->boolean('activa') : $unidad->activa,
            ]);

            if ($codigoAnterior !== $unidad->codigo) {
                Inventario::where('unidad_medida_id', $unidad->id)
                    ->update(['unidad_medida' => $unidad->codigo]);
            }

            if (! $permiteDecimales) {
                $inventarios = Inventario::where('unidad_medida_id', $unidad->id)->get();
                foreach ($inventarios as $inv) {
                    $inv->update([
                        'stock_actual' => (float) round((float) $inv->stock_actual),
                        'stock_minimo' => (float) round((float) $inv->stock_minimo),
                    ]);
                }
            }

            AuditoriaService::registrar(
                'actualizar_unidad_medida',
                'unidades_medida',
                $unidad->id,
                "Unidad de medida '{$unidad->nombre}' ({$unidad->abreviatura}) actualizada. Permite decimales: " . ($permiteDecimales ? "Sí ({$decimales})" : 'No')
            );
        }, 3);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Unidad de medida actualizada correctamente.',
                'unidad' => $unidad->fresh(),
            ]);
        }

        return redirect()->route('unidades.index')->with('success', 'Unidad de medida actualizada correctamente.');
    }

    public function destroy(Request $request, UnidadMedida $unidad)
    {
        if ($unidad->inventarios()->exists()) {
            $mensaje = 'No se puede eliminar esta unidad porque está asignada a uno o más productos en inventario.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $mensaje], 422);
            }

            return back()->withErrors(['error' => $mensaje]);
        }

        $nombre = $unidad->nombre;
        $unidadId = $unidad->id;
        $unidad->delete();

        AuditoriaService::registrar(
            'eliminar_unidad_medida',
            'unidades_medida',
            $unidadId,
            "Unidad de medida '{$nombre}' eliminada"
        );

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Unidad de medida eliminada correctamente.']);
        }

        return redirect()->route('unidades.index')->with('success', 'Unidad de medida eliminada correctamente.');
    }

    private function normalizarCodigo(?string $valor): string
    {
        return Str::slug((string) $valor, '_');
    }
}
