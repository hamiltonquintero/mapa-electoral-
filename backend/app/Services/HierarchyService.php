<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Servicio centralizado para navegación jerárquica de territorios.
 *
 * Reemplaza la lógica duplicada que existía en:
 *   - App\Models\User
 *   - App\Models\Territorio
 *   - App\Http\Controllers\Api\MapaController
 *
 * Usa una CTE recursiva en una sola query SQL para obtener todos los
 * descendientes de un territorio sin N+1 queries.
 * Los resultados se cachean 5 minutos por usuario para evitar recalcular
 * en cada request protegido.
 */
class HierarchyService
{
    /** TTL del caché en segundos */
    private const CACHE_TTL = 300;

    /**
     * Obtener IDs de todos los descendientes de un territorio (una sola query).
     *
     * @param  int   $territorioId  ID raíz
     * @param  bool  $incluirRaiz   Si true, incluye el propio $territorioId en el resultado
     * @return int[]
     */
    public function getDescendientes(int $territorioId, bool $incluirRaiz = false): array
    {
        $rows = DB::select("
            WITH RECURSIVE arbol AS (
                SELECT id FROM territorios WHERE padre_id = ?
                UNION ALL
                SELECT t.id FROM territorios t
                INNER JOIN arbol a ON t.padre_id = a.id
            )
            SELECT id FROM arbol
        ", [$territorioId]);

        $ids = array_column($rows, 'id');

        if ($incluirRaiz) {
            array_unshift($ids, $territorioId);
        }

        return $ids;
    }

    /**
     * Obtener todos los IDs de territorios accesibles por un usuario.
     * Resultado cacheado 5 min por usuario.
     *
     * Para Superadministrador devuelve todos los IDs del sistema.
     * Para otros roles devuelve los territorios asignados + sus descendientes.
     *
     * @param  \App\Models\User  $user
     * @return int[]
     */
    public function getAccessibleTerritoryIds($user): array
    {
        $cacheKey = "accessible_territories_user_{$user->id}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user) {
            if ($user->hasRole('Superadministrador')) {
                return DB::table('territorios')->pluck('id')->toArray();
            }

            $asignados = DB::table('usuario_territorio')
                ->where('user_id', $user->id)
                ->pluck('territorio_id')
                ->toArray();

            if (empty($asignados)) {
                return [];
            }

            $asignadosInt = array_map('intval', $asignados);
            $descendientes = $this->getDescendientesMultiples($asignadosInt);

            return array_values(array_unique(array_merge($asignadosInt, $descendientes)));
        });
    }

    /**
     * Invalidar el caché de territorios accesibles de un usuario.
     * Llamar cuando se cambian los territorios asignados al usuario.
     *
     * @param  int  $userId
     */
    public function invalidateUserCache(int $userId): void
    {
        Cache::forget("accessible_territories_user_{$userId}");
    }

    /**
     * Obtener la jerarquía (ancestros) de un territorio hacia arriba.
     * Devuelve array ordenado desde el más alto (departamento) hasta el nodo.
     *
     * @param  int  $territorioId
     * @return array  [{id, nombre, tipo}, ...]
     */
    public function getJerarquia(int $territorioId): array
    {
        $rows = DB::select("
            WITH RECURSIVE jerarquia AS (
                SELECT id, nombre, tipo, padre_id, 0 AS nivel
                FROM territorios WHERE id = ?
                UNION ALL
                SELECT t.id, t.nombre, t.tipo, t.padre_id, j.nivel + 1
                FROM territorios t
                INNER JOIN jerarquia j ON t.id = j.padre_id
            )
            SELECT id, nombre, tipo, nivel FROM jerarquia ORDER BY nivel DESC
        ", [$territorioId]);

        return array_map(fn($r) => [
            'id'     => $r->id,
            'nombre' => $r->nombre,
            'tipo'   => $r->tipo,
            'nivel'  => $r->nivel,
        ], $rows);
    }

    /**
     * Obtener IDs de todos los descendientes de múltiples territorios
     * en una sola query usando OR en los anclajes de la CTE.
     *
     * Más eficiente que llamar getDescendientes() N veces en un loop.
     *
     * @param  int[]  $territorioIds
     * @return int[]  Array plano con todos los IDs (sin los raíz)
     */
    public function getDescendientesMultiples(array $territorioIds): array
    {
        if (empty($territorioIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($territorioIds), '?'));

        $rows = DB::select("
            WITH RECURSIVE arbol AS (
                SELECT id FROM territorios WHERE padre_id IN ({$placeholders})
                UNION ALL
                SELECT t.id FROM territorios t
                INNER JOIN arbol a ON t.padre_id = a.id
            )
            SELECT DISTINCT id FROM arbol
        ", $territorioIds);

        return array_column($rows, 'id');
    }

    /**
     * Obtener conteos de simpatizantes agregados por territorio
     * (territorio + todos sus descendientes), soportando filtros cruzados.
     *
     * @param  int[]   $territorioIds  Lista de territorios para contar
     * @param  int     $campanaId
     * @param  array   $filtros        Filtros opcionales: estado, ha_votado, lider_id, candidato_id
     * @return array   [territorio_id => total]
     */
    public function getConteosPorTerritorios(array $territorioIds, int $campanaId, array $filtros = []): array
    {
        if (empty($territorioIds)) {
            return [];
        }

        $territorioIds = array_values(array_unique(array_map('intval', $territorioIds)));
        $placeholders  = implode(',', array_fill(0, count($territorioIds), '?'));

        $bindings = array_merge($territorioIds, [$campanaId]);
        $extraConditions = '';

        if (!empty($filtros['estado'])) {
            $extraConditions .= ' AND s.estado = ?';
            $bindings[] = $filtros['estado'];
        }

        if (isset($filtros['ha_votado']) && $filtros['ha_votado'] !== '' && $filtros['ha_votado'] !== null) {
            $haVotadoBool = ($filtros['ha_votado'] === 'votaron' || $filtros['ha_votado'] === '1' || $filtros['ha_votado'] === 1 || $filtros['ha_votado'] === true);
            $extraConditions .= $haVotadoBool ? ' AND s.ha_votado = true' : ' AND s.ha_votado = false';
        }

        if (!empty($filtros['lider_id'])) {
            $extraConditions .= ' AND s.lider_id = ?';
            $bindings[] = (int) $filtros['lider_id'];
        }

        if (!empty($filtros['candidato_id'])) {
            $extraConditions .= ' AND EXISTS (SELECT 1 FROM simpatizante_candidato sc WHERE sc.simpatizante_id = s.id AND sc.candidato_id = ?)';
            $bindings[] = (int) $filtros['candidato_id'];
        }

        // Una sola consulta CTE recursiva que propaga cada raiz_id hacia sus descendientes
        $rows = DB::select("
            WITH RECURSIVE arbol AS (
                SELECT id AS raiz_id, id AS nodo_id
                FROM territorios
                WHERE id IN ({$placeholders})
                UNION ALL
                SELECT a.raiz_id, t.id AS nodo_id
                FROM territorios t
                INNER JOIN arbol a ON t.padre_id = a.nodo_id
            )
            SELECT a.raiz_id, COUNT(s.id) AS total
            FROM arbol a
            LEFT JOIN simpatizantes s
                ON s.territorio_id = a.nodo_id
                AND s.campana_id = ?
                AND s.deleted_at IS NULL
                {$extraConditions}
            GROUP BY a.raiz_id
        ", $bindings);

        $resultado = array_fill_keys($territorioIds, 0);
        foreach ($rows as $row) {
            $resultado[(int) $row->raiz_id] = (int) $row->total;
        }

        return $resultado;
    }
}
