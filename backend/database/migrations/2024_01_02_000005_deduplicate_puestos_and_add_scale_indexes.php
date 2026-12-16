<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Deduplicar cualquier puesto antiguo fuera del catálogo oficial DIVIPOLE 2026 (339 puestos exactos)
        $jsonPath = database_path('data/caldas_divipole_2026.json');
        if (file_exists($jsonPath) && Schema::hasTable('puestos_votacion')) {
            $oficiales = json_decode(file_get_contents($jsonPath), true) ?: [];
            $codigosOficiales = array_values(array_filter(array_column($oficiales, 'codigo_registraduria')));

            if (count($codigosOficiales) === 339) {
                $duplicados = DB::table('puestos_votacion')
                    ->where(function ($q) use ($codigosOficiales) {
                        $q->whereNull('codigo_registraduria')
                          ->orWhereNotIn('codigo_registraduria', $codigosOficiales);
                    })
                    ->get();

                foreach ($duplicados as $dup) {
                    // Buscar puesto oficial equivalente en el mismo municipio
                    $oficial = DB::table('puestos_votacion')
                        ->where('territorio_id', $dup->territorio_id)
                        ->whereIn('codigo_registraduria', $codigosOficiales)
                        ->where('id', '!=', $dup->id)
                        ->orderByRaw('CASE WHEN LOWER(nombre) = LOWER(?) THEN 0 ELSE 1 END', [$dup->nombre])
                        ->first();

                    if ($oficial) {
                        if (Schema::hasTable('simpatizantes')) {
                            DB::table('simpatizantes')
                                ->where('puesto_id', $dup->id)
                                ->update(['puesto_id' => $oficial->id]);
                        }
                        if (Schema::hasTable('responsables_electorales')) {
                            DB::table('responsables_electorales')
                                ->where('puesto_id', $dup->id)
                                ->update(['puesto_id' => $oficial->id]);
                        }
                        DB::table('puestos_votacion')->where('id', $dup->id)->delete();
                    }
                }
            }
        }

        // 2. Índices compuestos de alto rendimiento para escala departamental (100.000+ simpatizantes)
        $driver = DB::connection()->getDriverName();
        $indexes = [
            ['table' => 'simpatizantes',            'name' => 'idx_simp_campana_terr_estado', 'cols' => 'campana_id, territorio_id, estado'],
            ['table' => 'simpatizantes',            'name' => 'idx_simp_campana_puesto_voto', 'cols' => 'campana_id, puesto_id, ha_votado'],
            ['table' => 'simpatizantes',            'name' => 'idx_simp_campana_creador',     'cols' => 'campana_id, creado_por'],
            ['table' => 'puestos_votacion',         'name' => 'idx_puestos_terr_comuna',      'cols' => 'territorio_id, comuna'],
            ['table' => 'responsables_electorales', 'name' => 'idx_resp_nivel_muni',          'cols' => 'nivel, municipio'],
            ['table' => 'responsables_electorales', 'name' => 'idx_resp_nivel_puesto',        'cols' => 'nivel, puesto_id'],
        ];

        foreach ($indexes as $idx) {
            if (!Schema::hasTable($idx['table'])) {
                continue;
            }
            try {
                if ($driver === 'pgsql' || $driver === 'sqlite') {
                    DB::statement("CREATE INDEX IF NOT EXISTS {$idx['name']} ON {$idx['table']} ({$idx['cols']})");
                } else {
                    DB::statement("CREATE INDEX {$idx['name']} ON {$idx['table']} ({$idx['cols']})");
                }
            } catch (\Throwable $e) {
                // Índice ya existente
            }
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        $names = [
            'idx_simp_campana_terr_estado',
            'idx_simp_campana_puesto_voto',
            'idx_simp_campana_creador',
            'idx_puestos_terr_comuna',
            'idx_resp_nivel_muni',
            'idx_resp_nivel_puesto',
        ];

        foreach ($names as $name) {
            try {
                if ($driver === 'pgsql' || $driver === 'sqlite') {
                    DB::statement("DROP INDEX IF EXISTS {$name}");
                }
            } catch (\Throwable $e) {
            }
        }
    }
};
