<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exportacion;
use App\Models\Simpatizante;
use App\Models\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Carbon\Carbon;

/**
 * Exportación de datos de simpatizantes con control de acceso.
 * Solo roles con permiso 'simpatizante.exportar'.
 * Toda exportación queda auditada (quién, cuándo, qué filtros, cuántas filas, motivo).
 */
class ExportacionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('permission:simpatizante.exportar');
    }

    /**
     * Crear y descargar una exportación CSV de simpatizantes.
     * Máximo 10,000 registros por exportación para roles no superadmin.
     */
    public function store(Request $request)
    {
        $request->validate([
            'motivo'       => 'required|string|min:10|max:500',
            'campana_id'   => 'nullable|exists:campanas,id',
            'territorio_id'=> 'nullable|exists:territorios,id',
            'estado'       => 'nullable|string',
            'desde'        => 'nullable|date',
            'hasta'        => 'nullable|date',
        ]);

        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Superadministrador');
        $limite = $isSuperAdmin ? 50000 : 10000;

        // Construir query con los filtros
        $query = Simpatizante::with(['territorio:id,nombre', 'puesto:id,nombre', 'candidatos:id,nombre,cargo', 'lote:id,descripcion'])
            ->when($request->filled('campana_id'),    fn($q) => $q->where('campana_id', $request->campana_id))
            ->when($request->filled('territorio_id'), fn($q) => $q->where('territorio_id', $request->territorio_id))
            ->when($request->filled('estado'),        fn($q) => $q->where('estado', $request->estado))
            ->when($request->filled('desde'),         fn($q) => $q->where('created_at', '>=', $request->desde))
            ->when($request->filled('hasta'),         fn($q) => $q->where('created_at', '<=', $request->hasta))
            ->orderBy('apellidos')
            ->limit($limite);

        // Aplicar scope territorial
        if (!$isSuperAdmin && $user->territorios->isNotEmpty()) {
            $idsAccesibles = $user->getAccessibleTerritoryIds();
            $query->whereIn('territorio_id', $idsAccesibles);
        }

        // Registrar la exportación en auditoría ANTES de devolver el archivo
        Auditoria::registrar(
            'exportacion_creada',
            'simpatizantes',
            null,
            [
                'motivo'          => $request->motivo,
                'total_registros' => $query->count(),
                'filtros'         => $request->only(['campana_id', 'territorio_id', 'estado', 'desde', 'hasta']),
            ]
        );

        // Guardar registro de exportación
        Exportacion::create([
            'user_id'         => $user->id,
            'tipo'            => 'datos_personales',
            'filtros'         => $request->only(['campana_id', 'territorio_id', 'estado', 'desde', 'hasta']),
            'total_registros' => min($limite, (clone $query)->count()),
            'motivo'          => $request->motivo,
        ]);

        $filename = 'simpatizantes_' . Carbon::now()->format('Y-m-d_His') . '.csv';
        $exportadoPor = $user->name;
        $now = Carbon::now();

        // Streaming: no carga todo en memoria
        return response()->stream(function () use ($query, $exportadoPor, $now) {
            $output = fopen('php://output', 'w');

            // BOM UTF-8 + marca de agua
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                '# Exportado por: ' . $exportadoPor,
                'Fecha: ' . $now->format('d/m/Y H:i'),
                'CONFIDENCIAL — Uso restringido',
            ]);
            fputcsv($output, [
                'ID', 'Nombres', 'Apellidos', 'Municipio/Zona',
                'Puesto votación', 'Mesa', 'Candidatos',
                'Lote', 'Estado', 'Fecha registro',
            ]);

            $query->chunk(500, function ($lote) use ($output) {
                foreach ($lote as $s) {
                    fputcsv($output, [
                        $s->id,
                        $s->nombres,
                        $s->apellidos,
                        $s->territorio?->nombre ?? '',
                        $s->puesto?->nombre ?? '',
                        $s->mesa ?? '',
                        $s->candidatos->pluck('nombre')->join(', '),
                        $s->lote?->descripcion ?? '',
                        $s->estado,
                        $s->created_at ? Carbon::parse($s->created_at)->format('d/m/Y H:i') : '',
                    ]);
                }
            });

            fclose($output);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'X-Export-User'       => $user->name,
            'X-Export-Date'       => $now->toIso8601String(),
            'X-Export-Motivo'     => substr($request->motivo, 0, 100),
        ]);
    }

}

