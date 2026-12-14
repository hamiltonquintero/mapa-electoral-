<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PuestoVotacion;
use App\Models\ResponsableElectoral;
use App\Models\Territorio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResponsableElectoralController extends Controller
{
    /**
     * Lista todos los responsables electorales (Municipio, Comuna, Puesto, Mesa).
     */
    public function index(Request $request): JsonResponse
    {
        // Si aún no hay responsables iniciales, poblar ejemplos base de Centro Sur
        if (ResponsableElectoral::count() === 0) {
            $this->seedInicial();
        }

        $query = ResponsableElectoral::with([
            'puesto:id,codigo_registraduria,nombre,territorio_id,comuna,direccion,total_mesas,censo_total',
            'territorio:id,nombre,tipo',
        ]);

        if ($request->filled('nivel')) {
            $query->where('nivel', $request->nivel);
        }
        if ($request->filled('municipio')) {
            $query->where('municipio', strtoupper($request->municipio));
        }
        if ($request->filled('comuna')) {
            $query->where('comuna', $request->comuna);
        }
        if ($request->filled('puesto_id')) {
            $query->where('puesto_id', $request->puesto_id);
        }

        $responsables = $query->orderByRaw("CASE nivel WHEN 'municipio' THEN 1 WHEN 'comuna' THEN 2 WHEN 'puesto' THEN 3 WHEN 'mesa' THEN 4 ELSE 5 END")
            ->orderBy('municipio')
            ->orderBy('comuna')
            ->orderBy('puesto_id')
            ->orderBy('mesa')
            ->get();

        return response()->json([
            'data' => $responsables,
        ]);
    }

    /**
     * Crea o actualiza un responsable electoral para un Municipio, Comuna, Puesto o Mesa.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nivel'         => 'required|in:municipio,comuna,puesto,mesa',
            'municipio'     => 'required|string|max:80',
            'territorio_id' => 'nullable|integer|exists:territorios,id',
            'comuna'        => 'nullable|string|max:120',
            'puesto_id'     => 'nullable|integer|exists:puestos_votacion,id',
            'mesa'          => 'nullable|integer|min:1|max:200',
            'nombre'        => 'required|string|max:150',
            'cedula'        => 'nullable|string|max:30',
            'telefono'      => 'required|string|max:40',
            'correo'        => 'nullable|email|max:120',
            'cargo'         => 'nullable|string|max:100',
            'meta_votos'    => 'nullable|integer|min:0',
            'estado'        => 'nullable|in:activo,pendiente,reemplazo',
            'notas'         => 'nullable|string|max:1000',
        ]);

        $validated['municipio']  = strtoupper(trim($validated['municipio']));
        $validated['meta_votos'] = $validated['meta_votos'] ?? 0;
        $validated['estado']     = $validated['estado'] ?? 'activo';

        if (empty($validated['cargo'])) {
            $validated['cargo'] = match ($validated['nivel']) {
                'municipio' => 'Coordinador Municipal',
                'comuna'    => 'Coordinador de Comuna / Zona',
                'puesto'    => 'Jefe de Puesto de Votación',
                'mesa'      => 'Líder / Testigo de Mesa',
            };
        }

        $responsable = ResponsableElectoral::create($validated);
        $this->sincronizarMetaEntidad($responsable);
        $responsable->load(['puesto:id,codigo_registraduria,nombre,territorio_id,comuna,direccion,total_mesas,censo_total', 'territorio:id,nombre,tipo']);

        return response()->json([
            'message' => 'Responsable electoral asignado correctamente.',
            'data'    => $responsable,
        ], 201);
    }

    /**
     * Asignación Masiva: permite asignar a un mismo líder múltiples municipios,
     * múltiples comunas/corregimientos, múltiples puestos de votación o múltiples mesas en un solo paso.
     */
    public function storeMasivo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nivel'            => 'required|in:municipio,comuna,puesto,mesa',
            'municipio'        => 'required|string|max:80',
            'nombre'           => 'required|string|max:150',
            'cedula'           => 'nullable|string|max:30',
            'telefono'         => 'required|string|max:40',
            'correo'           => 'nullable|email|max:120',
            'cargo'            => 'nullable|string|max:100',
            'meta_votos'       => 'nullable|integer|min:0',
            'notas'            => 'nullable|string|max:1000',
            // Listas para asignación múltiple
            'municipios'       => 'nullable|array',
            'municipios.*'     => 'string|max:80',
            'comunas'          => 'nullable|array',
            'comunas.*'        => 'string|max:120',
            'puesto_ids'       => 'nullable|array',
            'puesto_ids.*'     => 'integer|exists:puestos_votacion,id',
            'puesto_id'        => 'nullable|integer|exists:puestos_votacion,id',
            'mesas'            => 'nullable|array',
            'mesas.*'          => 'integer|min:1|max:200',
        ]);

        $nivel     = $validated['nivel'];
        $muniBase  = strtoupper(trim($validated['municipio']));
        $cargoBase = !empty($validated['cargo']) ? $validated['cargo'] : match ($nivel) {
            'municipio' => 'Coordinador Municipal',
            'comuna'    => 'Coordinador de Comuna / Zona',
            'puesto'    => 'Jefe de Puesto de Votación',
            'mesa'      => 'Líder / Testigo de Mesa',
        };

        $datosLider = [
            'nombre'     => trim($validated['nombre']),
            'cedula'     => $validated['cedula'] ?? null,
            'telefono'   => trim($validated['telefono']),
            'correo'     => $validated['correo'] ?? null,
            'cargo'      => $cargoBase,
            'meta_votos' => $validated['meta_votos'] ?? 0,
            'estado'     => 'activo',
            'notas'      => $validated['notas'] ?? null,
        ];

        $creados = [];

        if ($nivel === 'municipio') {
            $listaMunis = !empty($validated['municipios']) ? $validated['municipios'] : [$muniBase];
            foreach ($listaMunis as $m) {
                $mClean = strtoupper(trim($m));
                $reg = ResponsableElectoral::updateOrCreate(
                    ['nivel' => 'municipio', 'municipio' => $mClean],
                    $datosLider
                );
                $this->sincronizarMetaEntidad($reg);
                $creados[] = $reg;
            }
        } elseif ($nivel === 'comuna') {
            $listaComunas = !empty($validated['comunas']) ? $validated['comunas'] : [];
            foreach ($listaComunas as $com) {
                $reg = ResponsableElectoral::updateOrCreate(
                    ['nivel' => 'comuna', 'municipio' => $muniBase, 'comuna' => trim($com)],
                    $datosLider
                );
                $creados[] = $reg;
            }
        } elseif ($nivel === 'puesto') {
            $ids = !empty($validated['puesto_ids']) ? $validated['puesto_ids'] : (!empty($validated['puesto_id']) ? [$validated['puesto_id']] : []);
            $puestos = PuestoVotacion::with('territorio:id,nombre')->whereIn('id', $ids)->get();
            foreach ($puestos as $p) {
                $muniPuesto = strtoupper($p->territorio?->nombre ?: $muniBase);
                $metaCalculada = ($datosLider['meta_votos'] > 0)
                    ? $datosLider['meta_votos']
                    : max(15, ($p->total_mesas ?: 1) * 10);

                $reg = ResponsableElectoral::updateOrCreate(
                    ['nivel' => 'puesto', 'puesto_id' => $p->id],
                    array_merge($datosLider, [
                        'municipio'     => $muniPuesto,
                        'territorio_id' => $p->territorio_id,
                        'comuna'        => $p->comuna,
                        'meta_votos'    => $metaCalculada,
                    ])
                );
                $this->sincronizarMetaEntidad($reg);
                $creados[] = $reg;
            }
        } elseif ($nivel === 'mesa') {
            $puestoId = $validated['puesto_id'] ?? ($validated['puesto_ids'][0] ?? null);
            $puesto = $puestoId ? PuestoVotacion::with('territorio:id,nombre')->find($puestoId) : null;
            $muniPuesto = $puesto ? strtoupper($puesto->territorio?->nombre ?: $muniBase) : $muniBase;
            $listaMesas = !empty($validated['mesas']) ? $validated['mesas'] : [1];

            foreach ($listaMesas as $numMesa) {
                $reg = ResponsableElectoral::updateOrCreate(
                    ['nivel' => 'mesa', 'puesto_id' => $puestoId, 'mesa' => (int) $numMesa],
                    array_merge($datosLider, [
                        'municipio'     => $muniPuesto,
                        'territorio_id' => $puesto?->territorio_id,
                        'comuna'        => $puesto?->comuna,
                    ])
                );
                $creados[] = $reg;
            }
        }

        return response()->json([
            'message' => 'Se asignaron ' . count($creados) . ' sectores al líder correctamente.',
            'total'   => count($creados),
            'data'    => $creados,
        ], 201);
    }

    /**
     * Actualiza los datos de un responsable electoral existente.
     */
    public function update(Request $request, ResponsableElectoral $responsable): JsonResponse
    {
        $validated = $request->validate([
            'nivel'         => 'sometimes|in:municipio,comuna,puesto,mesa',
            'municipio'     => 'sometimes|string|max:80',
            'territorio_id' => 'nullable|integer|exists:territorios,id',
            'comuna'        => 'nullable|string|max:120',
            'puesto_id'     => 'nullable|integer|exists:puestos_votacion,id',
            'mesa'          => 'nullable|integer|min:1|max:200',
            'nombre'        => 'sometimes|string|max:150',
            'cedula'        => 'nullable|string|max:30',
            'telefono'      => 'sometimes|string|max:40',
            'correo'        => 'nullable|email|max:120',
            'cargo'         => 'nullable|string|max:100',
            'meta_votos'    => 'nullable|integer|min:0',
            'estado'        => 'nullable|in:activo,pendiente,reemplazo',
            'notas'         => 'nullable|string|max:1000',
        ]);

        if (isset($validated['municipio'])) {
            $validated['municipio'] = strtoupper(trim($validated['municipio']));
        }

        $responsable->update($validated);
        $this->sincronizarMetaEntidad($responsable);
        $responsable->load(['puesto:id,codigo_registraduria,nombre,territorio_id,comuna,direccion,total_mesas,censo_total', 'territorio:id,nombre,tipo']);

        return response()->json([
            'message' => 'Responsable electoral actualizado.',
            'data'    => $responsable,
        ]);
    }

    /**
     * Elimina una asignación de responsable electoral.
     */
    public function destroy(ResponsableElectoral $responsable): JsonResponse
    {
        $responsable->delete();

        return response()->json([
            'message' => 'Asignación eliminada correctamente.',
        ]);
    }

    /**
     * Poblar estructura base inicial de coordinadores para que el directorio sea funcional de inmediato.
     */
    private function seedInicial(): void
    {
        $municipios = [
            ['municipio' => 'MANIZALES',  'nombre' => 'Carlos Alberto Gómez Restrepo', 'cedula' => '1053812345', 'telefono' => '3104528910', 'correo' => 'cgomez.manizales@campana.co',  'cargo' => 'Coordinador General Manizales',  'meta_votos' => 1500, 'notas' => 'Coordina las 12 comunas urbanas y 7 corregimientos de Manizales.'],
            ['municipio' => 'VILLAMARIA', 'nombre' => 'Luz Adriana Cardona Ospina',   'cedula' => '1053789412', 'telefono' => '3116489201', 'correo' => 'lcardona.villamaria@campana.co', 'cargo' => 'Coordinadora Municipal Villamaría', 'meta_votos' => 450,  'notas' => 'Encargada de los 20 puestos de Villamaría (cabecera y veredas).'],
            ['municipio' => 'CHINCHINA',  'nombre' => 'Jorge Eliécer Giraldo López',   'cedula' => '75084321',   'telefono' => '3127814509', 'correo' => 'jgiraldo.chinchina@campana.co',  'cargo' => 'Coordinador Municipal Chinchiná',  'meta_votos' => 420,  'notas' => 'Coordina Zona 1, Zona 2 y los 3 puestos rurales de Chinchiná.'],
            ['municipio' => 'NEIRA',      'nombre' => 'Martha Lucía Zuluaga Salazar',  'cedula' => '24319874',   'telefono' => '3148902314', 'correo' => 'mzuluaga.neira@campana.co',      'cargo' => 'Coordinadora Municipal Neira',      'meta_votos' => 220,  'notas' => 'Responsable de cabecera municipal y veredas Pueblo Rico, Aguacatal y Juntas.'],
            ['municipio' => 'PALESTINA',  'nombre' => 'Andrés Felipe Valencia Ríos',   'cedula' => '1054918273', 'telefono' => '3153298741', 'correo' => 'avalencia.palestina@campana.co', 'cargo' => 'Coordinador Municipal Palestina',  'meta_votos' => 180,  'notas' => 'Coordina Cabecera Palestina, Corregimiento Arauca, Santágueda y La Plata.'],
        ];

        foreach ($municipios as $m) {
            $terr = Territorio::where('tipo', 'municipio')
                ->whereRaw('UPPER(nombre) LIKE ?', ['%' . substr($m['municipio'], 0, 6) . '%'])
                ->first();

            ResponsableElectoral::create(array_merge($m, [
                'nivel'         => 'municipio',
                'territorio_id' => $terr?->id,
                'estado'        => 'activo',
            ]));
        }

        // Algunos coordinadores de comunas clave
        $comunas = [
            ['municipio' => 'MANIZALES',  'comuna' => '01COMUNA 1 ATARDECERES',      'nombre' => 'Diana Marcela Loaiza',     'cedula' => '1053841920', 'telefono' => '3164198230', 'cargo' => 'Líder Comuna 1 Atardeceres', 'meta_votos' => 180, 'notas' => 'Sector Chipre, La Linda y Villa Pilar'],
            ['municipio' => 'MANIZALES',  'comuna' => '03COMUNA 3 CUMANDAY',         'nombre' => 'Héctor Fabio Echeverri',   'cedula' => '75091234',   'telefono' => '3175209182', 'cargo' => 'Líder Comuna 3 Cumanday',    'meta_votos' => 250, 'notas' => 'Sector Centro, Fundadores y Las Palmas'],
            ['municipio' => 'MANIZALES',  'comuna' => '05COMUNA 5 CIUDADELA DEL NORTE', 'nombre' => 'Gloria Inés Montoya',  'cedula' => '30291847',   'telefono' => '3186310945', 'cargo' => 'Líder Comuna 5 Ciudadela del Norte', 'meta_votos' => 240, 'notas' => 'Sector Bosques del Norte, San Sebastián y Solferino'],
            ['municipio' => 'MANIZALES',  'comuna' => '08COMUNA 8 PALOGRANDE',       'nombre' => 'Santiago Arango Vélez',    'cedula' => '1053901283', 'telefono' => '3207418293', 'cargo' => 'Líder Comuna 8 Palogrande',  'meta_votos' => 210, 'notas' => 'Sector Palogrande, Estrella y San Jorge'],
            ['municipio' => 'VILLAMARIA', 'comuna' => '01 - ZONA 1 NORTE / CENTRO',  'nombre' => 'Juan Pablo Aristizábal',   'cedula' => '1053712398', 'telefono' => '3135192837', 'cargo' => 'Líder Zona 1 Villamaría',   'meta_votos' => 200, 'notas' => 'Cubre Jaime Duque, Santa Luisa y Villa del Rosario'],
            ['municipio' => 'CHINCHINA',  'comuna' => '01 - ZONA 1 NORTE / CENTRO',  'nombre' => 'Paola Andrea Patiño',      'cedula' => '1054512390', 'telefono' => '3108291034', 'cargo' => 'Líder Zona 1 Chinchiná',    'meta_votos' => 220, 'notas' => 'Cubre San Francisco de Paula y Bartolomé Mitre'],
        ];

        foreach ($comunas as $c) {
            ResponsableElectoral::create(array_merge($c, [
                'nivel'  => 'comuna',
                'estado' => 'activo',
            ]));
        }

        // Algunos jefes de puesto clave y testigos de mesa
        $puestosPrincipales = PuestoVotacion::with('territorio:id,nombre')->orderByDesc('censo_total')->take(6)->get();
        $nombresJefes = [
            ['nombre' => 'Mauricio Henao Castaño',   'telefono' => '3114901283', 'cedula' => '75102938'],
            ['nombre' => 'Claudia Patricia Salazar', 'telefono' => '3125918273', 'cedula' => '30319283'],
            ['nombre' => 'Óscar Iván Orozco',        'telefono' => '3146819203', 'cedula' => '1053819201'],
            ['nombre' => 'Natalia Mejía Betancur',   'telefono' => '3157920192', 'cedula' => '1053920192'],
            ['nombre' => 'Fabián Andrés Quintero',   'telefono' => '3168019283', 'cedula' => '1053728192'],
            ['nombre' => 'Verónica Giraldo Duque',   'telefono' => '3189102938', 'cedula' => '1053619283'],
        ];

        foreach ($puestosPrincipales as $idx => $puesto) {
            $info = $nombresJefes[$idx] ?? $nombresJefes[0];
            $muniNombre = mb_strtoupper($puesto->territorio?->nombre ?: 'MANIZALES', 'UTF-8');
            ResponsableElectoral::create([
                'nivel'         => 'puesto',
                'municipio'     => $muniNombre,
                'territorio_id' => $puesto->territorio_id,
                'comuna'        => $puesto->comuna,
                'puesto_id'     => $puesto->id,
                'nombre'        => $info['nombre'],
                'cedula'        => $info['cedula'],
                'telefono'      => $info['telefono'],
                'cargo'         => 'Jefe de Puesto de Votación',
                'meta_votos'    => max(30, ($puesto->total_mesas ?: 5) * 10),
                'estado'        => 'activo',
                'notas'         => 'Responsable general del puesto ' . $puesto->nombre . ' (' . ($puesto->total_mesas ?: 1) . ' mesas).',
            ]);

            // Crear también un testigo para la Mesa 1 del primer puesto
            if ($idx < 2) {
                ResponsableElectoral::create([
                    'nivel'         => 'mesa',
                    'municipio'     => $muniNombre,
                    'territorio_id' => $puesto->territorio_id,
                    'comuna'        => $puesto->comuna,
                    'puesto_id'     => $puesto->id,
                    'mesa'          => 1,
                    'nombre'        => $idx === 0 ? 'Sebastián Camilo Ríos' : 'Laura Valentina Toro',
                    'cedula'        => $idx === 0 ? '1053991827' : '1053882716',
                    'telefono'      => $idx === 0 ? '3192837465' : '3213948576',
                    'cargo'         => 'Testigo Electoral Mesa 1',
                    'meta_votos'    => 20,
                    'estado'        => 'activo',
                    'notas'         => 'Encargado de reporte E-14 y control de votantes en Mesa 1.',
                ]);
            }
        }
    }

    /**
     * Sincroniza meta_votos del líder con la tabla territorios o puestos_votacion
     * para que el Mapa, Power BI y Estructura de Mando muestren siempre la misma meta.
     */
    private function sincronizarMetaEntidad(ResponsableElectoral $responsable): void
    {
        $meta = (int) ($responsable->meta_votos ?? 0);
        if ($meta <= 0) {
            return;
        }

        if ($responsable->nivel === 'puesto' && $responsable->puesto_id) {
            PuestoVotacion::where('id', $responsable->puesto_id)->update(['meta_votos' => $meta]);
        } elseif ($responsable->nivel === 'municipio') {
            $key = strtr(mb_strtoupper(trim((string) $responsable->municipio), 'UTF-8'), [
                'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U',
            ]);
            $territorio = Territorio::where('tipo', 'municipio')->get()
                ->first(fn($t) => strtr(mb_strtoupper(trim((string) $t->nombre), 'UTF-8'), [
                    'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U',
                ]) === $key);
            if ($territorio) {
                $territorio->meta_votos = $meta;
                $territorio->save();
            }
        }
    }
}

