<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\BiopagoConfiguracion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BiopagoConfiguracionController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const AMBITOS = ['global', 'sucursal', 'equipo'];

    /**
     * @var array<int, string>
     */
    private const MODOS = ['produccion', 'sandbox'];

    public function list(Request $request): JsonResponse
    {
        if (!Schema::hasTable('biopago_configuraciones')) {
            return response()->json([
                'columns' => [],
                'rows' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                ],
                'filters' => [
                    'q' => '',
                ],
            ]);
        }

        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('biopago_configuraciones as b')
            ->select([
                'b.id',
                'b.nombre',
                'b.ambito',
                'b.sucursal_id',
                'b.equipo_id',
                'b.proveedor',
                'b.modo',
                'b.activo',
                'b.permite_fallback_manual',
                'b.timeout_segundos',
                'b.cierre_operativo_hora',
                'b.afiliacion_codigo',
                'b.terminal_codigo',
                'b.merchant_codigo',
                'b.api_base_url',
                'b.api_usuario_enc',
                'b.api_clave_enc',
                'b.ultima_prueba_at',
                'b.ultima_prueba_estado',
                'b.ultima_prueba_mensaje',
                'b.observaciones',
                'b.created_at',
            ]);

        $hasSucursales = Schema::hasTable('sucursales');
        if ($hasSucursales) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'b.sucursal_id');
            $query->addSelect([
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ]);
        }

        $hasEquipos = Schema::hasTable('pos_equipos');
        if ($hasEquipos) {
            $query->leftJoin('pos_equipos as e', 'e.id', '=', 'b.equipo_id');
            $query->addSelect([
                'e.codigo as equipo_codigo',
                'e.nombre as equipo_nombre',
            ]);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search, $hasSucursales, $hasEquipos): void {
                $builder
                    ->where('b.nombre', 'like', '%' . $search . '%')
                    ->orWhere('b.ambito', 'like', '%' . $search . '%')
                    ->orWhere('b.proveedor', 'like', '%' . $search . '%')
                    ->orWhere('b.modo', 'like', '%' . $search . '%')
                    ->orWhere('b.afiliacion_codigo', 'like', '%' . $search . '%')
                    ->orWhere('b.terminal_codigo', 'like', '%' . $search . '%')
                    ->orWhere('b.merchant_codigo', 'like', '%' . $search . '%');
                if ($hasSucursales) {
                    $builder
                        ->orWhere('s.codigo', 'like', '%' . $search . '%')
                        ->orWhere('s.nombre', 'like', '%' . $search . '%');
                }
                if ($hasEquipos) {
                    $builder
                        ->orWhere('e.codigo', 'like', '%' . $search . '%')
                        ->orWhere('e.nombre', 'like', '%' . $search . '%');
                }
            });
        }

        $paginator = $query
            ->orderByDesc('b.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(function (object $row): array {
            $ambito = Str::lower(trim((string) $row->ambito));
            $sucursalLabel = trim((string) (($row->sucursal_codigo ?? '') . ' | ' . ($row->sucursal_nombre ?? '')));
            $sucursalLabel = trim($sucursalLabel, ' |');
            $equipoLabel = trim((string) (($row->equipo_codigo ?? '') . ' | ' . ($row->equipo_nombre ?? '')));
            $equipoLabel = trim($equipoLabel, ' |');

            $alcanceLabel = match ($ambito) {
                'sucursal' => $sucursalLabel !== '' ? 'Sucursal: ' . $sucursalLabel : 'Sucursal #' . (int) ($row->sucursal_id ?? 0),
                'equipo' => $equipoLabel !== '' ? 'Equipo: ' . $equipoLabel : 'Equipo #' . (int) ($row->equipo_id ?? 0),
                default => 'Global',
            };

            $modo = Str::lower(trim((string) $row->modo));
            $modoLabel = $modo === 'sandbox' ? 'Sandbox' : 'Produccion';

            $hasCredentials = trim((string) ($row->api_usuario_enc ?? '')) !== ''
                || trim((string) ($row->api_clave_enc ?? '')) !== '';

            $ultimaPruebaEstado = Str::lower(trim((string) ($row->ultima_prueba_estado ?? '')));
            $ultimaPruebaEstadoLabel = $ultimaPruebaEstado !== ''
                ? Str::ucfirst($ultimaPruebaEstado)
                : 'Sin prueba';

            return [
                'id' => (int) $row->id,
                'nombre' => trim((string) ($row->nombre ?? '')),
                'ambito' => $ambito,
                'ambito_label' => match ($ambito) {
                    'sucursal' => 'Sucursal',
                    'equipo' => 'Equipo',
                    default => 'Global',
                },
                'sucursal_id' => $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
                'sucursal_label' => $sucursalLabel,
                'equipo_id' => $row->equipo_id !== null ? (int) $row->equipo_id : null,
                'equipo_label' => $equipoLabel,
                'alcance_label' => $alcanceLabel,
                'proveedor' => Str::upper(trim((string) ($row->proveedor ?? 'BDV'))),
                'modo' => $modo,
                'modo_label' => $modoLabel,
                'activo' => (bool) $row->activo,
                'estado' => (bool) $row->activo ? 'Activo' : 'Inactivo',
                'permite_fallback_manual' => (bool) $row->permite_fallback_manual,
                'fallback_label' => (bool) $row->permite_fallback_manual ? 'Permitido' : 'No permitido',
                'timeout_segundos' => (int) ($row->timeout_segundos ?? 30),
                'timeout_label' => (int) ($row->timeout_segundos ?? 30) . ' s',
                'cierre_operativo_hora' => $row->cierre_operativo_hora ? substr((string) $row->cierre_operativo_hora, 0, 5) : null,
                'afiliacion_codigo' => trim((string) ($row->afiliacion_codigo ?? '')),
                'terminal_codigo' => trim((string) ($row->terminal_codigo ?? '')),
                'merchant_codigo' => trim((string) ($row->merchant_codigo ?? '')),
                'api_base_url' => trim((string) ($row->api_base_url ?? '')),
                'has_credentials' => $hasCredentials,
                'has_credentials_label' => $hasCredentials ? 'Configuradas' : 'No configuradas',
                'ultima_prueba_at' => $row->ultima_prueba_at ? date('Y-m-d H:i:s', strtotime((string) $row->ultima_prueba_at)) : null,
                'ultima_prueba_label' => $row->ultima_prueba_at ? date('d/m/Y H:i', strtotime((string) $row->ultima_prueba_at)) : 'Sin prueba',
                'ultima_prueba_estado' => $ultimaPruebaEstado,
                'ultima_prueba_estado_label' => $ultimaPruebaEstadoLabel,
                'ultima_prueba_mensaje' => trim((string) ($row->ultima_prueba_mensaje ?? '')),
                'observaciones' => trim((string) ($row->observaciones ?? '')),
                'creado_el' => $row->created_at ? date('d/m/Y H:i', strtotime((string) $row->created_at)) : null,
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'nombre', 'label' => 'Perfil'],
                ['key' => 'alcance_label', 'label' => 'Alcance'],
                ['key' => 'modo_label', 'label' => 'Modo'],
                ['key' => 'has_credentials_label', 'label' => 'Credenciales'],
                ['key' => 'timeout_label', 'label' => 'Timeout'],
                ['key' => 'estado', 'label' => 'Estado'],
                ['key' => 'creado_el', 'label' => 'Creado el'],
            ],
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'q' => $search,
            ],
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        $sucursales = [];
        if (Schema::hasTable('sucursales')) {
            $sucursales = DB::table('sucursales')
                ->select(['id', 'codigo', 'nombre', 'activo'])
                ->orderBy('nombre')
                ->get()
                ->map(static function ($row): array {
                    $label = trim((string) (($row->codigo ?? '') . ' | ' . ($row->nombre ?? '')));
                    return [
                        'id' => (int) $row->id,
                        'codigo' => trim((string) ($row->codigo ?? '')),
                        'nombre' => trim((string) ($row->nombre ?? '')),
                        'activo' => (bool) ($row->activo ?? true),
                        'label' => trim($label, ' |'),
                    ];
                })
                ->values()
                ->all();
        }

        $equipos = [];
        if (Schema::hasTable('pos_equipos')) {
            $columns = array_flip(Schema::getColumnListing('pos_equipos'));
            $select = ['id', 'codigo', 'nombre'];
            foreach (['activo', 'estado'] as $column) {
                if (isset($columns[$column])) {
                    $select[] = $column;
                }
            }

            $equipos = DB::table('pos_equipos')
                ->select($select)
                ->orderBy('nombre')
                ->get()
                ->map(static function ($row) use ($columns): array {
                    $label = trim((string) (($row->codigo ?? '') . ' | ' . ($row->nombre ?? '')));
                    return [
                        'id' => (int) $row->id,
                        'codigo' => trim((string) ($row->codigo ?? '')),
                        'nombre' => trim((string) ($row->nombre ?? '')),
                        'activo' => isset($columns['activo']) ? (bool) ($row->activo ?? true) : true,
                        'estado' => isset($columns['estado']) ? trim((string) ($row->estado ?? '')) : null,
                        'label' => trim($label, ' |'),
                    ];
                })
                ->values()
                ->all();
        }

        return response()->json([
            'sucursales' => $sucursales,
            'equipos' => $equipos,
            'meta' => [
                'default_cierre_operativo_hora' => '23:00',
                'default_timeout_segundos' => 30,
                'proveedor' => 'BDV',
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (!Schema::hasTable('biopago_configuraciones')) {
            return response()->json([
                'ok' => false,
                'message' => 'La tabla de configuraciones BioPago no existe. Ejecuta las migraciones de BioPago.',
            ], 409);
        }

        $payload = $this->validatePayload($request);
        $this->ensureTargetUniqueness(
            null,
            (string) $payload['ambito'],
            isset($payload['sucursal_id']) ? (int) $payload['sucursal_id'] : null,
            isset($payload['equipo_id']) ? (int) $payload['equipo_id'] : null
        );

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;

        $record = BiopagoConfiguracion::query()->create([
            'nombre' => $payload['nombre'],
            'ambito' => $payload['ambito'],
            'sucursal_id' => $payload['sucursal_id'],
            'equipo_id' => $payload['equipo_id'],
            'proveedor' => $payload['proveedor'],
            'modo' => $payload['modo'],
            'activo' => $payload['activo'],
            'permite_fallback_manual' => $payload['permite_fallback_manual'],
            'timeout_segundos' => $payload['timeout_segundos'],
            'cierre_operativo_hora' => $payload['cierre_operativo_hora'],
            'afiliacion_codigo' => $payload['afiliacion_codigo'],
            'terminal_codigo' => $payload['terminal_codigo'],
            'merchant_codigo' => $payload['merchant_codigo'],
            'api_base_url' => $payload['api_base_url'],
            'api_usuario_enc' => $payload['api_usuario'] !== null ? Crypt::encryptString($payload['api_usuario']) : null,
            'api_clave_enc' => $payload['api_clave'] !== null ? Crypt::encryptString($payload['api_clave']) : null,
            'observaciones' => $payload['observaciones'],
            'meta_json' => json_encode([
                'source' => 'configuracion.maestras',
                'created_route' => $request->path(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        $after = $this->snapshot($record->fresh());
        $this->writeAudit($request, 'insert', (int) $record->id, null, $after, 'Creacion de configuracion BioPago.');

        return response()->json([
            'ok' => true,
            'message' => 'Configuracion BioPago creada correctamente.',
            'data' => ['id' => (int) $record->id],
        ], 201);
    }

    public function update(Request $request, BiopagoConfiguracion $biopagoConfiguracion): JsonResponse
    {
        if (!Schema::hasTable('biopago_configuraciones')) {
            return response()->json([
                'ok' => false,
                'message' => 'La tabla de configuraciones BioPago no existe. Ejecuta las migraciones de BioPago.',
            ], 409);
        }

        $payload = $this->validatePayload($request);
        $this->ensureTargetUniqueness(
            (int) $biopagoConfiguracion->id,
            (string) $payload['ambito'],
            isset($payload['sucursal_id']) ? (int) $payload['sucursal_id'] : null,
            isset($payload['equipo_id']) ? (int) $payload['equipo_id'] : null
        );

        $before = $this->snapshot($biopagoConfiguracion);
        $user = $request->user();
        $userId = $user ? (int) $user->id : null;

        $biopagoConfiguracion->fill([
            'nombre' => $payload['nombre'],
            'ambito' => $payload['ambito'],
            'sucursal_id' => $payload['sucursal_id'],
            'equipo_id' => $payload['equipo_id'],
            'proveedor' => $payload['proveedor'],
            'modo' => $payload['modo'],
            'activo' => $payload['activo'],
            'permite_fallback_manual' => $payload['permite_fallback_manual'],
            'timeout_segundos' => $payload['timeout_segundos'],
            'cierre_operativo_hora' => $payload['cierre_operativo_hora'],
            'afiliacion_codigo' => $payload['afiliacion_codigo'],
            'terminal_codigo' => $payload['terminal_codigo'],
            'merchant_codigo' => $payload['merchant_codigo'],
            'api_base_url' => $payload['api_base_url'],
            'observaciones' => $payload['observaciones'],
            'updated_by' => $userId,
        ]);

        if ($payload['limpiar_credenciales']) {
            $biopagoConfiguracion->api_usuario_enc = null;
            $biopagoConfiguracion->api_clave_enc = null;
        } else {
            if ($payload['api_usuario'] !== null) {
                $biopagoConfiguracion->api_usuario_enc = Crypt::encryptString($payload['api_usuario']);
            }
            if ($payload['api_clave'] !== null) {
                $biopagoConfiguracion->api_clave_enc = Crypt::encryptString($payload['api_clave']);
            }
        }

        $biopagoConfiguracion->meta_json = json_encode([
            'source' => 'configuracion.maestras',
            'updated_route' => $request->path(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $biopagoConfiguracion->save();

        $after = $this->snapshot($biopagoConfiguracion->fresh());
        $this->writeAudit($request, 'update', (int) $biopagoConfiguracion->id, $before, $after, 'Actualizacion de configuracion BioPago.');

        return response()->json([
            'ok' => true,
            'message' => 'Configuracion BioPago actualizada correctamente.',
        ]);
    }

    public function destroy(Request $request, BiopagoConfiguracion $biopagoConfiguracion): JsonResponse
    {
        if (!Schema::hasTable('biopago_configuraciones')) {
            return response()->json([
                'ok' => false,
                'message' => 'La tabla de configuraciones BioPago no existe. Ejecuta las migraciones de BioPago.',
            ], 409);
        }

        $before = $this->snapshot($biopagoConfiguracion);
        $recordId = (int) $biopagoConfiguracion->id;
        $biopagoConfiguracion->delete();

        $this->writeAudit($request, 'delete', $recordId, $before, null, 'Eliminacion de configuracion BioPago.');

        return response()->json([
            'ok' => true,
            'message' => 'Configuracion BioPago eliminada correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $hasSucursales = Schema::hasTable('sucursales');
        $hasEquipos = Schema::hasTable('pos_equipos');

        $payload = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'ambito' => ['required', Rule::in(self::AMBITOS)],
            'sucursal_id' => ['nullable', 'integer', $hasSucursales ? Rule::exists('sucursales', 'id') : 'nullable'],
            'equipo_id' => ['nullable', 'integer', $hasEquipos ? Rule::exists('pos_equipos', 'id') : 'nullable'],
            'proveedor' => ['nullable', 'string', 'max:40'],
            'modo' => ['required', Rule::in(self::MODOS)],
            'activo' => ['nullable', 'boolean'],
            'permite_fallback_manual' => ['nullable', 'boolean'],
            'timeout_segundos' => ['nullable', 'integer', 'between:5,120'],
            'cierre_operativo_hora' => ['nullable', 'date_format:H:i'],
            'afiliacion_codigo' => ['nullable', 'string', 'max:80'],
            'terminal_codigo' => ['nullable', 'string', 'max:80'],
            'merchant_codigo' => ['nullable', 'string', 'max:80'],
            'api_base_url' => ['nullable', 'url', 'max:255'],
            'api_usuario' => ['nullable', 'string', 'max:120'],
            'api_clave' => ['nullable', 'string', 'max:200'],
            'limpiar_credenciales' => ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'nombre.required' => 'El nombre del perfil BioPago es obligatorio.',
            'ambito.required' => 'Debes seleccionar un ambito.',
            'ambito.in' => 'El ambito seleccionado no es valido.',
            'sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'equipo_id.exists' => 'El equipo seleccionado no existe.',
            'modo.required' => 'Debes seleccionar el modo de operacion.',
            'modo.in' => 'El modo seleccionado no es valido.',
            'timeout_segundos.between' => 'El timeout debe estar entre 5 y 120 segundos.',
            'cierre_operativo_hora.date_format' => 'La hora de cierre debe usar formato HH:MM.',
            'api_base_url.url' => 'La URL base de API no es valida.',
        ]);

        $ambito = Str::lower(trim((string) ($payload['ambito'] ?? 'global')));
        $sucursalId = isset($payload['sucursal_id']) ? (int) $payload['sucursal_id'] : null;
        $equipoId = isset($payload['equipo_id']) ? (int) $payload['equipo_id'] : null;

        if ($ambito === 'sucursal' && (!$hasSucursales || !$sucursalId)) {
            throw ValidationException::withMessages([
                'sucursal_id' => 'Debes seleccionar una sucursal para el ambito sucursal.',
            ]);
        }
        if ($ambito === 'equipo' && (!$hasEquipos || !$equipoId)) {
            throw ValidationException::withMessages([
                'equipo_id' => 'Debes seleccionar un equipo para el ambito equipo.',
            ]);
        }

        if ($ambito === 'global') {
            $sucursalId = null;
            $equipoId = null;
        } elseif ($ambito === 'sucursal') {
            $equipoId = null;
        } elseif ($ambito === 'equipo') {
            $sucursalId = null;
        }

        $nombre = Str::limit(trim((string) $payload['nombre']), 120, '');
        $proveedor = trim((string) ($payload['proveedor'] ?? 'BDV'));
        if ($proveedor === '') {
            $proveedor = 'BDV';
        }

        return [
            'nombre' => $nombre,
            'ambito' => $ambito,
            'sucursal_id' => $sucursalId,
            'equipo_id' => $equipoId,
            'proveedor' => Str::upper(Str::limit($proveedor, 40, '')),
            'modo' => Str::lower(trim((string) ($payload['modo'] ?? 'produccion'))),
            'activo' => (bool) ($payload['activo'] ?? false),
            'permite_fallback_manual' => (bool) ($payload['permite_fallback_manual'] ?? false),
            'timeout_segundos' => isset($payload['timeout_segundos']) ? (int) $payload['timeout_segundos'] : 30,
            'cierre_operativo_hora' => isset($payload['cierre_operativo_hora']) && trim((string) $payload['cierre_operativo_hora']) !== ''
                ? trim((string) $payload['cierre_operativo_hora'])
                : null,
            'afiliacion_codigo' => $this->nullableTrim($payload['afiliacion_codigo'] ?? null, 80),
            'terminal_codigo' => $this->nullableTrim($payload['terminal_codigo'] ?? null, 80),
            'merchant_codigo' => $this->nullableTrim($payload['merchant_codigo'] ?? null, 80),
            'api_base_url' => $this->nullableTrim($payload['api_base_url'] ?? null, 255),
            'api_usuario' => $this->nullableTrim($payload['api_usuario'] ?? null, 120),
            'api_clave' => $this->nullableTrim($payload['api_clave'] ?? null, 200),
            'limpiar_credenciales' => (bool) ($payload['limpiar_credenciales'] ?? false),
            'observaciones' => $this->nullableTrim($payload['observaciones'] ?? null, 1000),
        ];
    }

    private function ensureTargetUniqueness(?int $ignoreId, string $ambito, ?int $sucursalId, ?int $equipoId): void
    {
        if (!Schema::hasTable('biopago_configuraciones')) {
            return;
        }

        $query = DB::table('biopago_configuraciones')
            ->where('ambito', '=', $ambito);

        if ($ambito === 'global') {
            // one global profile at a time
        } elseif ($ambito === 'sucursal') {
            $query->where('sucursal_id', '=', $sucursalId);
        } elseif ($ambito === 'equipo') {
            $query->where('equipo_id', '=', $equipoId);
        }

        if ($ignoreId !== null && $ignoreId > 0) {
            $query->where('id', '<>', $ignoreId);
        }

        $exists = $query->exists();
        if (!$exists) {
            return;
        }

        $error = match ($ambito) {
            'sucursal' => ['sucursal_id' => 'Ya existe una configuracion BioPago para esa sucursal.'],
            'equipo' => ['equipo_id' => 'Ya existe una configuracion BioPago para ese equipo.'],
            default => ['ambito' => 'Ya existe una configuracion BioPago global.'],
        };

        throw ValidationException::withMessages($error);
    }

    private function nullableTrim(mixed $value, int $max): ?string
    {
        $text = trim((string) ($value ?? ''));
        if ($text === '') {
            return null;
        }

        return Str::limit($text, $max, '');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshot(?BiopagoConfiguracion $record): ?array
    {
        if (!$record) {
            return null;
        }

        return [
            'id' => (int) $record->id,
            'nombre' => trim((string) $record->nombre),
            'ambito' => trim((string) $record->ambito),
            'sucursal_id' => $record->sucursal_id !== null ? (int) $record->sucursal_id : null,
            'equipo_id' => $record->equipo_id !== null ? (int) $record->equipo_id : null,
            'proveedor' => trim((string) $record->proveedor),
            'modo' => trim((string) $record->modo),
            'activo' => (bool) $record->activo,
            'permite_fallback_manual' => (bool) $record->permite_fallback_manual,
            'timeout_segundos' => (int) $record->timeout_segundos,
            'cierre_operativo_hora' => $record->cierre_operativo_hora ? (string) $record->cierre_operativo_hora : null,
            'afiliacion_codigo' => $record->afiliacion_codigo ? (string) $record->afiliacion_codigo : null,
            'terminal_codigo' => $record->terminal_codigo ? (string) $record->terminal_codigo : null,
            'merchant_codigo' => $record->merchant_codigo ? (string) $record->merchant_codigo : null,
            'api_base_url' => $record->api_base_url ? (string) $record->api_base_url : null,
            'has_api_usuario' => trim((string) ($record->api_usuario_enc ?? '')) !== '',
            'has_api_clave' => trim((string) ($record->api_clave_enc ?? '')) !== '',
            'ultima_prueba_at' => $record->ultima_prueba_at ? $record->ultima_prueba_at->format('Y-m-d H:i:s') : null,
            'ultima_prueba_estado' => $record->ultima_prueba_estado ? trim((string) $record->ultima_prueba_estado) : null,
            'ultima_prueba_mensaje' => $record->ultima_prueba_mensaje ? trim((string) $record->ultima_prueba_mensaje) : null,
            'observaciones' => $record->observaciones ? trim((string) $record->observaciones) : null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function writeAudit(Request $request, string $action, int $recordId, ?array $before, ?array $after, string $detail): void
    {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;

        $insert = [
            'tabla' => 'biopago_configuraciones',
            'registro_id' => $recordId,
            'accion' => Str::lower(trim($action)),
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'payload_json' => json_encode([
                'module' => 'configuracion.biopago',
                'route' => $request->path(),
                'method' => $request->method(),
                'before' => $before,
                'after' => $after,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];

        $columns = array_flip(Schema::getColumnListing('audit_log'));
        $filtered = array_intersect_key($insert, $columns);
        if ($filtered === []) {
            return;
        }

        DB::table('audit_log')->insert($filtered);
    }
}
