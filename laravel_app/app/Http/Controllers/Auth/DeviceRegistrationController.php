<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AdminCredentialResolver;
use App\Support\PosEquipoRegistry;
use App\Support\UserAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeviceRegistrationController extends Controller
{
    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly AdminCredentialResolver $adminCredentialResolver,
        private readonly UserAccessService $userAccess
    ) {}

    /**
     * Show forced registration view for the current device.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $landingUrl = $this->userAccess->resolveLandingUrlForUser($request->user());
        $roleNames = $this->userAccess->resolveRoleNamesForUser($request->user());
        if (!$this->userAccess->requiresRegisteredDevice($roleNames)) {
            $request->session()->forget([
                'device_registration_pending',
                'device_registration_passkey',
                'device_registration_bootstrap_pending',
            ]);

            return redirect()->to($landingUrl);
        }

        if ($this->resolveActiveDevice($request) !== null) {
            $request->session()->forget([
                'device_registration_pending',
                'device_registration_passkey',
                'device_registration_bootstrap_pending',
            ]);
            return redirect()->to($landingUrl);
        }

        if (! (bool) $request->session()->get('device_registration_pending', false)) {
            return redirect()->to($landingUrl);
        }

        if (! $request->session()->has('device_registration_passkey')) {
            $request->session()->put('device_registration_passkey', Str::random(48));
        }

        return view('auth.registrar-equipo', [
            'registrationPasskey' => (string) $request->session()->get('device_registration_passkey'),
            'branches' => $this->resolveBranchOptions(),
            'defaultBranchId' => $this->resolveDefaultBranchId($request),
            'recoveryDevices' => $this->resolveRecoveryDevices($request),
        ]);
    }

    /**
     * Register a device only when it is not already active.
     */
    public function store(Request $request): Response|RedirectResponse
    {
        $roleNames = $this->userAccess->resolveRoleNamesForUser($request->user());
        $landingUrl = $this->userAccess->resolveLandingUrl($roleNames);
        if (!$this->userAccess->requiresRegisteredDevice($roleNames)) {
            $request->session()->forget([
                'device_registration_pending',
                'device_registration_passkey',
                'device_registration_bootstrap_pending',
            ]);

            return redirect()->to($landingUrl);
        }

        if (! (bool) $request->session()->get('device_registration_pending', false)) {
            return redirect()->to($landingUrl);
        }

        $expectedPasskey = trim((string) $request->session()->get('device_registration_passkey', ''));
        $providedPasskey = trim((string) $request->input('_registration_key', ''));
        if ($expectedPasskey === '' || $providedPasskey === '' || ! hash_equals($expectedPasskey, $providedPasskey)) {
            abort(419);
        }

        // Prevent manual re-registration when the device is already active.
        if ($this->resolveActiveDevice($request) !== null) {
            $request->session()->forget([
                'device_registration_pending',
                'device_registration_passkey',
                'device_registration_bootstrap_pending',
            ]);
            return redirect()->to($landingUrl);
        }

        $deviceAction = Str::lower(trim((string) $request->input('device_action', 'register')));
        if ($deviceAction === 'recover') {
            return $this->recoverExistingDevice($request);
        }

        if (!Schema::hasTable('sucursales')) {
            throw ValidationException::withMessages([
                'sucursal_id' => 'No hay sucursales configuradas para registrar equipos.',
            ]);
        }

        $sucursalRule = Rule::exists('sucursales', 'id');
        if (Schema::hasTable('sucursales') && Schema::hasColumn('sucursales', 'activo')) {
            $sucursalRule = Rule::exists('sucursales', 'id')->where(static fn ($query) => $query->where('activo', '=', 1));
        }

        $request->validate([
            'nombre_equipo' => ['required', 'string', 'max:120'],
            'sucursal_id' => ['required', 'integer', $sucursalRule],
            'admin_password' => ['required', 'string', 'min:6', 'max:120'],
        ], [
            'admin_password.required' => 'Debes ingresar la clave de administrador para registrar el equipo.',
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);

        $this->validateAdminPassword((string) $request->input('admin_password', ''), 'admin_password');

        $nombreEquipo = trim((string) $request->input('nombre_equipo'));
        $sucursalId = (int) $request->input('sucursal_id');

        $this->ensureUniqueNamePerBranch($sucursalId, $nombreEquipo);

        $modoEquipo = trim((string) $request->input('pos_equipo_modo'));
        if (!in_array($modoEquipo, [PosEquipoRegistry::MODE_PERMANENTE, PosEquipoRegistry::MODE_INVITADO], true)) {
            $modoEquipo = PosEquipoRegistry::MODE_PERMANENTE;
        }

        $token = bin2hex(random_bytes(32));
        $request->headers->set(PosEquipoRegistry::HEADER_NAME, $token);

        $this->equipoRegistry->resolveOrCreate($request, [
            'owner_user_id' => $request->user()?->id,
            'nombre_visible' => $nombreEquipo,
            'tipo_registro' => $modoEquipo,
            'sucursal_id' => $sucursalId,
            'allow_rename' => true,
            'allow_match_by_name' => false,
        ]);

        $request->session()->put('pos_equipo_token', $token);
        $request->session()->put('pos_equipo_modo', $modoEquipo);
        $request->session()->put('pos_equipo_nombre', $nombreEquipo);

        $request->session()->put('device_registration_bootstrap_pending', true);
        $request->session()->forget([
            'device_registration_pending',
            'device_registration_passkey',
        ]);

        $redirectUrl = $this->resolvePostRegistrationRedirect($request);
        $response = $this->buildPostRegistrationResponse(
            $redirectUrl,
            'Equipo registrado',
            'Estamos terminando la vinculacion segura del equipo para abrir el sistema.'
        );
        if ($modoEquipo === PosEquipoRegistry::MODE_PERMANENTE) {
            $response->withCookie(cookie('pos_equipo_token', $token, 5256000)); // 10 years in minutes.
        } else {
            $response->withCookie(cookie()->forget('pos_equipo_token'));
        }

        return $response;
    }

    private function recoverExistingDevice(Request $request): Response|RedirectResponse
    {
        $recoveryDevices = $this->resolveRecoveryDevices($request);
        if ($recoveryDevices === []) {
            throw ValidationException::withMessages([
                'recovery_equipo_id' => 'No hay equipos disponibles para recuperar en este momento.',
            ]);
        }

        $validated = $request->validate([
            'recovery_equipo_id' => ['required', 'integer'],
            'admin_password' => ['required', 'string', 'min:6', 'max:120'],
        ], [
            'recovery_equipo_id.required' => 'Debes seleccionar el equipo que deseas recuperar.',
            'admin_password.required' => 'Debes ingresar la clave de administrador para recuperar el equipo.',
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);

        $targetEquipoId = (int) ($validated['recovery_equipo_id'] ?? 0);
        $selectedDevice = collect($recoveryDevices)
            ->first(static fn (array $device): bool => (int) ($device['id'] ?? 0) === $targetEquipoId);
        if (!is_array($selectedDevice)) {
            throw ValidationException::withMessages([
                'recovery_equipo_id' => 'El equipo seleccionado ya no esta disponible para recuperacion.',
            ]);
        }

        $this->validateAdminPassword((string) ($validated['admin_password'] ?? ''), 'admin_password');

        $recovered = $this->equipoRegistry->recoverPermanentDeviceByIdForRequest(
            $request,
            $targetEquipoId,
            $request->user()?->id
        );

        if ($recovered === null || !isset($recovered['token'], $recovered['equipo']) || !is_array($recovered['equipo'])) {
            $message = (bool) $request->attributes->get('pos_equipo_session_conflict', false)
                ? 'El equipo seleccionado esta activo en otra sesion. Cierra la sesion anterior o espera que se libere.'
                : 'No se pudo recuperar el equipo seleccionado. Verifica que siga autorizado.';

            throw ValidationException::withMessages([
                'recovery_equipo_id' => $message,
            ]);
        }

        $token = trim((string) $recovered['token']);
        $equipo = $recovered['equipo'];

        $request->session()->put('pos_equipo_token', $token);
        $request->session()->put('pos_equipo_modo', (string) (($equipo['tipo_registro'] ?? PosEquipoRegistry::MODE_PERMANENTE)));
        $request->session()->put('pos_equipo_nombre', (string) (($equipo['nombre'] ?? '')));
        $request->session()->put('device_registration_bootstrap_pending', true);
        $request->session()->forget([
            'device_registration_pending',
            'device_registration_passkey',
        ]);

        $redirectUrl = $this->resolvePostRegistrationRedirect($request);
        $response = $this->buildPostRegistrationResponse(
            $redirectUrl,
            'Equipo recuperado',
            'Estamos reconectando este dispositivo con el equipo seleccionado para entrar al sistema.'
        );

        return $response->withCookie(cookie('pos_equipo_token', $token, 5256000));
    }

    /**
     * @return array<int, array{id:int,label:string}>
     */
    private function resolveBranchOptions(): array
    {
        if (!Schema::hasTable('sucursales')) {
            return [];
        }

        $query = DB::table('sucursales')
            ->select(['id', 'codigo', 'nombre']);

        if (Schema::hasColumn('sucursales', 'activo')) {
            $query->where('activo', '=', 1);
        }

        return $query
            ->orderBy('nombre')
            ->get()
            ->map(static function (object $row): array {
                $codigo = trim((string) ($row->codigo ?? ''));
                $nombre = trim((string) ($row->nombre ?? ''));
                $label = trim(($codigo !== '' ? $codigo . ' | ' : '') . $nombre, ' |');
                return [
                    'id' => (int) $row->id,
                    'label' => $label !== '' ? $label : ('Sucursal #' . (int) $row->id),
                ];
            })
            ->values()
            ->all();
    }

    private function resolveDefaultBranchId(Request $request): ?int
    {
        $old = (int) $request->old('sucursal_id', 0);
        if ($old > 0) {
            return $old;
        }

        $user = $request->user();
        $fallback = $user && isset($user->sucursal_id) ? (int) $user->sucursal_id : 0;
        return $fallback > 0 ? $fallback : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveRecoveryDevices(Request $request): array
    {
        return $this->equipoRegistry
            ->listRecoverablePermanentDevices($request->user()?->id)
            ->all();
    }

    private function ensureUniqueNamePerBranch(int $branchId, string $displayName): void
    {
        if ($branchId <= 0 || !Schema::hasTable('pos_equipos')) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        if (!isset($columns['sucursal_id'])) {
            return;
        }

        $needle = Str::lower(trim($displayName));
        if ($needle === '') {
            return;
        }

        $query = DB::table('pos_equipos')
            ->where('sucursal_id', '=', $branchId);

        if (isset($columns['eliminado_en'])) {
            $query->whereNull('eliminado_en');
        }

        $query->where(static function ($builder) use ($columns, $needle): void {
            if (isset($columns['nombre_visible'])) {
                $builder->whereRaw('LOWER(TRIM(COALESCE(nombre_visible, ""))) = ?', [$needle]);
                if (isset($columns['nombre'])) {
                    $builder->orWhereRaw('LOWER(TRIM(COALESCE(nombre, ""))) = ?', [$needle]);
                }
                return;
            }

            $builder->whereRaw('LOWER(TRIM(COALESCE(nombre, ""))) = ?', [$needle]);
        });

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'nombre_equipo' => 'Ya existe un equipo con ese nombre en la sucursal seleccionada.',
            ]);
        }
    }

    private function validateAdminPassword(string $plainPassword, string $field = 'admin_password'): void
    {
        $adminUser = $this->adminCredentialResolver->resolveAdminUserByPassword($plainPassword);
        if ($adminUser !== null) {
            return;
        }

        throw ValidationException::withMessages([
            $field => 'La clave de administrador no es valida.',
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveActiveDevice(Request $request): ?array
    {
        $token = trim((string) $this->equipoRegistry->extractToken($request));
        if ($token === '') {
            return null;
        }

        $request->headers->set(PosEquipoRegistry::HEADER_NAME, $token);
        $equipo = $this->equipoRegistry->resolve($request);

        if ($equipo === null || ($equipo['activo'] ?? false) !== true) {
            return null;
        }

        return $equipo;
    }

    private function resolvePostRegistrationRedirect(Request $request): string
    {
        $fallback = $this->userAccess->resolveLandingUrlForUser($request->user());
        $intended = trim((string) $request->session()->pull('url.intended', ''));
        if ($intended === '') {
            return $fallback;
        }

        $intendedHost = trim((string) parse_url($intended, PHP_URL_HOST));
        $currentHost = trim((string) $request->getHost());
        if ($intendedHost !== '' && $currentHost !== '' && !hash_equals(Str::lower($intendedHost), Str::lower($currentHost))) {
            return $fallback;
        }

        $path = '/' . ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
        if (in_array($path, ['/login', '/logout', '/registro-equipo'], true)) {
            return $fallback;
        }

        return $intended;
    }

    private function buildPostRegistrationResponse(
        string $redirectUrl,
        string $title,
        string $message
    ): Response {
        return response()->view('auth.device-registration-complete', [
            'redirectUrl' => $redirectUrl,
            'redirectTitle' => $title,
            'redirectMessage' => $message,
        ]);
    }
}
