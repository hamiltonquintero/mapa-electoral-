<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\PuestoVotacion;
use App\Models\ResponsableElectoral;
use App\Models\Simpatizante;
use App\Models\Territorio;
use App\Services\HierarchyService;
use App\Traits\AppliesUserScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controlador para el mapa interactivo electoral.
 */
class MapaController extends Controller
{
    use AppliesUserScope;

    private const METAS_BASE_MUNICIPIO = [
        // Centro Sur
        'MANIZALES'   => 1500,
        'VILLAMARIA'  => 450,
        'CHINCHINA'   => 420,
        'NEIRA'       => 220,
        'PALESTINA'   => 180,
        // Magdalena Caldense
        'LA DORADA'   => 500,
        'SAMANA'      => 180,
        'VICTORIA'    => 100,
        'NORCASIA'    => 90,
        // Alto Occidente
        'RIOSUCIO'    => 380,
        'SUPIA'       => 240,
        'FILADELFIA'  => 110,
        'MARMATO'     => 100,
        'LA MERCED'   => 80,
        // Bajo Occidente
        'ANSERMA'     => 280,
        'VITERBO'     => 150,
        'RISARALDA'   => 120,
        'BELALCAZAR'  => 120,
        'SAN JOSE'    => 70,
        // Norte
        'AGUADAS'     => 200,
        'SALAMINA'    => 160,
        'PACORA'      => 130,
        'ARANZAZU'    => 120,
        // Alto Oriente
        'PENSILVANIA' => 180,
        'MANZANARES'  => 160,
        'MARQUETALIA' => 140,
        'MARULANDA'   => 50,
    ];

    private const SUBREGION_POR_MUNICIPIO = [
        'MANIZALES'   => 'Centro Sur',
        'VILLAMARIA'  => 'Centro Sur',
        'CHINCHINA'   => 'Centro Sur',
        'NEIRA'       => 'Centro Sur',
        'PALESTINA'   => 'Centro Sur',
        'FILADELFIA'  => 'Alto Occidente',
        'LA MERCED'   => 'Alto Occidente',
        'MARMATO'     => 'Alto Occidente',
        'RIOSUCIO'    => 'Alto Occidente',
        'SUPIA'       => 'Alto Occidente',
        'ANSERMA'     => 'Bajo Occidente',
        'BELALCAZAR'  => 'Bajo Occidente',
        'RISARALDA'   => 'Bajo Occidente',
        'SAN JOSE'    => 'Bajo Occidente',
        'VITERBO'     => 'Bajo Occidente',
        'AGUADAS'     => 'Norte',
        'ARANZAZU'    => 'Norte',
        'PACORA'      => 'Norte',
        'SALAMINA'    => 'Norte',
        'MANZANARES'  => 'Alto Oriente',
        'MARQUETALIA' => 'Alto Oriente',
        'MARULANDA'   => 'Alto Oriente',
        'PENSILVANIA' => 'Alto Oriente',
        'LA DORADA'   => 'Magdalena Caldense',
        'NORCASIA'    => 'Magdalena Caldense',
        'SAMANA'      => 'Magdalena Caldense',
        'VICTORIA'    => 'Magdalena Caldense',
    ];

    public function __construct(private HierarchyService $hierarchy) {}

    private function normalizarMunicipioKey(?string $nombre): string
    {
        $upper = mb_strtoupper(trim((string) $nombre), 'UTF-8');
        return strtr($upper, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U']);
    }

    private function resolverMetaMunicipio(Territorio $territorio, $respPorMunicipio = null): int
    {
        if (!empty($territorio->meta_votos) && (int) $territorio->meta_votos > 0) {
            return (int) $territorio->meta_votos;
        }

        $key = $this->normalizarMunicipioKey($territorio->nombre);
        if ($respPorMunicipio === null) {
            $resp = ResponsableElectoral::where('nivel', 'municipio')->get()
                ->first(fn($r) => $this->normalizarMunicipioKey($r->municipio) === $key);
        } else {
            $resp = $respPorMunicipio[$key] ?? null;
        }

        if ($resp && (int) $resp->meta_votos > 0) {
            return (int) $resp->meta_votos;
        }

        return self::METAS_BASE_MUNICIPIO[$key] ?? 200;
    }

    private function resolverMetaPuesto(PuestoVotacion $puesto, $liderPuesto = null): int
    {
        if (!empty($puesto->meta_votos) && (int) $puesto->meta_votos > 0) {
            return (int) $puesto->meta_votos;
        }

        if ($liderPuesto && (int) $liderPuesto->meta_votos > 0) {
            return (int) $liderPuesto->meta_votos;
        }

        return max(15, (int) ($puesto->total_mesas ?: 1) * 10);
    }

    /**
     * Resolver ID de campaña con fallback inteligente.
     */
    protected function resolveCampanaId(Request $request, $user): ?int
    {
        $campanaId = $request->input('campana_id')
            ?? $user->campanas()->first()?->id
            ?? \App\Models\Campana::where('activa', true)->first()?->id
            ?? \App\Models\Campana::first()?->id
            ?? 1;

        return (int) $campanaId;
    }

    /**
     * Extraer filtros cruzados del request (estado, ha_votado, candidato_id, lider_id, sin_puesto).
     */
    protected function extractFiltros(Request $request): array
    {
        return array_filter([
            'estado'       => $request->input('estado'),
            'ha_votado'    => $request->input('ha_votado'),
            'candidato_id' => $request->input('candidato_id'),
            'lider_id'     => $request->input('lider_id'),
            'sin_puesto'   => $request->input('sin_puesto'),
        ], fn($v) => $v !== null && $v !== '');
    }

    /**
     * Aplicar filtros cruzados a un query Eloquent de Simpatizante.
     */
    protected function applyFiltrosSimpatizante($query, array $filtros)
    {
        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }
        if (isset($filtros['ha_votado']) && $filtros['ha_votado'] !== '') {
            $val = ($filtros['ha_votado'] === 'votaron' || $filtros['ha_votado'] === '1' || $filtros['ha_votado'] === 1 || $filtros['ha_votado'] === true);
            $query->where('ha_votado', $val);
        }
        if (!empty($filtros['candidato_id'])) {
            $query->apoyaCandidato((int) $filtros['candidato_id']);
        }
        if (!empty($filtros['lider_id'])) {
            $query->where('lider_id', (int) $filtros['lider_id']);
        }
        if (!empty($filtros['sin_puesto'])) {
            $query->whereNull('puesto_id');
        }
        return $query;
    }

