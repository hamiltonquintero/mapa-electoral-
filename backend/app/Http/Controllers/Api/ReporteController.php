<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Simpatizante;
use App\Models\Territorio;
use App\Models\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReporteController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'permission:reporte.ver']);
    }

    private function territorialScopeIds(Request $request): ?array
    {
        $user = $request->user();
        if (!$user || $user->hasRole('Superadministrador')) {
            return null;
        }
        return $user->getAccessibleTerritoryIds();
    }

    /** Tablero general: totales, evolución temporal y distribución */
    public function general(Request $request)
    {
        $campaniaId  = $request->get('campana_id');
        $candidatoId = $request->get('candidato_id');
        $dias        = (int) $request->get('dias', 30);
        $scopeIds    = $this->territorialScopeIds($request);

        $base = Simpatizante::query()
            ->when($scopeIds !== null, fn($q) => $q->whereIn('territorio_id', $scopeIds))
            ->when($campaniaId,  fn($q) => $q->where('campana_id', $campaniaId))
            ->when($candidatoId, fn($q) => $q->whereHas('candidatos', fn($r) => $r->where('candidatos.id', $candidatoId)));

        // Totales por estado
        $porEstado = (clone $base)
            ->select('estado', DB::raw('COUNT(*) as total'))
            ->groupBy('estado')
            ->pluck('total', 'estado');

        // Capturas por día (últimos N días)
        $evolucion = (clone $base)
            ->select(
                DB::raw('DATE(created_at) as fecha'),
                DB::raw('COUNT(*) as total')
            )
            ->where('created_at', '>=', Carbon::now()->subDays($dias))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('fecha')
            ->get();

        // Top 10 municipios sumando simpatizantes directos y de zonas/barrios hijos
        $porHijo = DB::table('simpatizantes as s')
            ->join('territorios as t', 't.id', '=', 's.territorio_id')
            ->join('territorios as mun', function ($join) {
                $join->on('mun.id', '=', 't.padre_id')
                     ->where('mun.tipo', 'municipio');
            })
            ->select('mun.nombre', DB::raw('COUNT(s.id) as total'))
            ->whereNull('s.deleted_at')
            ->when($scopeIds !== null, fn($q) => $q->whereIn('s.territorio_id', $scopeIds))
            ->when($campaniaId,  fn($q) => $q->where('s.campana_id', $campaniaId))
            ->groupBy('mun.id', 'mun.nombre')
            ->get();

        $directos = DB::table('simpatizantes as s')
            ->join('territorios as t', 't.id', '=', 's.territorio_id')
            ->select('t.nombre', DB::raw('COUNT(s.id) as total'))
            ->where('t.tipo', 'municipio')
            ->whereNull('s.deleted_at')
            ->when($scopeIds !== null, fn($q) => $q->whereIn('s.territorio_id', $scopeIds))
            ->when($campaniaId, fn($q) => $q->where('s.campana_id', $campaniaId))
            ->groupBy('t.id', 't.nombre')
            ->get();

        $acumuladoMunis = [];
        foreach ($porHijo->concat($directos) as $row) {
            $acumuladoMunis[$row->nombre] = ($acumuladoMunis[$row->nombre] ?? 0) + (int) $row->total;
        }
        arsort($acumuladoMunis);
        $topMunicipios = collect($acumuladoMunis)
            ->take(10)
            ->map(fn($total, $nombre) => ['nombre' => $nombre, 'total' => $total])
            ->values();

        // Capturas por digitador (top 10)
        $porDigitador = (clone $base)
            ->select(
                'creado_por',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN estado = 'validado' THEN 1 ELSE 0 END) as validados")
            )
            ->with('creador:id,nombres,apellidos')
            ->whereNotNull('creado_por')
            ->groupBy('creado_por')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->limit(10)
            ->get()
            ->map(fn($r) => [
                'usuario'   => $r->creador?->nombre_completo ?? 'N/A',
                'total'     => (int) $r->total,
                'validados' => (int) $r->validados,
            ]);

        return response()->json([
            'message' => 'Tablero general',
            'data'    => [
                'totales' => [
                    'total_general'    => $porEstado->sum(),
                    'validados'        => $porEstado->get('validado', 0),
                    'pendientes'       => $porEstado->get('pendiente_evidencia', 0),
                    'borradores'       => $porEstado->get('borrador', 0),
                    'rechazados'       => $porEstado->get('retirado', 0) + $porEstado->get('observado', 0),
                ],
                'evolucion'     => $evolucion,
                'top_municipios' => $topMunicipios,
                'por_digitador'  => $porDigitador,
            ],
        ]);
    }

    /** Tablero de calidad de datos */
    public function calidadDatos(Request $request)
    {
        $campaniaId = $request->get('campana_id');
        $scopeIds   = $this->territorialScopeIds($request);

        $base = Simpatizante::query()
            ->when($scopeIds !== null, fn($q) => $q->whereIn('territorio_id', $scopeIds))
            ->when($campaniaId, fn($q) => $q->where('campana_id', $campaniaId));

        $total = (clone $base)->count();

        $sinPuesto    = (clone $base)->whereNull('puesto_id')->count();
        $sinMesa      = (clone $base)->whereNull('mesa')->count();
        $sinZona      = (clone $base)->whereNull('territorio_id')->count();
        $sinEvidencia = (clone $base)->where('estado', 'pendiente_evidencia')->count();
        $rechazados   = (clone $base)->whereIn('estado', ['retirado', 'observado'])->count();
        $completos    = (clone $base)
            ->whereNotNull('puesto_id')
            ->whereNotNull('mesa')
            ->where('estado', '!=', 'pendiente_evidencia')
            ->count();

        return response()->json([
            'message' => 'Calidad de datos',
            'data'    => [
                'total'                 => $total,
                'sin_puesto_votacion'   => $sinPuesto,
                'sin_mesa'              => $sinMesa,
                'sin_zona_asignada'     => $sinZona,
                'pendiente_evidencia'   => $sinEvidencia,
                'rechazados'            => $rechazados,
                'porcentaje_completos'  => $total > 0
                    ? round(($completos / $total) * 100, 1)
                    : 0,
            ],
        ]);
    }

    /** Tablero de productividad de digitadores */
    public function productividad(Request $request)
    {
        $campaniaId = $request->get('campana_id');
        $dias       = (int) $request->get('dias', 30);
        $desde      = Carbon::now()->subDays($dias);
        $scopeIds   = $this->territorialScopeIds($request);

        $por_usuario = DB::table('simpatizantes as s')
            ->join('users as u', 'u.id', '=', 's.creado_por')
            ->select(
                'u.id as user_id',
                DB::raw("CONCAT(u.nombres, ' ', u.apellidos) as nombre"),
                DB::raw('COUNT(s.id) as total'),
                DB::raw('COUNT(CASE WHEN s.estado = \'validado\' THEN 1 END) as validados'),
                DB::raw('MIN(s.created_at) as primer_registro'),
                DB::raw('MAX(s.created_at) as ultimo_registro')
            )
            ->where('s.created_at', '>=', $desde)
            ->when($scopeIds !== null, fn($q) => $q->whereIn('s.territorio_id', $scopeIds))
            ->when($campaniaId, fn($q) => $q->where('s.campana_id', $campaniaId))
            ->whereNull('s.deleted_at')
            ->groupBy('u.id', 'u.nombres', 'u.apellidos')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'message' => "Productividad (últimos {$dias} días)",
            'data'    => [
                'periodo'    => ['desde' => $desde->toDateString(), 'dias' => $dias],
                'por_usuario' => $por_usuario,
            ],
        ]);
    }
}
