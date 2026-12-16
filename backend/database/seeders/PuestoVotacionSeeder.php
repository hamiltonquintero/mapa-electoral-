<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PuestoVotacionSeeder extends Seeder
{
    /**
     * Sincroniza los 339 puestos de votación oficiales DIVIPOLE 2026 de los 27 municipios de Caldas.
     * 100% idempotente y NO destructivo: conserva IDs, metas personalizadas, simpatizantes y responsables existentes.
     */
    public function run(): void
    {
        $jsonPath = database_path('data/caldas_divipole_2026.json');
        if (!file_exists($jsonPath)) {
            if ($this->command) {
                $this->command->error("No se encontró {$jsonPath}");
            }
            return;
        }

        $puestosJson = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($puestosJson) || empty($puestosJson)) {
            return;
        }

        $normalizar = function (string $str): string {
            $unwanted = [
                'á'=>'a', 'é'=>'e', 'í'=>'i', 'ó'=>'o', 'ú'=>'u', 'ü'=>'u',
                'Á'=>'A', 'É'=>'E', 'Í'=>'I', 'Ó'=>'O', 'Ú'=>'U', 'Ü'=>'U',
                'ñ'=>'n', 'Ñ'=>'N',
            ];
            return strtoupper(trim(preg_replace('/\s+/', ' ', strtr($str, $unwanted))));
        };

        // Mapear los 27 municipios por código DIVIPOLA y por nombre normalizado
        $territorios = DB::table('territorios')->where('tipo', 'municipio')->get();
        $muniPorCodigo = [];
        $muniPorNombre = [];
        foreach ($territorios as $t) {
            if ($t->codigo_divipola) {
                $muniPorCodigo[trim($t->codigo_divipola)] = $t->id;
            }
            $muniPorNombre[$normalizar($t->nombre)] = $t->id;
        }

        // Indexar puestos existentes para actualizar in-place sin perder IDs ni meta_votos
        $existentes = DB::table('puestos_votacion')->get();
        $porCodigo = [];
        $porTerritorioNombre = [];
        foreach ($existentes as $e) {
            if (!empty($e->codigo_registraduria)) {
                $porCodigo[trim($e->codigo_registraduria)] = $e->id;
            }
            $porTerritorioNombre[$e->territorio_id . '__' . $normalizar($e->nombre)] = $e->id;
        }

        $actualizados = 0;
        $insertados = 0;

        foreach ($puestosJson as $item) {
            $divipola = trim((string) ($item['codigo_divipola'] ?? ''));
            $muniKey  = $normalizar((string) ($item['municipio'] ?? ''));
            $territorioId = $muniPorCodigo[$divipola] ?? $muniPorNombre[$muniKey] ?? null;

            if (!$territorioId) {
                continue;
            }

            $codigo = trim((string) ($item['codigo_registraduria'] ?? ''));
            $nombre = trim((string) ($item['nombre'] ?? ''));
            $claveNombre = $territorioId . '__' . $normalizar($nombre);

            $existingId = ($codigo && isset($porCodigo[$codigo]))
                ? $porCodigo[$codigo]
                : ($porTerritorioNombre[$claveNombre] ?? null);

            $payload = [
                'territorio_id'        => $territorioId,
                'nombre'               => $nombre,
                'codigo_registraduria' => $codigo ?: null,
                'direccion'            => !empty($item['direccion']) ? trim((string) $item['direccion']) : null,
                'comuna'               => !empty($item['comuna']) ? trim((string) $item['comuna']) : null,
                'total_mesas'          => (int) ($item['total_mesas'] ?? 1),
                'mujeres'              => (int) ($item['mujeres'] ?? 0),
                'hombres'              => (int) ($item['hombres'] ?? 0),
                'censo_total'          => (int) ($item['censo_total'] ?? 0),
                'latitud'              => isset($item['latitud']) ? (float) $item['latitud'] : null,
                'longitud'             => isset($item['longitud']) ? (float) $item['longitud'] : null,
                'updated_at'           => now(),
            ];

            if ($existingId) {
                DB::table('puestos_votacion')->where('id', $existingId)->update($payload);
                $actualizados++;
            } else {
                $payload['created_at'] = now();
                $newId = DB::table('puestos_votacion')->insertGetId($payload);
                if ($codigo) {
                    $porCodigo[$codigo] = $newId;
                }
                $porTerritorioNombre[$claveNombre] = $newId;
                $insertados++;
            }
        }

        $total = DB::table('puestos_votacion')->count();
        if ($this->command) {
            $this->command->info("✓ DIVIPOLE 2026 Caldas sincronizada: {$total} puestos totales ({$actualizados} actualizados, {$insertados} nuevos).");
        }
    }
}