    /**
     * Obtener territorios raíz (nivel superior accesible por el usuario).
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $campanaId = $this->resolveCampanaId($request, $user);

        if (!$campanaId || (!$user->hasRole('Superadministrador') && !$user->hasAccessToCampana($campanaId))) {
            return response()->json([
                'message' => 'Debe especificar una campaña válida'
            ], 400);
        }

        // Obtener territorios accesibles del usuario
        $territoriosAccesibles = $user->getAccessibleTerritoryIds();

        // Obtener los territorios raíz (nivel más alto de los accesibles)
        $territorios = Territorio::whereIn('id', $territoriosAccesibles)
            ->with('padre')
            ->withCount('hijos')
            ->get();

        // Identificar los de nivel más alto (que no tienen padre accesible)
        $territoriosRaiz = $territorios->filter(function ($territorio) use ($territoriosAccesibles) {
            return !$territorio->padre_id || !in_array($territorio->padre_id, $territoriosAccesibles);
        });

        // Obtener conteos de simpatizantes por territorio con filtros cruzados
        $filtros = $this->extractFiltros($request);
        $conteos = $this->obtenerConteosPorTerritorios($territoriosRaiz->pluck('id')->toArray(), (string) $campanaId, $filtros);

        $data = $territoriosRaiz->map(function ($territorio) use ($conteos) {
            return [
                'id' => $territorio->id,
                'nombre' => $territorio->nombre,
                'tipo' => $territorio->tipo,
                'codigo' => $territorio->codigo_divipola,
                'nivel' => $territorio->tipo,
                'tiene_hijos' => $territorio->hijos_count > 0,
                'conteo' => $conteos[$territorio->id] ?? 0,
                'centroide' => [
                    'lat' => $territorio->centroide_lat,
                    'lng' => $territorio->centroide_lng,
                ],
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'total' => $data->count(),
            ]
        ]);
    }

    /**
     * Obtener hijos de un territorio específico.
     * 
     * @param Request $request
     * @param string $territorioId
     * @return JsonResponse
     */
    public function hijos(Request $request, string $territorioId): JsonResponse
    {
        $user = $request->user();
        $campanaId = $this->resolveCampanaId($request, $user);

        if (!$campanaId || (!$user->hasRole('Superadministrador') && !$user->hasAccessToCampana($campanaId))) {
            return response()->json([
                'message' => 'Debe especificar una campaña válida'
            ], 400);
        }

        // Verificar acceso al territorio padre
        if (!$user->hasAccessToTerritorio($territorioId)) {
            return response()->json([
                'message' => 'No tiene acceso a este territorio'
            ], 403);
        }

        $territorio = Territorio::findOrFail($territorioId);

        // Obtener hijos accesibles
        $territoriosAccesibles = $user->getAccessibleTerritoryIds();
        $hijos = $territorio->hijos()
            ->whereIn('id', $territoriosAccesibles)
            ->withCount('hijos')
            ->get();

        // Obtener conteos con filtros cruzados
        $filtros = $this->extractFiltros($request);
        $conteos = $this->obtenerConteosPorTerritorios($hijos->pluck('id')->toArray(), (string) $campanaId, $filtros);

        $respMunicipios = ResponsableElectoral::where('nivel', 'municipio')->get()
            ->keyBy(fn($r) => $this->normalizarMunicipioKey($r->municipio));

        $data = $hijos->map(function ($hijo) use ($conteos, $respMunicipios) {
            $muniKey = $this->normalizarMunicipioKey($hijo->nombre);
            return [
                'id' => $hijo->id,
                'nombre' => $hijo->nombre,
                'tipo' => $hijo->tipo,
                'subregion' => self::SUBREGION_POR_MUNICIPIO[$muniKey] ?? null,
                'codigo' => $hijo->codigo_divipola,
                'nivel' => $hijo->nivel,
                'padre_id' => $hijo->padre_id,
                'tiene_hijos' => $hijo->hijos_count > 0,
                'conteo' => $conteos[$hijo->id] ?? 0,
                'meta_votos' => $hijo->tipo === 'municipio' ? $this->resolverMetaMunicipio($hijo, $respMunicipios) : ($hijo->meta_votos ?: 0),
                'centroide' => $hijo->centroide_lat_lng,
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'padre' => [
                'id' => $territorio->id,
                'nombre' => $territorio->nombre,
                'tipo' => $territorio->tipo,
            ],
            'meta' => [
                'total' => $data->count(),
            ]
        ]);
    }

    /**
     * Obtener jerarquía completa (breadcrumb) de un territorio.
     * 
     * @param string $territorioId
     * @return JsonResponse
     */
    public function jerarquia(Request $request, string $territorioId): JsonResponse
    {
        $user = $request->user();

        if (!$user->hasAccessToTerritorio($territorioId)) {
            return response()->json([
                'message' => 'No tiene acceso a este territorio'
            ], 403);
        }

        // Obtener jerarquía en una sola consulta CTE recursiva
        $jerarquia = $this->hierarchy->getJerarquia((int) $territorioId);
        foreach ($jerarquia as $key => $item) {
            $jerarquia[$key]['nivel'] = $key;
        }

        return response()->json(['data' => $jerarquia]);
    }

    /**
     * Obtener datos GeoJSON de un territorio para renderizado en mapa.
     * SIMPLIFICADO PARA MYSQL - Retorna punto centroide en lugar de polígono
     * 
     * @param Request $request
     * @param string $territorioId
     * @return JsonResponse
     */
    public function geojson(Request $request, string $territorioId): JsonResponse
    {
        $user = $request->user();

        if (!$user->hasAccessToTerritorio($territorioId)) {
            return response()->json([
                'message' => 'No tiene acceso a este territorio'
            ], 403);
        }

        $territorio = Territorio::findOrFail($territorioId);

        // MySQL simplificado: retornar punto centroide
        return response()->json([
            'type' => 'Feature',
            'id' => $territorio->id,
            'properties' => [
                'nombre' => $territorio->nombre,
                'tipo' => $territorio->tipo,
                'codigo' => $territorio->codigo_divipola,
            ],
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [$territorio->centroide_lng, $territorio->centroide_lat],
            ],
        ]);
    }

