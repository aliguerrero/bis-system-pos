<?php

namespace App\Http\Controllers\Seguridad;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntentoAccesoController extends Controller
{
    public function index(): View
    {
        return view('seguridad.intentos-acceso.index');
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'results' => [
                ['value' => '', 'label' => 'Todos los resultados'],
                ['value' => 'failed', 'label' => 'Fallidos'],
                ['value' => 'success', 'label' => 'Exitosos'],
                ['value' => 'unknown', 'label' => 'Sin clasificar'],
            ],
            'user_statuses' => [
                ['value' => '', 'label' => 'Todos los estados'],
                ['value' => 'active', 'label' => 'Activo'],
                ['value' => 'inactive', 'label' => 'Inactivo'],
                ['value' => 'locked', 'label' => 'Bloqueado'],
            ],
            'periods' => [
                ['value' => '24h', 'label' => '24 horas'],
                ['value' => '7d', 'label' => '7 dias'],
                ['value' => '30d', 'label' => '30 dias'],
                ['value' => '90d', 'label' => '90 dias'],
                ['value' => 'all', 'label' => 'Todo el historial'],
            ],
            'sucursales' => $this->branchOptions(),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! Schema::hasTable('login_throttle')) {
            return response()->json($this->emptyListPayload($request, false));
        }

        $filters = $this->filtersFromRequest($request);
        $perPage = max(5, min(50, (int) $request->integer('per_page', 12)));
        $query = $this->filteredQuery($filters)
            ->select($this->selectColumns())
            ->orderByDesc('lt.id');

        $paginator = $query->paginate($perPage)->withQueryString();
        $rows = collect($paginator->items())
            ->map(fn (object $row): array => $this->mapAttemptRow($row))
            ->values()
            ->all();

