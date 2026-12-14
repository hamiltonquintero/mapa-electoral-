<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TerritorioSeeder extends Seeder
{
    /**
     * Códigos DIVIPOLA de la Subregión Centro Sur de Caldas.
     */
    public const CODIGOS_CENTRO_SUR = ['17001', '17873', '17174', '17524', '17486'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Departamento / Subregión Raíz (Caldas - Centro Sur)
        $existente = DB::table('territorios')->where('tipo', 'departamento')->first();

        if ($existente) {
            $caldas = $existente->id;
            DB::table('territorios')->where('id', $caldas)->update([
                'nombre' => 'Caldas (Centro Sur)',
                'centroide_lat' => 5.0689,
                'centroide_lng' => -75.5174,
                'updated_at' => now(),
            ]);

            // Eliminar municipios fuera de Centro Sur y sus dependencias
            $municipiosFueraIds = DB::table('territorios')
                ->where('padre_id', $caldas)
                ->where('tipo', 'municipio')
                ->whereNotIn('codigo_divipola', self::CODIGOS_CENTRO_SUR)
                ->pluck('id')
                ->toArray();

            if (!empty($municipiosFueraIds)) {
                $hijosFueraIds = DB::table('territorios')
                    ->whereIn('padre_id', $municipiosFueraIds)
                    ->pluck('id')
                    ->toArray();

                $todosFueraIds = array_merge($municipiosFueraIds, $hijosFueraIds);

                DB::table('simpatizantes')->whereIn('territorio_id', $todosFueraIds)->delete();
                DB::table('puestos_votacion')->whereIn('territorio_id', $todosFueraIds)->delete();
                DB::table('usuario_territorio')->whereIn('territorio_id', $todosFueraIds)->delete();
                if (!empty($hijosFueraIds)) {
                    DB::table('territorios')->whereIn('id', $hijosFueraIds)->delete();
                }
                DB::table('territorios')->whereIn('id', $municipiosFueraIds)->delete();
            }

            // Limpiar sub-zonas antiguas de los 5 municipios para recrearlas con la estructura oficial DIVIPOLE
            $muniCentroSurIds = DB::table('territorios')
                ->where('padre_id', $caldas)
                ->where('tipo', 'municipio')
                ->pluck('id')
                ->toArray();

            if (!empty($muniCentroSurIds)) {
                $zonasAntiguasIds = DB::table('territorios')
                    ->whereIn('padre_id', $muniCentroSurIds)
                    ->pluck('id')
                    ->toArray();
                if (!empty($zonasAntiguasIds)) {
                    DB::table('territorios')->whereIn('padre_id', $zonasAntiguasIds)->delete();
                    DB::table('territorios')->whereIn('id', $zonasAntiguasIds)->delete();
                }
            }
        } else {
            $caldas = DB::table('territorios')->insertGetId([
                'padre_id' => null,
                'tipo' => 'departamento',
                'nombre' => 'Caldas (Centro Sur)',
                'codigo_divipola' => '17',
                'centroide_lat' => 5.0689,
                'centroide_lng' => -75.5174,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Municipios de la Subregión Centro Sur de Caldas (5 municipios con centroides exactos DIVIPOLE)
        $municipios = [
            ['nombre' => 'Manizales',  'codigo' => '17001', 'lat' => 5.0689, 'lng' => -75.5174],
            ['nombre' => 'Villamaría', 'codigo' => '17873', 'lat' => 5.0445, 'lng' => -75.5145],
            ['nombre' => 'Chinchiná',  'codigo' => '17174', 'lat' => 4.9835, 'lng' => -75.6067],
            ['nombre' => 'Palestina',  'codigo' => '17524', 'lat' => 5.0196, 'lng' => -75.6244],
            ['nombre' => 'Neira',      'codigo' => '17486', 'lat' => 5.1650, 'lng' => -75.5193],
        ];

        $municipiosIds = [];
        foreach ($municipios as $mun) {
            $muniExistente = DB::table('territorios')
                ->where('padre_id', $caldas)
                ->where('codigo_divipola', $mun['codigo'])
                ->first();

            if ($muniExistente) {
                DB::table('territorios')->where('id', $muniExistente->id)->update([
                    'nombre' => $mun['nombre'],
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

        // 3. Comunas y Corregimientos de Manizales (con centroides reales calculados desde los 92 puestos oficiales DIVIPOLE)
        $zonasManizales = [
            // 12 Comunas Urbanas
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
            // 7 Corregimientos Rurales
            ['nombre' => 'Corregimiento 1 Colombia',       'tipo' => 'corregimiento', 'lat' => 5.1606, 'lng' => -75.6625],
            ['nombre' => 'Corregimiento 2 La Cristalina',  'tipo' => 'corregimiento', 'lat' => 5.1246, 'lng' => -75.5900],
            ['nombre' => 'Corregimiento 3 El Remanso',     'tipo' => 'corregimiento', 'lat' => 5.1013, 'lng' => -75.5695],
            ['nombre' => 'Corregimiento 4 Panorama',       'tipo' => 'corregimiento', 'lat' => 5.0565, 'lng' => -75.5622],
            ['nombre' => 'Corregimiento 5 Corredor Agro',  'tipo' => 'corregimiento', 'lat' => 5.0129, 'lng' => -75.5555],
            ['nombre' => 'Corregimiento 6 El Manantial',   'tipo' => 'corregimiento', 'lat' => 5.1009, 'lng' => -75.5124],
            ['nombre' => 'Corregimiento 7 Rioblanco',      'tipo' => 'corregimiento', 'lat' => 5.0762, 'lng' => -75.3444],
        ];

        $comunasManizalesIds = [];
        foreach ($zonasManizales as $zona) {
            $comunasManizalesIds[$zona['nombre']] = DB::table('territorios')->insertGetId([
                'padre_id' => $municipiosIds['Manizales'],
                'tipo' => $zona['tipo'],
                'nombre' => $zona['nombre'],
                'codigo_divipola' => null,
                'centroide_lat' => $zona['lat'],
                'centroide_lng' => $zona['lng'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 4. Barrios de la Comuna 8 Palogrande (ejemplo detallado)
        $barriosPalogrande = [
            ['nombre' => 'Palogrande', 'lat' => 5.0685, 'lng' => -75.4945],
            ['nombre' => 'Palermo', 'lat' => 5.0655, 'lng' => -75.4920],
            ['nombre' => 'Los Cámbulos', 'lat' => 5.0710, 'lng' => -75.4965],
            ['nombre' => 'Versalles', 'lat' => 5.0640, 'lng' => -75.4980],
            ['nombre' => 'Fátima', 'lat' => 5.0700, 'lng' => -75.4990],
        ];

        foreach ($barriosPalogrande as $barrio) {
            DB::table('territorios')->insert([
                'padre_id' => $comunasManizalesIds['Comuna 8 Palogrande'],
                'tipo' => 'barrio',
                'nombre' => $barrio['nombre'],
                'codigo_divipola' => null,
                'centroide_lat' => $barrio['lat'],
                'centroide_lng' => $barrio['lng'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 5. Zonas de Villamaría (coordenadas reales según tabla DIVIPOLE)
        $zonasVillamaria = [
            ['nombre' => 'Zona 1 Urbana',        'tipo' => 'barrio', 'lat' => 5.0443, 'lng' => -75.5121],
            ['nombre' => 'Zona 2 Urbana',        'tipo' => 'barrio', 'lat' => 5.0442, 'lng' => -75.5177],
            ['nombre' => 'Zona 3 La Florida',    'tipo' => 'barrio', 'lat' => 5.0344, 'lng' => -75.4846],
            ['nombre' => 'Zona Rural (Veredas)', 'tipo' => 'vereda', 'lat' => 4.9854, 'lng' => -75.5078],
        ];

        foreach ($zonasVillamaria as $zona) {
            DB::table('territorios')->insert([
                'padre_id' => $municipiosIds['Villamaría'],
                'tipo' => $zona['tipo'],
                'nombre' => $zona['nombre'],
                'codigo_divipola' => null,
                'centroide_lat' => $zona['lat'],
                'centroide_lng' => $zona['lng'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 6. Zonas de Chinchiná (sin Santágueda, que pertenece a Palestina)
        $zonasChinchina = [
            ['nombre' => 'Zona 1 Urbana',        'tipo' => 'barrio', 'lat' => 4.9855, 'lng' => -75.6096],
            ['nombre' => 'Zona 2 Urbana',        'tipo' => 'barrio', 'lat' => 4.9790, 'lng' => -75.6030],
            ['nombre' => 'Zona Rural (Veredas)', 'tipo' => 'vereda', 'lat' => 4.9683, 'lng' => -75.6904],
        ];

        foreach ($zonasChinchina as $zona) {
            DB::table('territorios')->insert([
                'padre_id' => $municipiosIds['Chinchiná'],
                'tipo' => $zona['tipo'],
                'nombre' => $zona['nombre'],
                'codigo_divipola' => null,
                'centroide_lat' => $zona['lat'],
                'centroide_lng' => $zona['lng'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 7. Zonas de Palestina (Cabecera, Corregimiento Arauca, La Plata y Santágueda)
        $zonasPalestina = [
            ['nombre' => 'Cabecera Municipal',   'tipo' => 'barrio',        'lat' => 5.0196, 'lng' => -75.6244],
            ['nombre' => 'Corregimiento Arauca', 'tipo' => 'corregimiento', 'lat' => 5.1113, 'lng' => -75.7018],
            ['nombre' => 'Vereda La Plata',      'tipo' => 'vereda',        'lat' => 5.0381, 'lng' => -75.6790],
            ['nombre' => 'Vereda Santágueda',    'tipo' => 'vereda',        'lat' => 5.0852, 'lng' => -75.6807],
        ];

        foreach ($zonasPalestina as $zona) {
            DB::table('territorios')->insert([
                'padre_id' => $municipiosIds['Palestina'],
                'tipo' => $zona['tipo'],
                'nombre' => $zona['nombre'],
                'codigo_divipola' => null,
                'centroide_lat' => $zona['lat'],
                'centroide_lng' => $zona['lng'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 8. Zonas de Neira (Zona Urbana y Veredas Rurales)
        $zonasNeira = [
            ['nombre' => 'Zona Urbana',          'tipo' => 'barrio', 'lat' => 5.1650, 'lng' => -75.5193],
            ['nombre' => 'Zona Rural (Veredas)', 'tipo' => 'vereda', 'lat' => 5.1886, 'lng' => -75.5550],
        ];

        foreach ($zonasNeira as $zona) {
            DB::table('territorios')->insert([
                'padre_id' => $municipiosIds['Neira'],
                'tipo' => $zona['tipo'],
                'nombre' => $zona['nombre'],
                'codigo_divipola' => null,
                'centroide_lat' => $zona['lat'],
                'centroide_lng' => $zona['lng'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command?->info('✓ Territorios de Caldas creados:');
        $this->command?->info('  → 1 Departamento (Caldas)');
        $this->command?->info('  → ' . count($municipios) . ' Municipios');
        $this->command?->info('  → 11 Comunas en Manizales');
        $this->command?->info('  → 5 Barrios en Comuna Palogrande');
        $this->command?->info('  → 4 Zonas en Villamaría');
        $this->command?->info('  → 4 Zonas en Chinchiná');
    }
}