    /**
     * Obtener GeoJSON de múltiples territorios (para un nivel completo).
     * SIMPLIFICADO PARA MYSQL - Retorna puntos centroides
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function geojsonMultiple(Request $request): JsonResponse
    {
        $user = $request->user();
        $campanaId = $this->resolveCampanaId($request, $user);
        $territorioIds = $request->input('ids', []);

        if (empty($territorioIds)) {
            return response()->json([
                'message' => 'Debe especificar al menos un territorio'
            ], 400);
        }

        // Filtrar solo territorios accesibles
        $territoriosAccesibles = $user->getAccessibleTerritoryIds();
        $territorioIds = array_intersect($territorioIds, $territoriosAccesibles);

        if (empty($territorioIds)) {
            return response()->json([
                'type' => 'FeatureCollection',
                'features' => []
            ]);
        }

        // Obtener conteos si se especifica campaña
        $conteos = [];
        if ($campanaId && $user->hasAccessToCampana($campanaId)) {
            $conteos = $this->obtenerConteosPorTerritorios($territorioIds, $campanaId);
        }

        // Obtener territorios
        $territorios = Territorio::whereIn('id', $territorioIds)->get();

        $features = $territorios->map(function ($territorio) use ($conteos) {
            return [
                'type' => 'Feature',
                'id' => $territorio->id,
                'properties' => [
                    'nombre' => $territorio->nombre,
                    'tipo' => $territorio->tipo,
                    'codigo' => $territorio->codigo_divipola,
                    'conteo' => $conteos[$territorio->id] ?? 0,
                ],
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [$territorio->centroide_lng, $territorio->centroide_lat],
                ],
            ];
        })->toArray();

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
        ]);
    }

    /**
     * Obtener puestos de votación de un territorio.
     * 
     * @param Request $request
     * @param string $territorioId
     * @return JsonResponse
     */
    public function puestos(Request $request, string $territorioId): JsonResponse
    {
        $user = $request->user();
        $campanaId = $this->resolveCampanaId($request, $user);

        if (!$user->hasAccessToTerritorio($territorioId)) {
            return response()->json([
                'message' => 'No tiene acceso a este territorio'
            ], 403);
        }

        $territorio = Territorio::findOrFail($territorioId);
        $descendientes = $this->getDescendientesRecursivos($territorioId);
        $subIds = array_merge([$territorioId], $descendientes);

        $query = PuestoVotacion::query();

        if ($territorio->tipo === 'departamento' || $territorio->tipo === 'municipio') {
            $query->whereIn('territorio_id', $subIds);
        } else {
            $sinAcentos = strtr($territorio->nombre, [
                'á'=>'a', 'é'=>'e', 'í'=>'i', 'ó'=>'o', 'ú'=>'u',
                'Á'=>'A', 'É'=>'E', 'Í'=>'I', 'Ó'=>'O', 'Ú'=>'U',
            ]);
            $nombreLimpio = strtoupper(trim(preg_replace('/^(comuna\s*\d+\s*-?\s*|corregimiento\s*\d+\s*-?\s*|vereda\s*|barrio\s*)/i', '', $sinAcentos)));
            $query->where(function($q) use ($subIds, $territorio, $nombreLimpio) {
                $q->whereIn('territorio_id', $subIds);
                if (!empty($nombreLimpio) && $territorio->padre_id) {
                    $q->orWhere(function($sub) use ($territorio, $nombreLimpio) {
                        $sub->where('territorio_id', $territorio->padre_id)
                            ->whereRaw('UPPER(comuna) LIKE ?', ["%{$nombreLimpio}%"]);
                    });
                }
            });
        }

        $puestos = $query->with('territorio:id,nombre')->orderBy('territorio_id')->orderBy('id')->get();
        $filtros = $this->extractFiltros($request);

        // Obtener conteos detallados por puesto aplicando filtros cruzados
        $conteos = [];
        $validadosPorPuesto = [];
        $votaronPorPuesto = [];

        if ($campanaId && ($user->hasRole('Superadministrador') || $user->hasAccessToCampana($campanaId))) {
            $simpQuery = Simpatizante::where('campana_id', $campanaId)
                ->whereIn('puesto_id', $puestos->pluck('id'));

            $this->applyFiltrosSimpatizante($simpQuery, $filtros);

            $rows = $simpQuery
                ->groupBy('puesto_id')
                ->selectRaw("
                    puesto_id,
                    COUNT(*) as total,
                    SUM(CASE WHEN estado = 'validado' THEN 1 ELSE 0 END) as validados,
                    SUM(CASE WHEN ha_votado = true THEN 1 ELSE 0 END) as votaron
                ")
                ->get();

            foreach ($rows as $r) {
                $conteos[$r->puesto_id] = (int) $r->total;
                $validadosPorPuesto[$r->puesto_id] = (int) $r->validados;
                $votaronPorPuesto[$r->puesto_id] = (int) $r->votaron;
            }
        }

        // Cargar responsables electorales por nivel para enriquecer cada puesto
        $responsablesAll = ResponsableElectoral::all();
        $respPorMunicipio = $responsablesAll->where('nivel', 'municipio')->keyBy(fn($r) => $this->normalizarMunicipioKey($r->municipio));
        $respPorComuna    = $responsablesAll->where('nivel', 'comuna')->keyBy(fn($r) => $this->normalizarMunicipioKey($r->municipio) . '__' . trim((string) $r->comuna));
        $respPorPuesto    = $responsablesAll->where('nivel', 'puesto')->keyBy('puesto_id');
        $respMesasGroup   = $responsablesAll->where('nivel', 'mesa')->groupBy('puesto_id');

        $data = $puestos->map(function ($puesto) use ($conteos, $validadosPorPuesto, $votaronPorPuesto, $respPorMunicipio, $respPorComuna, $respPorPuesto, $respMesasGroup) {
            $muniUpper = mb_strtoupper($puesto->territorio?->nombre ?? 'MANIZALES', 'UTF-8');
            $muniKey = $this->normalizarMunicipioKey($muniUpper);
            $liderMuni = $respPorMunicipio[$muniKey] ?? null;
            $liderComuna = $respPorComuna[$muniKey . '__' . trim((string) $puesto->comuna)] ?? null;
            $liderPuesto = $respPorPuesto[$puesto->id] ?? null;
            $testigosMesas = $respMesasGroup[$puesto->id] ?? collect();

            $conteoActual = $conteos[$puesto->id] ?? 0;
            $censoTotal   = (int) ($puesto->censo_total ?? 0);
            $metaPuesto   = $this->resolverMetaPuesto($puesto, $liderPuesto);
            $metaMuni     = $puesto->territorio ? $this->resolverMetaMunicipio($puesto->territorio, $respPorMunicipio) : (self::METAS_BASE_MUNICIPIO[$muniKey] ?? 200);
            $faltantes    = max(0, $metaPuesto - $conteoActual);
            $pctCenso     = $censoTotal > 0 ? round(($conteoActual / $censoTotal) * 100, 2) : 0;
            $pctMeta      = $metaPuesto > 0 ? min(100, (int) round(($conteoActual / $metaPuesto) * 100)) : 0;

            return [
                'id' => $puesto->id,
                'territorio_id' => $puesto->territorio_id,
                'departamento' => 'CALDAS',
                'subregion' => self::SUBREGION_POR_MUNICIPIO[$muniKey] ?? 'Caldas',
                'municipio' => $muniUpper,
                'nombre' => $puesto->nombre,
                'codigo' => $puesto->codigo_registraduria,
                'direccion' => $puesto->direccion,
                'total_mesas' => $puesto->total_mesas,
                'comuna' => $puesto->comuna,
                'mujeres' => $puesto->mujeres ?? 0,
                'hombres' => $puesto->hombres ?? 0,
                'censo_total' => $censoTotal,
                'latitud' => $puesto->latitud,
                'longitud' => $puesto->longitud,
                'conteo' => $conteoActual,
                'validados_count' => $validadosPorPuesto[$puesto->id] ?? 0,
                'votaron_count' => $votaronPorPuesto[$puesto->id] ?? 0,
                'meta_votos' => $metaPuesto,
                'meta_municipio' => $metaMuni,
                'faltantes' => $faltantes,
                'porcentaje_censo' => $pctCenso,
                'porcentaje_meta' => $pctMeta,
                'lider_puesto' => $liderPuesto ? [
                    'id' => $liderPuesto->id,
                    'nombre' => $liderPuesto->nombre,
                    'telefono' => $liderPuesto->telefono,
                    'cargo' => $liderPuesto->cargo,
                    'meta_votos' => $liderPuesto->meta_votos,
                ] : null,
                'lider_comuna' => $liderComuna ? [
                    'id' => $liderComuna->id,
                    'nombre' => $liderComuna->nombre,
                    'telefono' => $liderComuna->telefono,
                    'cargo' => $liderComuna->cargo,
                ] : null,
                'lider_municipio' => $liderMuni ? [
                    'id' => $liderMuni->id,
                    'nombre' => $liderMuni->nombre,
                    'telefono' => $liderMuni->telefono,
                    'cargo' => $liderMuni->cargo,
                ] : null,
                'testigos_mesas_count' => $testigosMesas->count(),
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'total' => $data->count(),
            ]
        ]);
    }

    /**
     * Obtener puestos de votación en formato GeoJSON.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function puestosGeojson(Request $request): JsonResponse
    {
        $user = $request->user();
        $territorioId = $request->input('territorio_id');
        $campanaId = $this->resolveCampanaId($request, $user);

        if (!$territorioId || !$user->hasAccessToTerritorio($territorioId)) {
            return response()->json([
                'message' => 'Territorio no válido o sin acceso'
            ], 403);
        }

        $puestos = PuestoVotacion::where('territorio_id', $territorioId)->get();

        // Obtener conteos
        $conteos = [];
        if ($campanaId && $user->hasAccessToCampana($campanaId)) {
            $conteos = Simpatizante::where('campana_id', $campanaId)
                ->whereIn('puesto_id', $puestos->pluck('id'))
                ->groupBy('puesto_id')
                ->selectRaw('puesto_id, COUNT(*) as total')
                ->pluck('total', 'puesto_id')
                ->toArray();
        }

        $features = $puestos->filter(fn($p) => $p->latitud && $p->longitud)
            ->map(function ($puesto) use ($conteos) {
            return [
                'type' => 'Feature',
                'id' => $puesto->id,
                'properties' => [
                    'nombre' => $puesto->nombre,
                    'codigo' => $puesto->codigo_registraduria,
                    'direccion' => $puesto->direccion,
                    'total_mesas' => $puesto->total_mesas,
                    'comuna' => $puesto->comuna,
                    'mujeres' => $puesto->mujeres,
                    'hombres' => $puesto->hombres,
                    'censo_total' => $puesto->censo_total,
                    'conteo' => $conteos[$puesto->id] ?? 0,
                ],
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [
                        (float) $puesto->longitud,
                        (float) $puesto->latitud,
                    ],
                ],
            ];
        });

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
        ]);
    }

    /**
     * Obtener estadísticas de un territorio.
     * 
     * @param Request $request
     * @param string $territorioId
     * @return JsonResponse
     */
    public function estadisticas(Request $request, string $territorioId): JsonResponse
    {
        $user = $request->user();
        $campanaId = $this->resolveCampanaId($request, $user);

        if (!$user->hasAccessToTerritorio($territorioId)) {
            return response()->json([
                'message' => 'No tiene acceso a este territorio'
            ], 403);
        }

        if (!$campanaId || (!$user->hasRole('Superadministrador') && !$user->hasAccessToCampana($campanaId))) {
            return response()->json([
                'message' => 'Debe especificar una campaña válida'
            ], 400);
        }

        // Obtener todos los territorios descendientes (versión MySQL)
        $descendientes = $this->getDescendientesRecursivos($territorioId);
        $territorioIds = array_merge([$territorioId], $descendientes);
        $filtros = $this->extractFiltros($request);

        $baseQuery = Simpatizante::where('campana_id', $campanaId)
            ->whereIn('territorio_id', $territorioIds);
        $this->applyFiltrosSimpatizante($baseQuery, $filtros);

        // Conteos generales (filtrados)
        $totalSimpatizantes = (clone $baseQuery)->count();

        // Por estado (sobre el universo sin filtro de estado para que los widgets de estado siempre muestren sus totales)
        $filtrosSinEstado = $filtros;
        unset($filtrosSinEstado['estado']);
        $estadoQuery = Simpatizante::where('campana_id', $campanaId)
            ->whereIn('territorio_id', $territorioIds);
        $this->applyFiltrosSimpatizante($estadoQuery, $filtrosSinEstado);

        $porEstado = $estadoQuery
            ->groupBy('estado')
            ->selectRaw('estado, COUNT(*) as total')
            ->pluck('total', 'estado');

        $conFormulario = (clone $baseQuery)
            ->whereNotNull('formulario_id')
            ->count();

        $conPuestoMesa = (clone $baseQuery)
            ->whereNotNull('puesto_id')
            ->whereNotNull('mesa')
            ->count();

        $totalVotaron = (clone $baseQuery)
            ->where('ha_votado', true)
            ->count();

        $puestosCenso = PuestoVotacion::whereIn('territorio_id', $territorioIds);
        $totalCenso   = (int) (clone $puestosCenso)->sum('censo_total');
        $totalMujeres = (int) (clone $puestosCenso)->sum('mujeres');
        $totalHombres = (int) (clone $puestosCenso)->sum('hombres');
        $totalMesas   = (int) (clone $puestosCenso)->sum('total_mesas');
        $totalPuestos = (int) (clone $puestosCenso)->count();

        // Calcular meta real del territorio (municipio o suma de municipios para Centro Sur)
        $territorioActual = Territorio::find($territorioId);
        $respMunicipios = ResponsableElectoral::where('nivel', 'municipio')->get()
            ->keyBy(fn($r) => $this->normalizarMunicipioKey($r->municipio));

        $metaVotos = 0;
        if ($territorioActual) {
            if ($territorioActual->tipo === 'departamento') {
                $munis = Territorio::where('padre_id', $territorioActual->id)
                    ->where('tipo', 'municipio')
                    ->get();
                $metaVotos = $munis->sum(fn($m) => $this->resolverMetaMunicipio($m, $respMunicipios));
            } else {
                $metaVotos = $this->resolverMetaMunicipio($territorioActual, $respMunicipios);
            }
        }

        return response()->json([
            'territorio_id' => $territorioId,
            'campana_id' => $campanaId,
            'total_simpatizantes' => $totalSimpatizantes,
            'por_estado' => $porEstado,
            'con_formulario' => $conFormulario,
            'con_puesto_mesa' => $conPuestoMesa,
            'total_votaron' => $totalVotaron,
            'total_censo' => $totalCenso,
            'total_mujeres' => $totalMujeres,
            'total_hombres' => $totalHombres,
            'total_mesas' => $totalMesas,
            'total_puestos' => $totalPuestos,
            'meta_votos' => $metaVotos,
            'porcentaje_evidencia' => $totalSimpatizantes > 0 
                ? round(($conFormulario / $totalSimpatizantes) * 100, 2) 
                : 0,
            'porcentaje_ubicacion' => $totalSimpatizantes > 0 
                ? round(($conPuestoMesa / $totalSimpatizantes) * 100, 2) 
                : 0,
        ]);
    }

    /**
     * Buscar en el mapa por coordenadas o nombre.
     * SIMPLIFICADO PARA MYSQL - Sin búsqueda geográfica
     * 
     * @param Request $request
     * @return JsonResponse
     */
    /**
     * Búsqueda universal rápida para Spotlight (Ctrl+K).
     * Retorna territorios, puestos de votación y simpatizantes categorizados.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function buscar(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = trim($request->input('q', ''));

        if (strlen($query) < 2) {
            return response()->json([
                'data' => [
                    'territorios' => [],
                    'puestos' => [],
                    'simpatizantes' => [],
                ]
            ]);
        }

        $territoriosAccesibles = $user->getAccessibleTerritoryIds();
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        // 1. Territorios (Municipios, Comunas, Veredas, Barrios)
        $territorios = Territorio::whereIn('id', $territoriosAccesibles)
            ->where('nombre', $likeOp, "%{$query}%")
            ->with('padre:id,nombre')
            ->limit(6)
            ->get(['id', 'nombre', 'tipo', 'codigo_divipola', 'centroide_lat', 'centroide_lng', 'padre_id'])
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'nombre' => $item->nombre,
                    'tipo' => $item->tipo,
                    'padre' => $item->padre?->nombre,
                    'codigo' => $item->codigo_divipola,
                    'lat' => (float) $item->centroide_lat,
                    'lng' => (float) $item->centroide_lng,
                ];
            });

        // 2. Puestos de votación
        $puestos = PuestoVotacion::whereIn('territorio_id', $territoriosAccesibles)
            ->where(function ($q) use ($query, $likeOp) {
                $q->where('nombre', $likeOp, "%{$query}%")
                  ->orWhere('direccion', $likeOp, "%{$query}%");
            })
            ->with('territorio:id,nombre')
            ->limit(8)
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'territorio_id' => $p->territorio_id,
                    'nombre' => $p->nombre,
                    'direccion' => $p->direccion,
                    'comuna' => $p->comuna,
                    'total_mesas' => $p->total_mesas,
                    'mujeres' => (int) ($p->mujeres ?? 0),
                    'hombres' => (int) ($p->hombres ?? 0),
                    'censo' => (int) ($p->censo_total ?? 0),
                    'censo_total' => (int) ($p->censo_total ?? 0),
                    'meta_votos' => $this->resolverMetaPuesto($p),
                    'municipio' => $p->territorio?->nombre,
                    'lat' => (float) $p->latitud,
                    'lng' => (float) $p->longitud,
                ];
            });

        // 3. Simpatizantes (restringidos por territorio y campañas del usuario)
        $campanaId = $this->resolveCampanaId($request, $user);
        $simpatizantesQuery = Simpatizante::whereIn('territorio_id', $territoriosAccesibles)
            ->enCampanasDeUsuario($user);

        if ($campanaId && ($user->hasRole('Superadministrador') || $user->hasAccessToCampana((string) $campanaId))) {
            $simpatizantesQuery->where('campana_id', $campanaId);
        }

        $simpatizantes = $simpatizantesQuery
            ->where(function ($q) use ($query, $likeOp) {
                $q->where('nombres', $likeOp, "%{$query}%")
                  ->orWhere('apellidos', $likeOp, "%{$query}%");
            })
            ->with(['puesto:id,nombre', 'territorio:id,nombre'])
            ->limit(6)
            ->get(['id', 'nombres', 'apellidos', 'puesto_id', 'territorio_id', 'mesa', 'ha_votado', 'estado'])
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'nombre_completo' => "{$s->nombres} {$s->apellidos}",
                    'puesto' => $s->puesto?->nombre,
                    'municipio' => $s->territorio?->nombre,
                    'mesa' => $s->mesa,
                    'ha_votado' => (bool) $s->ha_votado,
                    'estado' => $s->estado,
                ];
            });

        return response()->json([
            'data' => [
                'territorios' => $territorios,
                'puestos' => $puestos,
                'simpatizantes' => $simpatizantes,
            ]
        ]);
    }

    /**
     * Alternar estado de voto de un simpatizante (Día D).
     * 
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function toggleVoto(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $simpatizante = Simpatizante::findOrFail($id);

        if (
            !$user->hasAccessToTerritorio((string) $simpatizante->territorio_id) ||
            !$user->hasAccessToCampana((string) $simpatizante->campana_id)
        ) {
            return response()->json([
                'message' => 'No tiene autorización para modificar este simpatizante'
            ], 403);
        }

        $simpatizante->ha_votado = !$simpatizante->ha_votado;
        $simpatizante->hora_voto = $simpatizante->ha_votado ? now() : null;
        $simpatizante->actualizado_por = $user->id;
        $simpatizante->save();

        \App\Models\Auditoria::registrar('toggle_voto', 'simpatizante', $simpatizante->id, [
            'ha_votado' => (bool) $simpatizante->ha_votado,
            'hora_voto' => $simpatizante->hora_voto?->toIso8601String(),
        ]);

        return response()->json([
            'message' => 'Estado de voto actualizado',
            'id' => $simpatizante->id,
            'ha_votado' => (bool) $simpatizante->ha_votado,
            'hora_voto' => $simpatizante->hora_voto?->format('H:i'),
        ]);
    }

    /**
     * Obtener conteos de simpatizantes por territorio usando HierarchyService.
     * Una sola query CTE recursiva en lugar de N+1 queries.
     */
    private function obtenerConteosPorTerritorios(array $territorioIds, string $campanaId, array $filtros = []): array
    {
        return $this->hierarchy->getConteosPorTerritorios(
            array_map('intval', $territorioIds),
            (int) $campanaId,
            $filtros
        );
    }

    /**
     * Obtener descendientes de un territorio (delegado a HierarchyService).
     */
    private function getDescendientesRecursivos(int $territorioId, array &$result = []): array
    {
        $result = $this->hierarchy->getDescendientes($territorioId);
        return $result;
    }

    /**
     * Obtener lista de simpatizantes de un territorio para mostrar en el mapa.
     * Devuelve solo datos no sensibles (nombre, estado, puesto, mesa).
     */
    public function simpatizantes(Request $request, string $territorioId): JsonResponse
    {
        $user = $request->user();
        $campanaId = $this->resolveCampanaId($request, $user);
        $puestoId  = $request->input('puesto_id');
        $mesa      = $request->input('mesa');
        $estado    = $request->input('estado');
        $buscar    = trim((string) $request->input('buscar', ''));
        $porPagina = min((int) $request->input('por_pagina', 50), 100);
        $pagina    = max((int) ($request->input('pagina') ?? $request->input('page', 1)), 1);

        if (!$user->hasAccessToTerritorio($territorioId)) {
            return response()->json(['message' => 'Sin acceso a este territorio'], 403);
        }

        // Obtener todos los descendientes del territorio
        $descendientes = $this->getDescendientesRecursivos((int)$territorioId);
        $territorioIds = array_merge([(int)$territorioId], $descendientes);

        $baseQuery = DB::table('simpatizantes as s')
            ->whereIn('s.territorio_id', $territorioIds)
            ->whereNull('s.deleted_at');

        if ($campanaId) {
            $baseQuery->where('s.campana_id', $campanaId);
        }
        if ($puestoId) {
            $baseQuery->where('s.puesto_id', $puestoId);
        }
        if ($mesa) {
            $baseQuery->where('s.mesa', $mesa);
        }

        // Resumen real sobre el conjunto base (antes del filtro de estado/búsqueda)
        $statsRow = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) as total_base,
                SUM(CASE WHEN s.estado = 'validado' THEN 1 ELSE 0 END) as total_validados,
                SUM(CASE WHEN s.estado != 'validado' THEN 1 ELSE 0 END) as total_pendientes,
                SUM(CASE WHEN s.ha_votado = true THEN 1 ELSE 0 END) as total_votaron
            ")
            ->first();

        $query = (clone $baseQuery)
            ->leftJoin('puestos_votacion as p', 's.puesto_id', '=', 'p.id')
            ->leftJoin('territorios as t', 's.territorio_id', '=', 't.id')
            ->select(
                's.id',
                's.nombres',
                's.apellidos',
                's.estado',
                's.mesa',
                's.ha_votado',
                's.hora_voto',
                's.territorio_id',
                't.nombre as territorio_nombre',
                's.puesto_id',
                'p.nombre as puesto_nombre',
                'p.latitud',
                'p.longitud',
                's.created_at'
            );

        if (!empty($estado)) {
            $query->where('s.estado', $estado);
        }

        if ($buscar !== '') {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($buscar, $likeOp) {
                $q->where('s.nombres', $likeOp, "%{$buscar}%")
                  ->orWhere('s.apellidos', $likeOp, "%{$buscar}%")
                  ->orWhereRaw("CONCAT(s.nombres, ' ', s.apellidos) {$likeOp} ?", ["%{$buscar}%"]);

                if (is_numeric($buscar)) {
                    $hash = (new Simpatizante)->generateBlindIndex($buscar);
                    $q->orWhere('s.cedula_hash', $hash);
                }
            });
        }

