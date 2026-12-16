<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Campana;
use App\Models\PuestoVotacion;
use App\Models\Simpatizante;
use App\Models\Territorio;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Portal de Colaboradores / Referidores:
 * - Registro público directo sin aprobación previa (rol aislado 'Referidor').
 * - Verificación estricta de duplicados por número de cédula (HMAC-SHA256).
 * - Carga completa de referidos directamente como 'validado' en la campaña activa.
 */
class ReferidoController extends Controller
{
    /**
     * Limpiar cédula dejando solo dígitos.
     */
    private function limpiarCedula(?string $cc): string
    {
        return preg_replace('/\D+/', '', (string) $cc);
    }

    /**
     * Resolver la campaña activa principal.
     */
    private function obtenerCampanaActiva(): ?Campana
    {
        return Campana::where('activa', true)->first() ?? Campana::orderBy('id')->first();
    }

    /**
     * Catálogo público de municipios de Caldas para el formulario de registro.
     * GET /api/v1/publico/municipios
     */
    public function municipiosPublicos(): JsonResponse
    {
        $municipios = Territorio::where('tipo', 'municipio')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo_divipola']);

        return response()->json(['data' => $municipios]);
    }

    /**
     * Registro público de un colaborador/empleado (acceso inmediato, sin aprobación).
     * POST /api/v1/auth/registro-colaborador
     */
    public function registrarColaborador(Request $request): JsonResponse
    {
        // Normalizar cédula antes de validar unicidad
        $cedulaLimpia = $this->limpiarCedula($request->input('cedula'));
        $request->merge(['cedula' => $cedulaLimpia]);

        $validated = $request->validate([
            'nombres'     => 'required|string|max:100',
            'apellidos'   => 'required|string|max:100',
            'cedula'      => 'required|digits_between:5,15|unique:users,cedula',
            'telefono'    => 'required|string|max:30',
            'municipio'   => 'required|string|max:80',
            'comuna'      => 'required|string|max:120',
            'dependencia' => 'nullable|string|max:120',
            'email'       => 'required|email|max:120|unique:users,email',
            'password'    => 'required|string|min:6|confirmed',
        ], [
            'cedula.unique'          => 'Esta cédula ya tiene una cuenta de colaborador registrada. Inicia sesión con tu correo.',
            'cedula.digits_between'  => 'La cédula debe tener entre 5 y 15 dígitos numéricos.',
            'email.unique'           => 'Este correo ya está registrado. Inicia sesión con tu cuenta.',
            'password.confirmed'     => 'Las contraseñas no coinciden.',
        ]);

        $campana = $this->obtenerCampanaActiva();
        $depto   = Territorio::where('tipo', 'departamento')->first();

        DB::beginTransaction();
        try {
            $user = User::create([
                'nombres'        => trim($validated['nombres']),
                'apellidos'      => trim($validated['apellidos']),
                'cedula'         => $cedulaLimpia,
                'telefono'       => trim($validated['telefono']),
                'municipio'      => trim($validated['municipio']),
                'comuna'         => trim($validated['comuna']),
                'dependencia'    => !empty($validated['dependencia']) ? trim($validated['dependencia']) : null,
                'meta_referidos' => 15,
                'email'          => strtolower(trim($validated['email'])),
                'password'       => Hash::make($validated['password']),
                'activo'         => true,
                'ultimo_acceso'  => now(),
                'ultima_ip'      => $request->ip(),
            ]);

            $rol = Role::firstOrCreate(['name' => 'Referidor', 'guard_name' => 'web']);
            $user->assignRole($rol);

            if ($campana) {
                $user->campanas()->syncWithoutDetaching([$campana->id]);
            }
            if ($depto) {
                $user->territorios()->syncWithoutDetaching([$depto->id]);
            }

            $token = $user->createToken('colaborador-token')->plainTextToken;

            Auditoria::create([
                'user_id'    => $user->id,
                'rol'        => 'Referidor',
                'accion'     => 'colaborador_registrado',
                'entidad'    => 'users',
                'entidad_id' => (string) $user->id,
                'ip'         => $request->ip(),
                'user_agent' => $request->userAgent(),
                'detalle'    => [
                    'municipio'   => $user->municipio,
                    'comuna'      => $user->comuna,
                    'dependencia' => $user->dependencia,
                ],
                'creado_en'  => now(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Cuenta de colaborador creada exitosamente.',
                'token'   => $token,
                'user'    => [
                    'id'              => $user->id,
                    'name'            => $user->nombre_completo,
                    'nombres'         => $user->nombres,
                    'apellidos'       => $user->apellidos,
                    'email'           => $user->email,
                    'cedula'          => $user->cedula,
                    'telefono'        => $user->telefono,
                    'municipio'       => $user->municipio,
                    'comuna'          => $user->comuna,
                    'dependencia'     => $user->dependencia,
                    'meta_referidos'  => $user->meta_referidos,
                    'roles'           => $user->getRoleNames()->values(),
                    'permissions'     => $user->getAllPermissions()->pluck('name')->values(),
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'No se pudo completar el registro. Intenta de nuevo.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Catálogos ligeros (27 municipios + 339 puestos) para el portal Mis Referidos.
     * GET /api/v1/referidos/catalogos
     */
    public function catalogos(): JsonResponse
    {
        $municipios = Territorio::where('tipo', 'municipio')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo_divipola']);

        $puestos = PuestoVotacion::orderBy('territorio_id')
            ->orderBy('nombre')
            ->get(['id', 'territorio_id', 'nombre', 'comuna', 'direccion', 'total_mesas']);

        return response()->json([
            'municipios' => $municipios,
            'puestos'    => $puestos,
        ]);
    }

    /**
     * Listar los referidos propios del colaborador autenticado + su balance vs meta.
     * GET /api/v1/referidos
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $campana = $this->obtenerCampanaActiva();

        $query = Simpatizante::with(['territorio:id,nombre', 'puesto:id,nombre,comuna,total_mesas'])
            ->where('creado_por', $user->id)
            ->when($campana, fn($q) => $q->where('campana_id', $campana->id))
            ->orderByDesc('created_at');

        $items = $query->get()->map(function ($s) {
            return [
                'id'            => $s->id,
                'nombres'       => $s->nombres,
                'apellidos'     => $s->apellidos,
                'cedula'        => $s->cedula,
                'telefono'      => $s->telefono,
                'correo'        => $s->correo,
                'direccion'     => $s->direccion,
                'territorio'    => $s->territorio?->nombre,
                'territorio_id' => $s->territorio_id,
                'puesto'        => $s->puesto?->nombre,
                'comuna'        => $s->puesto?->comuna,
                'mesa'          => $s->mesa,
                'estado'        => $s->estado,
                'created_at'    => $s->created_at?->toISOString(),
            ];
        });

        $totalCargados = $items->count();
        $meta          = max(1, (int) ($user->meta_referidos ?? 15));
        $faltantes     = max(0, $meta - $totalCargados);
        $porcentaje    = min(100, (int) round(($totalCargados / $meta) * 100));

        return response()->json([
            'data'    => $items,
            'resumen' => [
                'total_cargados' => $totalCargados,
                'meta_referidos' => $meta,
                'faltantes'      => $faltantes,
                'porcentaje'     => $porcentaje,
                'colaborador'    => [
                    'nombre'      => $user->nombre_completo,
                    'cedula'      => $user->cedula,
                    'municipio'   => $user->municipio,
                    'comuna'      => $user->comuna,
                    'dependencia' => $user->dependencia,
                ],
            ],
        ]);
    }

    /**
     * Verificación en tiempo real por número de cédula (CC) usando índice HMAC-SHA256.
     * No expone datos personales del registro previo (cumplimiento Ley 1581).
     * POST /api/v1/referidos/verificar-cedula
     */
    public function verificarCedula(Request $request): JsonResponse
    {
        $cedulaLimpia = $this->limpiarCedula($request->input('cedula'));

        if (strlen($cedulaLimpia) < 5 || strlen($cedulaLimpia) > 15) {
            return response()->json([
                'valida'        => false,
                'existe'        => false,
                'cedula_limpia' => $cedulaLimpia,
                'message'       => 'Ingresa una cédula válida de entre 5 y 15 dígitos numéricos.',
            ]);
        }

        $campana = $this->obtenerCampanaActiva();
        $hash    = (new Simpatizante())->generateBlindIndex($cedulaLimpia);

        $existe = Simpatizante::where('cedula_hash', $hash)
            ->when($campana, fn($q) => $q->where('campana_id', $campana->id))
            ->exists();

        return response()->json([
            'valida'        => true,
            'existe'        => $existe,
            'cedula_limpia' => $cedulaLimpia,
            'message'       => $existe
                ? 'Esta cédula ya está registrada en el sistema. No se permiten duplicados.'
                : 'Cédula disponible. Puedes registrar a este referido.',
        ]);
    }

    /**
     * Registrar un referido con todos sus datos completos (entra directo como 'validado').
     * POST /api/v1/referidos
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $cedulaLimpia = $this->limpiarCedula($request->input('cedula'));
        $request->merge(['cedula' => $cedulaLimpia]);

        $validated = $request->validate([
            'cedula'        => 'required|digits_between:5,15',
            'nombres'       => 'required|string|max:100',
            'apellidos'     => 'required|string|max:100',
            'telefono'      => 'required|string|max:30',
            'correo'        => 'nullable|email|max:100',
            'direccion'     => 'required|string|max:255',
            'territorio_id' => 'required|integer|exists:territorios,id',
            'puesto_id'     => 'required|integer|exists:puestos_votacion,id',
            'mesa'          => 'required|integer|min:1|max:200',
            'observaciones' => 'nullable|string|max:500',
        ], [
            'cedula.digits_between' => 'La cédula debe tener entre 5 y 15 dígitos numéricos.',
            'puesto_id.required'    => 'Debes seleccionar el puesto de votación del referido.',
            'mesa.required'         => 'Debes indicar el número de mesa de votación.',
        ]);

        $campana = $this->obtenerCampanaActiva();
        if (!$campana) {
            return response()->json(['message' => 'No hay una campaña electoral activa configurada.'], 422);
        }

        // Verificar que la mesa esté dentro del rango del puesto
        $puesto = PuestoVotacion::findOrFail($validated['puesto_id']);
        if ($validated['mesa'] > max(1, (int) $puesto->total_mesas)) {
            return response()->json([
                'message' => "La mesa {$validated['mesa']} supera las {$puesto->total_mesas} mesas habilitadas en {$puesto->nombre}.",
            ], 422);
        }

        // Candado #1: Verificación por HMAC-SHA256 de la cédula
        $hash = (new Simpatizante())->generateBlindIndex($cedulaLimpia);
        $yaExiste = Simpatizante::where('campana_id', $campana->id)
            ->where('cedula_hash', $hash)
            ->exists();

        if ($yaExiste) {
            Auditoria::registrar('referido_duplicado_bloqueado', 'simpatizantes', null, [
                'colaborador_id' => $user->id,
                'cedula_hash'    => substr($hash, 0, 12),
            ]);

            return response()->json([
                'message'   => 'Esta cédula ya está registrada en el sistema. No se permiten duplicados.',
                'duplicado' => true,
            ], 422);
        }

        try {
            $simpatizante = new Simpatizante([
                'campana_id'    => $campana->id,
                'territorio_id' => $puesto->territorio_id,
                'puesto_id'     => $puesto->id,
                'mesa'          => (int) $validated['mesa'],
                'nombres'       => trim($validated['nombres']),
                'apellidos'     => trim($validated['apellidos']),
                'cedula'        => $cedulaLimpia,
                'telefono'      => trim($validated['telefono']),
                'correo'        => !empty($validated['correo']) ? trim($validated['correo']) : null,
                'direccion'     => trim($validated['direccion']),
                'observaciones' => $validated['observaciones'] ?? null,
                'lider_id'      => $user->id,
            ]);
            $simpatizante->creado_por = $user->id;
            // Carga directa completa sin necesidad de validación adicional en sede
            $simpatizante->estado = 'validado';
            $simpatizante->save();

            Auditoria::registrar('referido_registrado', 'simpatizantes', (string) $simpatizante->id, [
                'colaborador_id' => $user->id,
                'puesto_id'      => $puesto->id,
                'mesa'           => $simpatizante->mesa,
            ]);

            return response()->json([
                'message' => 'Referido registrado y cargado directamente al sistema.',
                'data'    => [
                    'id'         => $simpatizante->id,
                    'nombres'    => $simpatizante->nombres,
                    'apellidos'  => $simpatizante->apellidos,
                    'cedula'     => $simpatizante->cedula,
                    'telefono'   => $simpatizante->telefono,
                    'direccion'  => $simpatizante->direccion,
                    'territorio' => $puesto->territorio?->nombre,
                    'puesto'     => $puesto->nombre,
                    'mesa'       => $simpatizante->mesa,
                    'estado'     => $simpatizante->estado,
                    'created_at' => $simpatizante->created_at?->toISOString(),
                ],
            ], 201);
        } catch (QueryException $e) {
            // Candado #2: Índice UNIQUE(campana_id, cedula_hash) en PostgreSQL ante concurrencia exacta
            if (in_array((string) $e->getCode(), ['23505', '23000'], true)) {
                return response()->json([
                    'message'   => 'Esta cédula ya fue registrada hace un momento. No se permiten duplicados.',
                    'duplicado' => true,
                ], 422);
            }
            throw $e;
        }
    }
}