        return response()->json([
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => $filters,
            'summary' => $this->summary($filters),
            'meta' => [
                'available' => true,
            ],
        ]);
    }

    public function show(int $intento): JsonResponse
    {
        if (! Schema::hasTable('login_throttle')) {
            return response()->json([
                'ok' => false,
                'message' => 'La bitacora de intentos de acceso no esta disponible.',
            ], 404);
        }

        $row = $this->findAttempt($intento);
        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El intento de acceso solicitado no existe.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => array_merge($row, [
                'same_user_attempts' => $this->sameUserAttempts((int) $row['id'], $row['user_id']),
                'same_ip_attempts' => $this->sameIpAttempts((int) $row['id'], (string) ($row['ip'] ?? '')),
                'audit' => $this->recentAudit($row['user_id']),
            ]),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filtersFromRequest($request);
        $filename = 'seguridad-intentos-acceso-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Resultado',
                'Usuario',
                'Username',
                'Correo',
                'Estado usuario',
                'Intentos fallidos',
                'Sucursal',
                'IP',
                'Dispositivo',
                'Fecha',
            ]);

            if (! Schema::hasTable('login_throttle')) {
                fclose($handle);
                return;
            }

            $this->filteredQuery($filters)
                ->select($this->selectColumns())
                ->orderByDesc('lt.id')
                ->cursor()
                ->each(function (object $row) use ($handle): void {
                    $item = $this->mapAttemptRow($row);
                    fputcsv($handle, [
                        $item['id'],
                        $item['result_label'],
                        $item['user_label'],
                        $item['username'],
                        $item['email'],
                        $item['user_status_label'],
                        $item['failed_attempts'],
                        $item['branch_label'],
                        $item['ip'],
                        $item['user_agent_full'],
                        $item['created_at_label'],
                    ]);
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(array $filters): Builder
    {
        $query = DB::table('login_throttle as lt');

        if ($this->hasUsersTable()) {
            $query->leftJoin('users as u', 'u.id', '=', 'lt.user_id');
            if ($this->hasBranchesTable()) {
                $query->leftJoin('sucursales as s', 's.id', '=', 'u.sucursal_id');
            }
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                if (Schema::hasColumn('login_throttle', 'ip')) {
                    $builder->orWhere('lt.ip', 'like', '%' . $search . '%');
                }

                if (Schema::hasColumn('login_throttle', 'user_agent')) {
                    $builder->orWhere('lt.user_agent', 'like', '%' . $search . '%');
                }

                if ($this->hasUsersTable()) {
                    foreach (['username', 'email', 'first_name', 'last_name'] as $column) {
                        if (Schema::hasColumn('users', $column)) {
                            $builder->orWhere('u.' . $column, 'like', '%' . $search . '%');
                        }
                    }
                }

                if ($this->hasBranchesTable()) {
                    foreach (['codigo', 'nombre'] as $column) {
                        if (Schema::hasColumn('sucursales', $column)) {
                            $builder->orWhere('s.' . $column, 'like', '%' . $search . '%');
                        }
                    }
                }
            });
        }

        $result = (string) ($filters['result'] ?? '');
        if ($result !== '' && Schema::hasColumn('login_throttle', 'success')) {
            if ($result === 'success') {
                $query->where('lt.success', '=', 1);
            } elseif ($result === 'failed') {
                $query->where('lt.success', '=', 0);
            } elseif ($result === 'unknown') {
                $query->whereNull('lt.success');
            }
        }

        $userStatus = (string) ($filters['user_status'] ?? '');
        if ($userStatus !== '' && $this->hasUsersTable() && Schema::hasColumn('users', 'status')) {
            $query->where('u.status', '=', $userStatus);
        }

        $branchId = (int) ($filters['sucursal_id'] ?? 0);
        if ($branchId > 0 && $this->hasBranchesTable()) {
            $query->where('u.sucursal_id', '=', $branchId);
        }

        $cutoff = $this->periodCutoff((string) ($filters['period'] ?? '30d'));
        if ($cutoff !== null && Schema::hasColumn('login_throttle', 'created_at')) {
            $query->where('lt.created_at', '>=', $cutoff);
        }

        return $query;
    }

    /**
     * @return array<int, string>
     */
    private function selectColumns(): array
    {
        $select = ['lt.id'];

        foreach (['user_id', 'success', 'ip', 'user_agent', 'created_at'] as $column) {
            if (Schema::hasColumn('login_throttle', $column)) {
                $select[] = 'lt.' . $column;
            }
        }

        if ($this->hasUsersTable()) {
            foreach ([
                'id',
                'username',
                'email',
                'first_name',
                'last_name',
                'status',
                'failed_attempts',
                'locked_until',
                'last_login',
                'sucursal_id',
            ] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $select[] = 'u.' . $column . ' as user_' . $column;
                }
            }
        }

        if ($this->hasBranchesTable()) {
            foreach (['codigo', 'nombre', 'activo'] as $column) {
                if (Schema::hasColumn('sucursales', $column)) {
                    $select[] = 's.' . $column . ' as sucursal_' . $column;
                }
            }
        }

        return $select;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapAttemptRow(object $row): array
    {
        $userId = isset($row->user_id) && $row->user_id !== null ? (int) $row->user_id : null;
        $userStatus = $this->normalizeUserStatus((string) ($row->user_status ?? ''));
        $displayName = $this->displayName($row);
        $success = isset($row->success) ? (bool) $row->success : null;
        $failedAttempts = isset($row->user_failed_attempts) ? (int) $row->user_failed_attempts : 0;

        return [
            'id' => (int) $row->id,
            'user_id' => $userId,
            'user_label' => $displayName !== '' ? $displayName : 'Usuario no asociado',
            'username' => trim((string) ($row->user_username ?? '')),
            'email' => trim((string) ($row->user_email ?? '')),
            'inicial' => $this->initialForAttempt($displayName, (string) ($row->user_username ?? '')),
            'result' => $success,
            'result_label' => $this->resultLabel($success),
            'result_badge' => $this->resultBadge($success),
            'ip' => trim((string) ($row->ip ?? '')) ?: 'Sin IP',
            'user_agent_short' => Str::limit(trim((string) ($row->user_agent ?? '')), 120, '...'),
            'user_agent_full' => trim((string) ($row->user_agent ?? '')),
            'created_at' => isset($row->created_at) ? (string) $row->created_at : null,
            'created_at_label' => $this->formatDateTime($row->created_at ?? null) ?? 'Sin fecha',
            'user_status' => $userStatus,
            'user_status_label' => $this->userStatusLabel($userStatus),
            'user_status_badge' => $this->userStatusBadge($userStatus),
            'failed_attempts' => $failedAttempts,
            'locked_until' => isset($row->user_locked_until) && $row->user_locked_until !== null ? (string) $row->user_locked_until : null,
            'locked_until_label' => $this->formatDateTime($row->user_locked_until ?? null),
            'last_login_label' => $this->formatDateTime($row->user_last_login ?? null) ?? 'Sin acceso',
            'branch_label' => $this->branchLabel($row),
            'branch_active' => isset($row->sucursal_activo) ? (bool) $row->sucursal_activo : null,
            'can_unlock_user' => $userId !== null && $userId > 0 && ($userStatus === 'locked' || $failedAttempts > 0),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function summary(array $filters): array
    {
        if (! Schema::hasTable('login_throttle')) {
            return [
                'total' => 0,
                'failed' => 0,
                'success' => 0,
                'unique_ips' => 0,
                'affected_users' => 0,
                'locked_users' => 0,
            ];
        }

        $base = $this->filteredQuery($filters);
        $total = (clone $base)->count('lt.id');
        $failed = Schema::hasColumn('login_throttle', 'success')
            ? (clone $base)->where('lt.success', '=', 0)->count('lt.id')
            : 0;
        $success = Schema::hasColumn('login_throttle', 'success')
            ? (clone $base)->where('lt.success', '=', 1)->count('lt.id')
            : 0;
        $uniqueIps = Schema::hasColumn('login_throttle', 'ip')
            ? (clone $base)->whereNotNull('lt.ip')->distinct()->count('lt.ip')
            : 0;
        $affectedUsers = Schema::hasColumn('login_throttle', 'user_id')
            ? (clone $base)->whereNotNull('lt.user_id')->distinct()->count('lt.user_id')
            : 0;
        $lockedUsers = $this->hasUsersTable() && Schema::hasColumn('users', 'status')
            ? (clone $base)->where('u.status', '=', 'locked')->whereNotNull('lt.user_id')->distinct()->count('u.id')
            : 0;

        return [
            'total' => (int) $total,
            'failed' => (int) $failed,
            'success' => (int) $success,
            'unique_ips' => (int) $uniqueIps,
            'affected_users' => (int) $affectedUsers,
            'locked_users' => (int) $lockedUsers,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function branchOptions(): array
    {
        if (! $this->hasBranchesTable()) {
            return [];
        }

        return DB::table('sucursales')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'activo'])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'label' => trim((string) ($row->codigo ?? '')) !== ''
                    ? trim((string) $row->codigo) . ' - ' . trim((string) ($row->nombre ?? ''))
                    : trim((string) ($row->nombre ?? '')),
                'activo' => isset($row->activo) ? (bool) $row->activo : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findAttempt(int $attemptId): ?array
    {
        if ($attemptId <= 0 || ! Schema::hasTable('login_throttle')) {
            return null;
        }

        $row = $this->filteredQuery([
            'q' => '',
            'result' => '',
            'user_status' => '',
            'sucursal_id' => 0,
            'period' => 'all',
        ])
            ->where('lt.id', '=', $attemptId)
            ->select($this->selectColumns())
            ->first();

        return $row ? $this->mapAttemptRow($row) : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sameUserAttempts(int $attemptId, ?int $userId): array
    {
        if ($userId === null || $userId <= 0 || ! Schema::hasTable('login_throttle') || ! Schema::hasColumn('login_throttle', 'user_id')) {
            return [];
        }

        $select = ['id'];
        foreach (['success', 'ip', 'user_agent', 'created_at'] as $column) {
            if (Schema::hasColumn('login_throttle', $column)) {
                $select[] = $column;
            }
        }

        return DB::table('login_throttle')
            ->where('user_id', '=', $userId)
            ->where('id', '<>', $attemptId)
            ->orderByDesc('id')
            ->limit(8)
            ->get($select)
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'result_label' => $this->resultLabel(isset($row->success) ? (bool) $row->success : null),
                'result_badge' => $this->resultBadge(isset($row->success) ? (bool) $row->success : null),
                'ip' => trim((string) ($row->ip ?? '')) ?: 'Sin IP',
                'user_agent' => Str::limit(trim((string) ($row->user_agent ?? '')), 120, '...'),
                'created_at_label' => $this->formatDateTime($row->created_at ?? null) ?? 'Sin fecha',
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sameIpAttempts(int $attemptId, string $ip): array
    {
        $address = trim($ip);
        if ($address === '' || $address === 'Sin IP' || ! Schema::hasTable('login_throttle') || ! Schema::hasColumn('login_throttle', 'ip')) {
            return [];
        }

        $query = DB::table('login_throttle as lt')
            ->where('lt.ip', '=', $address)
            ->where('lt.id', '<>', $attemptId)
            ->orderByDesc('lt.id')
            ->limit(8);

        if ($this->hasUsersTable()) {
            $query->leftJoin('users as u', 'u.id', '=', 'lt.user_id');
        }

        $select = ['lt.id'];
        foreach (['success', 'ip', 'user_agent', 'created_at'] as $column) {
            if (Schema::hasColumn('login_throttle', $column)) {
                $select[] = 'lt.' . $column;
            }
        }
        if ($this->hasUsersTable() && Schema::hasColumn('users', 'username')) {
            $select[] = 'u.username as username';
        }

        return $query
            ->get($select)
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'username' => trim((string) ($row->username ?? '')) ?: 'Sin usuario',
                'result_label' => $this->resultLabel(isset($row->success) ? (bool) $row->success : null),
                'result_badge' => $this->resultBadge(isset($row->success) ? (bool) $row->success : null),
                'user_agent' => Str::limit(trim((string) ($row->user_agent ?? '')), 120, '...'),
                'created_at_label' => $this->formatDateTime($row->created_at ?? null) ?? 'Sin fecha',
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentAudit(?int $userId): array
    {
        if ($userId === null || $userId <= 0 || ! Schema::hasTable('audit_log') || ! Schema::hasColumn('audit_log', 'usuario_id')) {
            return [];
        }

        $select = ['id', 'tabla', 'registro_id', 'accion', 'created_at'];
        foreach (['detalles', 'ip'] as $column) {
            if (Schema::hasColumn('audit_log', $column)) {
                $select[] = $column;
            }
        }

        return DB::table('audit_log')
            ->where('usuario_id', '=', $userId)
            ->orderByDesc('id')
            ->limit(8)
            ->get($select)
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'accion' => trim((string) ($row->accion ?? '')) ?: 'Auditoria',
                'tabla' => trim((string) ($row->tabla ?? '')) ?: 'sistema',
                'registro_id' => $row->registro_id !== null ? (int) $row->registro_id : null,
                'detalles' => trim((string) ($row->detalles ?? '')),
                'ip' => trim((string) ($row->ip ?? '')),
                'created_at_label' => $this->formatDateTime($row->created_at ?? null) ?? 'Sin fecha',
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function filtersFromRequest(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'result' => $this->normalizeResultFilter((string) $request->query('result', '')),
            'user_status' => $this->normalizeUserStatus((string) $request->query('user_status', '')),
            'sucursal_id' => max(0, (int) $request->integer('sucursal_id')),
            'period' => $this->normalizePeriod((string) $request->query('period', '30d')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyListPayload(Request $request, bool $available): array
    {
        $perPage = max(5, min(50, (int) $request->integer('per_page', 12)));

        return [
            'rows' => [],
            'pagination' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
            ],
            'filters' => $this->filtersFromRequest($request),
            'summary' => [
                'total' => 0,
                'failed' => 0,
                'success' => 0,
                'unique_ips' => 0,
                'affected_users' => 0,
                'locked_users' => 0,
            ],
            'meta' => [
                'available' => $available,
            ],
        ];
    }

    private function normalizeResultFilter(string $value): string
    {
        $normalized = Str::lower(trim($value));

        return in_array($normalized, ['success', 'failed', 'unknown'], true) ? $normalized : '';
    }

    private function normalizeUserStatus(string $value): string
    {
        $normalized = Str::lower(trim($value));

        return in_array($normalized, ['active', 'inactive', 'locked'], true) ? $normalized : '';
    }

    private function normalizePeriod(string $value): string
    {
        $normalized = Str::lower(trim($value));

        return in_array($normalized, ['24h', '7d', '30d', '90d', 'all'], true) ? $normalized : '30d';
    }

    private function periodCutoff(string $period): ?\DateTimeInterface
    {
        return match ($period) {
            '24h' => now()->subDay(),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            default => null,
        };
    }

    private function resultLabel(?bool $success): string
    {
        if ($success === true) {
            return 'Exitoso';
        }

        if ($success === false) {
            return 'Fallido';
        }

        return 'Registrado';
    }

    private function resultBadge(?bool $success): string
    {
        if ($success === true) {
            return 'is-success';
        }

        if ($success === false) {
            return 'is-danger';
        }

        return 'is-warning';
    }

    private function userStatusLabel(string $status): string
    {
        return match ($status) {
            'active' => 'Activo',
            'inactive' => 'Inactivo',
            'locked' => 'Bloqueado',
            default => 'No vinculado',
        };
    }

    private function userStatusBadge(string $status): string
    {
        return match ($status) {
            'active' => 'is-success',
            'locked' => 'is-warning',
            'inactive' => 'is-danger',
            default => 'is-warning',
        };
    }

    private function displayName(object $row): string
    {
        $first = trim((string) ($row->user_first_name ?? ''));
        $last = trim((string) ($row->user_last_name ?? ''));
        $full = trim($first . ' ' . $last);

        if ($full !== '') {
            return $full;
        }

        return trim((string) ($row->user_username ?? ''));
    }

    private function initialForAttempt(string $name, string $username): string
    {
        $source = trim($name) !== '' ? $name : trim($username);
        if ($source === '') {
            return 'A';
        }

        return Str::upper(Str::substr($source, 0, 1));
    }

    private function branchLabel(object $row): string
    {
        $code = trim((string) ($row->sucursal_codigo ?? ''));
        $name = trim((string) ($row->sucursal_nombre ?? ''));
        if ($code !== '' && $name !== '') {
            return $code . ' - ' . $name;
        }

        return $name !== '' ? $name : 'Sin sucursal';
    }

    private function formatDateTime(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $timestamp = strtotime((string) $value);
        if ($timestamp === false) {
            return null;
        }

        return date('d/m/Y H:i', $timestamp);
    }

    private function hasUsersTable(): bool
    {
        return Schema::hasTable('users')
            && Schema::hasColumn('login_throttle', 'user_id')
            && Schema::hasColumn('users', 'id');
    }

    private function hasBranchesTable(): bool
    {
        return $this->hasUsersTable()
            && Schema::hasTable('sucursales')
            && Schema::hasColumn('users', 'sucursal_id')
            && Schema::hasColumn('sucursales', 'id');
    }
}