        $query->orderBy('s.apellidos')->orderBy('s.nombres');

        $items = $query->paginate($porPagina, ['*'], 'page', $pagina);

        $data = collect($items->items())->map(fn($s) => [
            'id'                => $s->id,
            'nombre_completo'   => trim($s->nombres . ' ' . $s->apellidos),
            'nombres'           => $s->nombres,
            'apellidos'         => $s->apellidos,
            'estado'            => $s->estado,
            'mesa'              => $s->mesa,
            'ha_votado'         => (bool) $s->ha_votado,
            'hora_voto'         => $s->hora_voto ? substr((string) $s->hora_voto, 11, 5) : null,
            'territorio_id'     => $s->territorio_id,
            'territorio_nombre' => $s->territorio_nombre,
            'puesto_id'         => $s->puesto_id,
            'puesto_nombre'     => $s->puesto_nombre,
            'lat'               => $s->latitud ? (float)$s->latitud : null,
            'lng'               => $s->longitud ? (float)$s->longitud : null,
        ]);

        return response()->json([
            'data' => $data,
            'meta' => [
                'total'            => $items->total(),
                'total_base'       => (int) ($statsRow->total_base ?? 0),
                'total_validados'  => (int) ($statsRow->total_validados ?? 0),
                'total_pendientes' => (int) ($statsRow->total_pendientes ?? 0),
                'total_votaron'    => (int) ($statsRow->total_votaron ?? 0),
                'pagina_actual'    => $items->currentPage(),
                'total_paginas'    => $items->lastPage(),
                'por_pagina'       => $porPagina,
            ],
        ]);
    }

    /**
     * Actualizar directamente la meta de votos de un municipio / territorio.
     */
    public function actualizarMetaTerritorio(Request $request, string $territorioId): JsonResponse
    {
        $user = $request->user();
        if (!$user->hasAccessToTerritorio($territorioId)) {
            return response()->json(['message' => 'No tiene acceso a este territorio'], 403);
        }

        $validated = $request->validate([
            'meta_votos' => 'required|integer|min:1|max:500000',
        ]);

        $territorio = Territorio::findOrFail($territorioId);
        $territorio->meta_votos = (int) $validated['meta_votos'];
        $territorio->save();

        // Sincronizar también con el coordinador municipal en responsables_electorales si existe
        if ($territorio->tipo === 'municipio') {
            $key = $this->normalizarMunicipioKey($territorio->nombre);
            $respMuni = ResponsableElectoral::where('nivel', 'municipio')->get()
                ->first(fn($r) => $this->normalizarMunicipioKey($r->municipio) === $key);
            if ($respMuni) {
                $respMuni->meta_votos = (int) $validated['meta_votos'];
                $respMuni->save();
            }
        }

        Auditoria::registrar('meta_territorio_actualizada', 'territorios', $territorio->id, [
            'nombre' => $territorio->nombre,
            'meta_votos' => $territorio->meta_votos,
        ]);

        return response()->json([
            'message' => 'Meta del municipio actualizada correctamente.',
            'data' => [
                'id' => $territorio->id,
                'nombre' => $territorio->nombre,
                'meta_votos' => (int) $territorio->meta_votos,
            ],
        ]);
    }

    /**
     * Actualizar directamente la meta de votos de un puesto de votación (tenga o no líder asignado).
     */
    public function actualizarMetaPuesto(Request $request, string $puestoId): JsonResponse
    {
        $user = $request->user();
        $puesto = PuestoVotacion::findOrFail($puestoId);

        if (!$user->hasAccessToTerritorio($puesto->territorio_id)) {
            return response()->json(['message' => 'No tiene acceso a este puesto'], 403);
        }

        $validated = $request->validate([
            'meta_votos' => 'required|integer|min:1|max:100000',
        ]);

        $puesto->meta_votos = (int) $validated['meta_votos'];
        $puesto->save();

        // Sincronizar también con el líder del puesto si ya existe uno asignado
        $liderPuesto = ResponsableElectoral::where('nivel', 'puesto')
            ->where('puesto_id', $puesto->id)
            ->first();
        if ($liderPuesto) {
            $liderPuesto->meta_votos = (int) $validated['meta_votos'];
            $liderPuesto->save();
        }

        $campanaId = $this->resolveCampanaId($request, $user);
        $conteoActual = $campanaId
            ? Simpatizante::where('campana_id', $campanaId)->where('puesto_id', $puesto->id)->count()
            : 0;
        $meta = (int) $puesto->meta_votos;
        $faltantes = max(0, $meta - $conteoActual);
        $pctMeta = $meta > 0 ? min(100, (int) round(($conteoActual / $meta) * 100)) : 0;

        Auditoria::registrar('meta_puesto_actualizada', 'puestos_votacion', $puesto->id, [
            'nombre' => $puesto->nombre,
            'meta_votos' => $meta,
        ]);

        return response()->json([
            'message' => 'Meta del puesto actualizada correctamente.',
            'data' => [
                'id' => $puesto->id,
                'meta_votos' => $meta,
                'conteo' => $conteoActual,
                'faltantes' => $faltantes,
                'porcentaje_meta' => $pctMeta,
            ],
        ]);
    }
}
