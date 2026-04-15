<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Support\TiendaOnlineCartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TiendaOnlineOperationsController extends Controller
{
    public function __construct(
        private readonly TiendaOnlineCartService $cartService
    ) {
    }

    public function index(): View
    {
        return view('configuracion.tienda-online-operacion', [
            'bootstrap' => $this->bootstrapData(),
        ]);
    }

    public function updateBranches(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'sucursales' => ['required', 'array'],
            'sucursales.*.id' => ['required', 'integer', 'min:1'],
            'sucursales.*.tienda_online_habilitada' => ['nullable', 'boolean'],
            'sucursales.*.tienda_online_slug' => ['nullable', 'string', 'max:120'],
            'sucursales.*.tienda_latitud' => ['nullable', 'numeric'],
            'sucursales.*.tienda_longitud' => ['nullable', 'numeric'],
            'sucursales.*.tienda_whatsapp_url' => ['nullable', 'string', 'max:220'],
            'sucursales.*.delivery_activo' => ['nullable', 'boolean'],
            'sucursales.*.delivery_tarifa_km_publica' => ['nullable', 'numeric', 'min:0'],
            'sucursales.*.delivery_dispatch_mode' => ['nullable', 'string', 'max:24'],
        ]);

        $this->cartService->saveBranchStoreSettings(is_array($payload['sucursales'] ?? null) ? $payload['sucursales'] : []);

        return response()->json([
            'ok' => true,
            'message' => 'Configuracion operativa de sucursales actualizada.',
            'data' => $this->bootstrapData(),
        ]);
    }

    public function storeBank(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'codigo' => ['nullable', 'string', 'max:40'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $id = (int) DB::table('bancos')->insertGetId([
            'nombre' => Str::limit(trim((string) $payload['nombre']), 120, ''),
            'codigo' => trim((string) ($payload['codigo'] ?? '')) !== '' ? Str::limit(trim((string) $payload['codigo']), 40, '') : null,
            'activo' => !empty($payload['activo']) ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Banco registrado correctamente.',
            'data' => [
                'bank_id' => $id,
                'banks' => $this->listBanks(),
            ],
        ]);
    }

    public function updateBank(Request $request, int $bank): JsonResponse
    {
        $payload = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'codigo' => ['nullable', 'string', 'max:40'],
            'activo' => ['nullable', 'boolean'],
        ]);

        DB::table('bancos')
            ->where('id', '=', $bank)
            ->update([
                'nombre' => Str::limit(trim((string) $payload['nombre']), 120, ''),
                'codigo' => trim((string) ($payload['codigo'] ?? '')) !== '' ? Str::limit(trim((string) $payload['codigo']), 40, '') : null,
                'activo' => !empty($payload['activo']) ? 1 : 0,
                'updated_at' => now(),
            ]);

        return response()->json([
            'ok' => true,
            'message' => 'Banco actualizado correctamente.',
            'data' => [
                'banks' => $this->listBanks(),
            ],
        ]);
    }

    public function destroyBank(int $bank): JsonResponse
    {
        DB::table('bancos')->where('id', '=', $bank)->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Banco eliminado correctamente.',
            'data' => [
                'banks' => $this->listBanks(),
            ],
        ]);
    }

    public function storePaymentAccount(Request $request): JsonResponse
    {
        $payload = $this->validatePaymentAccount($request);
        $supportsIdentifier = $this->supportsPaymentAccountIdentifier();

        $insert = [
            'sucursal_id' => (int) $payload['sucursal_id'],
            'metodo_pago_id' => (int) $payload['metodo_pago_id'],
            'banco_id' => !empty($payload['banco_id']) ? (int) $payload['banco_id'] : null,
            'alias' => Str::limit(trim((string) $payload['alias']), 120, ''),
            'titular' => trim((string) ($payload['titular'] ?? '')) !== '' ? Str::limit(trim((string) $payload['titular']), 160, '') : null,
            'numero_cuenta' => trim((string) ($payload['numero_cuenta'] ?? '')) !== '' ? Str::limit(trim((string) $payload['numero_cuenta']), 80, '') : null,
            'telefono' => trim((string) ($payload['telefono'] ?? '')) !== '' ? Str::limit(trim((string) $payload['telefono']), 40, '') : null,
            'email' => trim((string) ($payload['email'] ?? '')) !== '' ? Str::limit(trim((string) $payload['email']), 180, '') : null,
            'instrucciones' => trim((string) ($payload['instrucciones'] ?? '')) !== '' ? trim((string) $payload['instrucciones']) : null,
            'activo' => !empty($payload['activo']) ? 1 : 0,
            'orden' => (int) ($payload['orden'] ?? 0),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($supportsIdentifier) {
            $insert['identificador'] = trim((string) ($payload['identificador'] ?? '')) !== ''
                ? Str::limit(trim((string) $payload['identificador']), 80, '')
                : null;
        }

        $id = (int) DB::table('tienda_cuentas_cobro')->insertGetId($insert);

        return response()->json([
            'ok' => true,
            'message' => 'Cuenta de cobro registrada correctamente.',
            'data' => [
                'account_id' => $id,
                'payment_accounts' => $this->listPaymentAccounts(),
            ],
        ]);
    }

    public function updatePaymentAccount(Request $request, int $account): JsonResponse
    {
        $payload = $this->validatePaymentAccount($request);
        $supportsIdentifier = $this->supportsPaymentAccountIdentifier();

        $update = [
                'sucursal_id' => (int) $payload['sucursal_id'],
                'metodo_pago_id' => (int) $payload['metodo_pago_id'],
                'banco_id' => !empty($payload['banco_id']) ? (int) $payload['banco_id'] : null,
                'alias' => Str::limit(trim((string) $payload['alias']), 120, ''),
                'titular' => trim((string) ($payload['titular'] ?? '')) !== '' ? Str::limit(trim((string) $payload['titular']), 160, '') : null,
                'numero_cuenta' => trim((string) ($payload['numero_cuenta'] ?? '')) !== '' ? Str::limit(trim((string) $payload['numero_cuenta']), 80, '') : null,
                'telefono' => trim((string) ($payload['telefono'] ?? '')) !== '' ? Str::limit(trim((string) $payload['telefono']), 40, '') : null,
                'email' => trim((string) ($payload['email'] ?? '')) !== '' ? Str::limit(trim((string) $payload['email']), 180, '') : null,
                'instrucciones' => trim((string) ($payload['instrucciones'] ?? '')) !== '' ? trim((string) $payload['instrucciones']) : null,
                'activo' => !empty($payload['activo']) ? 1 : 0,
                'orden' => (int) ($payload['orden'] ?? 0),
                'updated_at' => now(),
        ];
        if ($supportsIdentifier) {
            $update['identificador'] = trim((string) ($payload['identificador'] ?? '')) !== ''
                ? Str::limit(trim((string) $payload['identificador']), 80, '')
                : null;
        }

        DB::table('tienda_cuentas_cobro')
            ->where('id', '=', $account)
            ->update($update);

        return response()->json([
            'ok' => true,
            'message' => 'Cuenta de cobro actualizada correctamente.',
            'data' => [
                'payment_accounts' => $this->listPaymentAccounts(),
            ],
        ]);
    }

    public function destroyPaymentAccount(int $account): JsonResponse
    {
        DB::table('tienda_cuentas_cobro')->where('id', '=', $account)->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Cuenta de cobro eliminada correctamente.',
            'data' => [
                'payment_accounts' => $this->listPaymentAccounts(),
            ],
        ]);
    }

    public function storeDeliveryProfile(Request $request): JsonResponse
    {
        $payload = $this->validateDeliveryProfile($request);
        $this->ensureDeliveryRoleAssignment((int) $payload['user_id']);

        $id = (int) DB::table('delivery_perfiles')->insertGetId([
            'user_id' => (int) $payload['user_id'],
            'sucursal_id' => (int) $payload['sucursal_id'],
            'activo' => !empty($payload['activo']) ? 1 : 0,
            'disponible' => !empty($payload['disponible']) ? 1 : 0,
            'vehiculo_tipo' => Str::limit(trim((string) $payload['vehiculo_tipo']), 60, ''),
            'vehiculo_descripcion' => trim((string) ($payload['vehiculo_descripcion'] ?? '')) !== '' ? Str::limit(trim((string) $payload['vehiculo_descripcion']), 180, '') : null,
            'vehiculo_placa' => trim((string) ($payload['vehiculo_placa'] ?? '')) !== '' ? Str::limit(trim((string) $payload['vehiculo_placa']), 30, '') : null,
            'vehiculo_foto_path' => $this->storeVehiclePhoto($request),
            'costo_km_operativo' => number_format((float) ($payload['costo_km_operativo'] ?? 0), 2, '.', ''),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Perfil delivery registrado correctamente.',
            'data' => [
                'profile_id' => $id,
                'delivery_profiles' => $this->listDeliveryProfiles(),
            ],
        ]);
    }

    public function updateDeliveryProfile(Request $request, int $profile): JsonResponse
    {
        $payload = $this->validateDeliveryProfile($request, $profile);
        $this->ensureDeliveryRoleAssignment((int) $payload['user_id']);

        $current = DB::table('delivery_perfiles')->where('id', '=', $profile)->first();
        $photoPath = $current?->vehiculo_foto_path ? (string) $current->vehiculo_foto_path : null;
        $storedPhoto = $this->storeVehiclePhoto($request);
        if ($storedPhoto !== null) {
            $photoPath = $storedPhoto;
        }

        DB::table('delivery_perfiles')
            ->where('id', '=', $profile)
            ->update([
                'user_id' => (int) $payload['user_id'],
                'sucursal_id' => (int) $payload['sucursal_id'],
                'activo' => !empty($payload['activo']) ? 1 : 0,
                'disponible' => !empty($payload['disponible']) ? 1 : 0,
                'vehiculo_tipo' => Str::limit(trim((string) $payload['vehiculo_tipo']), 60, ''),
                'vehiculo_descripcion' => trim((string) ($payload['vehiculo_descripcion'] ?? '')) !== '' ? Str::limit(trim((string) $payload['vehiculo_descripcion']), 180, '') : null,
                'vehiculo_placa' => trim((string) ($payload['vehiculo_placa'] ?? '')) !== '' ? Str::limit(trim((string) $payload['vehiculo_placa']), 30, '') : null,
                'vehiculo_foto_path' => $photoPath,
                'costo_km_operativo' => number_format((float) ($payload['costo_km_operativo'] ?? 0), 2, '.', ''),
                'updated_at' => now(),
            ]);

        return response()->json([
            'ok' => true,
            'message' => 'Perfil delivery actualizado correctamente.',
            'data' => [
                'delivery_profiles' => $this->listDeliveryProfiles(),
            ],
        ]);
    }

    public function destroyDeliveryProfile(int $profile): JsonResponse
    {
        DB::table('delivery_perfiles')->where('id', '=', $profile)->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Perfil delivery eliminado correctamente.',
            'data' => [
                'delivery_profiles' => $this->listDeliveryProfiles(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bootstrapData(): array
    {
        return [
            'branches' => $this->cartService->listConfigBranches(),
            'banks' => $this->listBanks(),
            'payment_methods' => $this->listPaymentMethods(),
            'payment_accounts' => $this->listPaymentAccounts(),
            'delivery_profiles' => $this->listDeliveryProfiles(),
            'users' => $this->listUsers(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listBanks(): array
    {
        if (!Schema::hasTable('bancos')) {
            return [];
        }

        return DB::table('bancos')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) ($row->nombre ?? '')),
                'codigo' => trim((string) ($row->codigo ?? '')),
                'activo' => (bool) ($row->activo ?? false),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listPaymentMethods(): array
    {
        if (!Schema::hasTable('metodos_pago')) {
            return [];
        }

        $query = DB::table('metodos_pago');
        if (Schema::hasColumn('metodos_pago', 'activo')) {
            $query->where('activo', '=', 1);
        }

        return $query
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) ($row->nombre ?? '')),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listPaymentAccounts(): array
    {
        if (!Schema::hasTable('tienda_cuentas_cobro')) {
            return [];
        }

        return DB::table('tienda_cuentas_cobro as tc')
            ->leftJoin('sucursales as s', 's.id', '=', 'tc.sucursal_id')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'tc.metodo_pago_id')
            ->leftJoin('bancos as b', 'b.id', '=', 'tc.banco_id')
            ->orderBy('s.nombre')
            ->orderBy('tc.orden')
            ->orderBy('tc.alias')
            ->get([
                'tc.*',
                's.nombre as sucursal_nombre',
                'mp.nombre as metodo_pago_nombre',
                'b.nombre as banco_nombre',
            ])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'sucursal_id' => (int) ($row->sucursal_id ?? 0),
                'sucursal_nombre' => trim((string) ($row->sucursal_nombre ?? '')),
                'metodo_pago_id' => (int) ($row->metodo_pago_id ?? 0),
                'metodo_pago_nombre' => trim((string) ($row->metodo_pago_nombre ?? '')),
                'banco_id' => $row->banco_id !== null ? (int) $row->banco_id : null,
                'banco_nombre' => trim((string) ($row->banco_nombre ?? '')),
                'alias' => trim((string) ($row->alias ?? '')),
                'titular' => trim((string) ($row->titular ?? '')),
                'numero_cuenta' => trim((string) ($row->numero_cuenta ?? '')),
                'identificador' => trim((string) ($row->identificador ?? '')),
                'telefono' => trim((string) ($row->telefono ?? '')),
                'email' => trim((string) ($row->email ?? '')),
                'instrucciones' => trim((string) ($row->instrucciones ?? '')),
                'activo' => (bool) ($row->activo ?? false),
                'orden' => (int) ($row->orden ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listDeliveryProfiles(): array
    {
        if (!Schema::hasTable('delivery_perfiles')) {
            return [];
        }

        $userColumns = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $hasUsername = in_array('username', $userColumns, true);
        $hasName = in_array('name', $userColumns, true);
        $hasFirstName = in_array('first_name', $userColumns, true);
        $hasLastName = in_array('last_name', $userColumns, true);

        $query = DB::table('delivery_perfiles as dp')
            ->join('users as u', 'u.id', '=', 'dp.user_id')
            ->join('sucursales as s', 's.id', '=', 'dp.sucursal_id');

        $query->orderBy('s.nombre');
        if ($hasFirstName) {
            $query->orderBy('u.first_name');
        }
        if ($hasUsername) {
            $query->orderBy('u.username');
        } elseif ($hasName) {
            $query->orderBy('u.name');
        }

        $selects = [
            'dp.*',
            's.nombre as sucursal_nombre',
        ];
        $selects[] = $hasUsername ? 'u.username' : ($hasName ? 'u.name as username' : DB::raw('NULL as username'));
        $selects[] = $hasFirstName ? 'u.first_name' : DB::raw('NULL as first_name');
        $selects[] = $hasLastName ? 'u.last_name' : DB::raw('NULL as last_name');

        return $query
            ->get([
                ...$selects,
            ])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'user_id' => (int) ($row->user_id ?? 0),
                'user_label' => trim(trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))) ?: trim((string) ($row->username ?? ''))),
                'sucursal_id' => (int) ($row->sucursal_id ?? 0),
                'sucursal_nombre' => trim((string) ($row->sucursal_nombre ?? '')),
                'activo' => (bool) ($row->activo ?? false),
                'disponible' => (bool) ($row->disponible ?? false),
                'vehiculo_tipo' => trim((string) ($row->vehiculo_tipo ?? '')),
                'vehiculo_descripcion' => trim((string) ($row->vehiculo_descripcion ?? '')),
                'vehiculo_placa' => trim((string) ($row->vehiculo_placa ?? '')),
                'vehiculo_foto_url' => trim((string) ($row->vehiculo_foto_path ?? '')) !== ''
                    ? asset(ltrim(str_replace('\\', '/', (string) $row->vehiculo_foto_path), '/'))
                    : null,
                'costo_km_operativo' => number_format((float) ($row->costo_km_operativo ?? 0), 2, '.', ''),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listUsers(): array
    {
        if (!Schema::hasTable('users')) {
            return [];
        }

        $columns = Schema::getColumnListing('users');
        $hasStatus = in_array('status', $columns, true);
        $hasIsActive = in_array('is_active', $columns, true);
        $hasUsername = in_array('username', $columns, true);
        $hasName = in_array('name', $columns, true);
        $hasFirstName = in_array('first_name', $columns, true);
        $hasLastName = in_array('last_name', $columns, true);
        $hasSucursalId = in_array('sucursal_id', $columns, true);

        $query = DB::table('users');
        if ($hasStatus) {
            $query->where('status', '=', 'active');
        } elseif ($hasIsActive) {
            $query->where('is_active', '=', 1);
        }

        if ($hasFirstName) {
            $query->orderBy('first_name');
        }
        if ($hasUsername) {
            $query->orderBy('username');
        } elseif ($hasName) {
            $query->orderBy('name');
        } else {
            $query->orderBy('id');
        }

        $selects = ['id'];
        $selects[] = $hasUsername ? 'username' : ($hasName ? 'name as username' : DB::raw('NULL as username'));
        $selects[] = $hasFirstName ? 'first_name' : DB::raw('NULL as first_name');
        $selects[] = $hasLastName ? 'last_name' : DB::raw('NULL as last_name');
        $selects[] = $hasSucursalId ? 'sucursal_id' : DB::raw('NULL as sucursal_id');

        return $query
            ->get($selects)
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'label' => trim(trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))) ?: trim((string) ($row->username ?? 'Usuario'))),
                'username' => trim((string) ($row->username ?? '')),
                'sucursal_id' => $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePaymentAccount(Request $request): array
    {
        return $request->validate([
            'sucursal_id' => ['required', 'integer', 'min:1'],
            'metodo_pago_id' => ['required', 'integer', 'min:1'],
            'banco_id' => ['nullable', 'integer', 'min:1'],
            'alias' => ['required', 'string', 'max:120'],
            'titular' => ['nullable', 'string', 'max:160'],
            'numero_cuenta' => ['nullable', 'string', 'max:80'],
            'identificador' => ['nullable', 'string', 'max:80'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'string', 'max:180'],
            'instrucciones' => ['nullable', 'string'],
            'activo' => ['nullable', 'boolean'],
            'orden' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function supportsPaymentAccountIdentifier(): bool
    {
        return Schema::hasTable('tienda_cuentas_cobro')
            && Schema::hasColumn('tienda_cuentas_cobro', 'identificador');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDeliveryProfile(Request $request, ?int $profileId = null): array
    {
        $payload = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'sucursal_id' => ['required', 'integer', 'min:1'],
            'activo' => ['nullable', 'boolean'],
            'disponible' => ['nullable', 'boolean'],
            'vehiculo_tipo' => ['required', 'string', 'max:60'],
            'vehiculo_descripcion' => ['nullable', 'string', 'max:180'],
            'vehiculo_placa' => ['nullable', 'string', 'max:30'],
            'costo_km_operativo' => ['nullable', 'numeric', 'min:0'],
            'vehiculo_foto' => [$profileId === null ? 'required' : 'nullable', 'image', 'max:4096'],
        ]);

        $query = DB::table('delivery_perfiles')->where('user_id', '=', (int) $payload['user_id']);
        if ($profileId !== null && $profileId > 0) {
            $query->where('id', '<>', $profileId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'user_id' => 'Ese usuario ya tiene un perfil delivery asignado.',
            ]);
        }

        return $payload;
    }

    private function storeVehiclePhoto(Request $request): ?string
    {
        if (!$request->hasFile('vehiculo_foto')) {
            return null;
        }

        $file = $request->file('vehiculo_foto');
        if ($file === null || !$file->isValid()) {
            return null;
        }

        $dir = public_path('uploads/delivery-vehicles');
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0775, true, true);
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());
        $safeExtension = $extension !== '' ? $extension : 'jpg';
        $filename = 'delivery-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(8)) . '.' . $safeExtension;
        $file->move($dir, $filename);

        return 'uploads/delivery-vehicles/' . $filename;
    }

    private function ensureDeliveryRoleAssignment(int $userId): void
    {
        if ($userId <= 0 || !Schema::hasTable('roles') || !Schema::hasTable('user_roles')) {
            return;
        }
        if (!Schema::hasColumn('user_roles', 'user_id')) {
            return;
        }

        $roleColumn = Schema::hasColumn('user_roles', 'role_id')
            ? 'role_id'
            : (Schema::hasColumn('user_roles', 'rol_id') ? 'rol_id' : null);
        $roleNameColumn = Schema::hasColumn('roles', 'nombre')
            ? 'nombre'
            : (Schema::hasColumn('roles', 'name') ? 'name' : null);
        if ($roleColumn === null || $roleNameColumn === null) {
            return;
        }

        $roleId = DB::table('roles')
            ->whereRaw('LOWER(TRIM(' . $roleNameColumn . ')) = ?', ['delivery'])
            ->value('id');
        if ($roleId === null) {
            return;
        }

        $exists = DB::table('user_roles')
            ->where('user_id', '=', $userId)
            ->where($roleColumn, '=', (int) $roleId)
            ->exists();
        if ($exists) {
            return;
        }

        $payload = [
            'user_id' => $userId,
            $roleColumn => (int) $roleId,
        ];
        if (Schema::hasColumn('user_roles', 'assigned_at')) {
            $payload['assigned_at'] = now();
        }

        DB::table('user_roles')->insert($payload);
    }
}
