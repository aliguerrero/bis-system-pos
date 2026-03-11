<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeviceRegistrationController extends Controller
{
    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
    ) {}

    /**
     * Show forced registration view for the current device.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $token = $request->cookie('pos_equipo_token') ?? $request->session()->get('pos_equipo_token');
        if (!empty($token)) {
            $request->headers->set(PosEquipoRegistry::HEADER_NAME, $token);
            $equipo = $this->equipoRegistry->resolve($request);

            if ($equipo !== null && ($equipo['activo'] ?? false) === true) {
                $request->session()->forget([
                    'device_registration_pending',
                    'device_registration_passkey',
                ]);
                return redirect()->route('dashboard');
            }
        }

        if (! (bool) $request->session()->get('device_registration_pending', false)) {
            return redirect()->route('dashboard');
        }

        if (! $request->session()->has('device_registration_passkey')) {
            $request->session()->put('device_registration_passkey', Str::random(48));
        }

        return view('auth.registrar-equipo', [
            'registrationPasskey' => (string) $request->session()->get('device_registration_passkey'),
            'branches' => $this->resolveBranchOptions(),
            'defaultBranchId' => $this->resolveDefaultBranchId($request),
        ]);
    }

    /**
     * Register a device only when it is not already active.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! (bool) $request->session()->get('device_registration_pending', false)) {
            return redirect()->route('dashboard');
        }

        $expectedPasskey = trim((string) $request->session()->get('device_registration_passkey', ''));
        $providedPasskey = trim((string) $request->input('_registration_key', ''));
        if ($expectedPasskey === '' || $providedPasskey === '' || ! hash_equals($expectedPasskey, $providedPasskey)) {
            abort(419);
        }

        // Prevent manual re-registration when the device is already active.
        $existingToken = trim((string) ($request->cookie('pos_equipo_token') ?? $request->session()->get('pos_equipo_token') ?? ''));
        if ($existingToken !== '') {
            $request->headers->set(PosEquipoRegistry::HEADER_NAME, $existingToken);
            $existing = $this->equipoRegistry->resolve($request);
            if ($existing !== null && ($existing['activo'] ?? false) === true) {
                $request->session()->forget([
                    'device_registration_pending',
                    'device_registration_passkey',
                ]);
                return redirect()->route('dashboard');
            }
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
        ]);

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

        $redirect = redirect()->intended(route('dashboard'));
        if ($modoEquipo === PosEquipoRegistry::MODE_PERMANENTE) {
            $redirect->withCookie(cookie('pos_equipo_token', $token, 5256000)); // 10 years in minutes.
        }

        $request->session()->forget([
            'device_registration_pending',
            'device_registration_passkey',
        ]);

        return $redirect;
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
}
