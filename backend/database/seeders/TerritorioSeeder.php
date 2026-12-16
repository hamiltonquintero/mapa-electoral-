<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TerritorioSeeder extends Seeder
{
    /**
     * Los 27 municipios oficiales del Departamento de Caldas (6 Subregiones)
     * con códigos DIVIPOLA DANE y centroides reales.
     */
    public const MUNICIPIOS_CALDAS = [
        // 1. Centro Sur (5)
        ['nombre' => 'Manizales',   'codigo' => '17001', 'subregion' => 'Centro Sur',         'lat' => 5.0689, 'lng' => -75.5174],
        ['nombre' => 'Villamaría',  'codigo' => '17873', 'subregion' => 'Centro Sur',         'lat' => 5.0445, 'lng' => -75.5145],
        ['nombre' => 'Chinchiná',   'codigo' => '17174', 'subregion' => 'Centro Sur',         'lat' => 4.9835, 'lng' => -75.6067],
        ['nombre' => 'Neira',       'codigo' => '17486', 'subregion' => 'Centro Sur',         'lat' => 5.1650, 'lng' => -75.5193],
        ['nombre' => 'Palestina',   'codigo' => '17524', 'subregion' => 'Centro Sur',         'lat' => 5.0196, 'lng' => -75.6244],
        // 2. Alto Occidente (5)
        ['nombre' => 'Filadelfia',  'codigo' => '17272', 'subregion' => 'Alto Occidente',     'lat' => 5.2962, 'lng' => -75.5608],
        ['nombre' => 'La Merced',   'codigo' => '17388', 'subregion' => 'Alto Occidente',     'lat' => 5.3991, 'lng' => -75.5458],
        ['nombre' => 'Marmato',     'codigo' => '17442', 'subregion' => 'Alto Occidente',     'lat' => 5.4756, 'lng' => -75.5978],
        ['nombre' => 'Riosucio',    'codigo' => '17614', 'subregion' => 'Alto Occidente',     'lat' => 5.4209, 'lng' => -75.7031],
        ['nombre' => 'Supía',       'codigo' => '17777', 'subregion' => 'Alto Occidente',     'lat' => 5.4480, 'lng' => -75.6494],
        // 3. Bajo Occidente (5)
        ['nombre' => 'Anserma',     'codigo' => '17042', 'subregion' => 'Bajo Occidente',     'lat' => 5.2378, 'lng' => -75.7844],
        ['nombre' => 'Belalcázar',  'codigo' => '17088', 'subregion' => 'Bajo Occidente',     'lat' => 4.9969, 'lng' => -75.8128],
        ['nombre' => 'Risaralda',   'codigo' => '17616', 'subregion' => 'Bajo Occidente',     'lat' => 5.1642, 'lng' => -75.7647],
        ['nombre' => 'San José',    'codigo' => '17665', 'subregion' => 'Bajo Occidente',     'lat' => 5.0803, 'lng' => -75.7928],
        ['nombre' => 'Viterbo',     'codigo' => '17877', 'subregion' => 'Bajo Occidente',     'lat' => 5.0631, 'lng' => -75.8719],
        // 4. Norte (4)
        ['nombre' => 'Aguadas',     'codigo' => '17013', 'subregion' => 'Norte',              'lat' => 5.6114, 'lng' => -75.4561],
        ['nombre' => 'Aranzazu',    'codigo' => '17050', 'subregion' => 'Norte',              'lat' => 5.2719, 'lng' => -75.4894],
        ['nombre' => 'Pácora',      'codigo' => '17513', 'subregion' => 'Norte',              'lat' => 5.5275, 'lng' => -75.4586],
        ['nombre' => 'Salamina',    'codigo' => '17653', 'subregion' => 'Norte',              'lat' => 5.4072, 'lng' => -75.4872],
        // 5. Alto Oriente (4)
        ['nombre' => 'Manzanares',  'codigo' => '17433', 'subregion' => 'Alto Oriente',       'lat' => 5.2528, 'lng' => -75.1547],
        ['nombre' => 'Marquetalia', 'codigo' => '17444', 'subregion' => 'Alto Oriente',       'lat' => 5.2969, 'lng' => -75.0531],
        ['nombre' => 'Marulanda',   'codigo' => '17446', 'subregion' => 'Alto Oriente',       'lat' => 5.2844, 'lng' => -75.2608],
        ['nombre' => 'Pensilvania', 'codigo' => '17541', 'subregion' => 'Alto Oriente',       'lat' => 5.3839, 'lng' => -75.1614],
        // 6. Magdalena Caldense (4)
        ['nombre' => 'La Dorada',   'codigo' => '17380', 'subregion' => 'Magdalena Caldense', 'lat' => 5.4539, 'lng' => -74.6644],
        ['nombre' => 'Norcasia',    'codigo' => '17495', 'subregion' => 'Magdalena Caldense', 'lat' => 5.5747, 'lng' => -74.8894],
        ['nombre' => 'Samaná',      'codigo' => '17662', 'subregion' => 'Magdalena Caldense', 'lat' => 5.4125, 'lng' => -74.9922],
        ['nombre' => 'Victoria',    'codigo' => '17867', 'subregion' => 'Magdalena Caldense', 'lat' => 5.3164, 'lng' => -74.9125],
    ];

    /**
     * Seeder 100% idempotente y NO destructivo: conserva todos los IDs, metas y simpatizantes existentes.
     */
    public function run(): void
    {
        // 1. Departamento Raíz (Caldas — 27 Municipios / 6 Subregiones)
        $existente = DB::table('territorios')->where('tipo', 'departamento')->first();

        if ($existente) {
            $caldas = $existente->id;
            DB::table('territorios')->where('id', $caldas)->update([
                'nombre' => 'Caldas',
                'codigo_divipola' => '17',
                'centroide_lat' => 5.2983,
                'centroide_lng' => -75.2479,
                'updated_at' => now(),
            ]);
        } else {
            $caldas = DB::table('territorios')->insertGetId([
                'padre_id' => null,
                'tipo' => 'departamento',
                'nombre' => 'Caldas',
                'codigo_divipola' => '17',
                'centroide_lat' => 5.2983,
                'centroide_lng' => -75.2479,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Sincronizar los 27 municipios de Caldas sin borrar registros existentes
        $municipiosIds = [];
        foreach (self::MUNICIPIOS_CALDAS as $mun) {
            $muniExistente = DB::table('territorios')
                ->where('padre_id', $caldas)
                ->where('tipo', 'municipio')
                ->where(function ($q) use ($mun) {
                    $q->where('codigo_divipola', $mun['codigo'])
                      ->orWhere('nombre', $mun['nombre']);
                })
                ->first();

            if ($muniExistente) {
                DB::table('territorios')->where('id', $muniExistente->id)->update([
                    'nombre' => $mun['nombre'],
                    'codigo_divipola' => $mun['codigo'],
                    'centroide_lat' => $mun['lat'],
                    'centroide_lng' => $mun['lng'],
                    'updated_at' => now(),
                ]);
                $municipiosIds[$mun['nombre']] = $muniExistente->id;
            } else {
                $municipiosIds[$mun['nombre']] = DB::table('territorios')->insertGetId([
                    'padre_id' => $caldas,
                    'tipo' => 'municipio',
                    'nombre' => $mun['nombre'],
                    'codigo_divipola' => $mun['codigo'],
                    'centroide_lat' => $mun['lat'],
                    'centroide_lng' => $mun['lng'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 3. Asegurar Comunas y Corregimientos de Manizales sin duplicar
        $zonasManizales = [
            ['nombre' => 'Comuna 1 Atardeceres',           'tipo' => 'barrio',        'lat' => 5.0772, 'lng' => -75.5316],
            ['nombre' => 'Comuna 2 San José',              'tipo' => 'barrio',        'lat' => 5.0727, 'lng' => -75.5143],
            ['nombre' => 'Comuna 3 Cumanday',              'tipo' => 'barrio',        'lat' => 5.0679, 'lng' => -75.5139],
            ['nombre' => 'Comuna 4 La Estación',           'tipo' => 'barrio',        'lat' => 5.0658, 'lng' => -75.4986],
            ['nombre' => 'Comuna 5 Ciudadela del Norte',   'tipo' => 'barrio',        'lat' => 5.0805, 'lng' => -75.4930],
            ['nombre' => 'Comuna 6 Ecotur Cerro de Oro',   'tipo' => 'barrio',        'lat' => 5.0583, 'lng' => -75.4770],
            ['nombre' => 'Comuna 7 Tesorito',              'tipo' => 'barrio',        'lat' => 5.0323, 'lng' => -75.4565],
            ['nombre' => 'Comuna 8 Palogrande',            'tipo' => 'barrio',        'lat' => 5.0570, 'lng' => -75.4892],
            ['nombre' => 'Comuna 9 Universitaria',         'tipo' => 'barrio',        'lat' => 5.0493, 'lng' => -75.4996],
            ['nombre' => 'Comuna 10 La Fuente',            'tipo' => 'barrio',        'lat' => 5.0611, 'lng' => -75.5099],
            ['nombre' => 'Comuna 11 La Macarena',          'tipo' => 'barrio',        'lat' => 5.0625, 'lng' => -75.5216],
            ['nombre' => 'Comuna 12 Nuevo Horizonte',      'tipo' => 'barrio',        'lat' => 5.0698, 'lng' => -75.4899],
            ['nombre' => 'Corregimiento 1 Colombia',       'tipo' => 'corregimiento', 'lat' => 5.1606, 'lng' => -75.6625],
            ['nombre' => 'Corregimiento 2 La Cristalina',  'tipo' => 'corregimiento', 'lat' => 5.1246, 'lng' => -75.5900],
            ['nombre' => 'Corregimiento 3 El Remanso',     'tipo' => 'corregimiento', 'lat' => 5.1013, 'lng' => -75.5695],
            ['nombre' => 'Corregimiento 4 Panorama',       'tipo' => 'corregimiento', 'lat' => 5.0565, 'lng' => -75.5622],
            ['nombre' => 'Corregimiento 5 Corredor Agro',  'tipo' => 'corregimiento', 'lat' => 5.0129, 'lng' => -75.5555],
            ['nombre' => 'Corregimiento 6 El Manantial',   'tipo' => 'corregimiento', 'lat' => 5.1009, 'lng' => -75.5124],
            ['nombre' => 'Corregimiento 7 Rioblanco',      'tipo' => 'corregimiento', 'lat' => 5.0762, 'lng' => -75.3444],
        ];

        $manizalesId = $municipiosIds['Manizales'] ?? null;
        if ($manizalesId) {
            foreach ($zonasManizales as $zona) {
                $exists = DB::table('territorios')
                    ->where('padre_id', $manizalesId)
                    ->where('nombre', $zona['nombre'])
                    ->exists();
                if (!$exists) {
                    DB::table('territorios')->insert([
                        'padre_id' => $manizalesId,
                        'tipo' => $zona['tipo'],
                        'nombre' => $zona['nombre'],
                        'codigo_divipola' => null,
                        'centroide_lat' => $zona['lat'],
                        'centroide_lng' => $zona['lng'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if ($this->command) {
            $this->command->info('✓ Departamento de Caldas sincronizado: 27 municipios (6 subregiones) sin pérdida de datos.');
        }
    }
}
