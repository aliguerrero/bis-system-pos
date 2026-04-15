<?php

namespace App\Support;

use App\Models\PosAdminRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PosAdminApprovalService
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CONSUMED = 'consumed';
    public const STATUS_CANCELLED = 'cancelled';

    public const ACTION_PAYMENT_MODE_CREDIT = 'payment_mode_credit';
    public const ACTION_CREDIT_ACCOUNT_LOAD = 'credit_account_load';
    public const ACTION_CASH_OPEN = 'cash_open';
    public const ACTION_REMOTE_SCANNER_ACCESS = 'remote_scanner_access';
    public const ACTION_SALE_META_ACCESS = 'sale_meta_access';
    public const ACTION_RATES_AUTO_UPDATE = 'rates_auto_update';
    public const ACTION_DRAFT_DELETE = 'draft_delete';
    public const ACTION_DRAFT_TRANSFER = 'draft_transfer';
    public const ACTION_CUSTOMER_EDIT = 'customer_edit';
    public const ACTION_QUICK_PRODUCT = 'quick_product';
    public const ACTION_QUICK_STOCK = 'quick_stock';

    /**
     * @var array<string, array{title:string, ttl:int}>
     */
    private const ACTIONS = [
        self::ACTION_PAYMENT_MODE_CREDIT => ['title' => 'Venta a credito', 'ttl' => 2],
        self::ACTION_CREDIT_ACCOUNT_LOAD => ['title' => 'Cargar cuenta a credito', 'ttl' => 2],
        self::ACTION_CASH_OPEN => ['title' => 'Abrir caja', 'ttl' => 2],
        self::ACTION_REMOTE_SCANNER_ACCESS => ['title' => 'Enlazar escaner remoto', 'ttl' => 10],
        self::ACTION_SALE_META_ACCESS => ['title' => 'Datos de venta', 'ttl' => 5],
        self::ACTION_RATES_AUTO_UPDATE => ['title' => 'Actualizar tasas automaticas', 'ttl' => 2],
        self::ACTION_DRAFT_DELETE => ['title' => 'Eliminar borrador', 'ttl' => 2],
        self::ACTION_DRAFT_TRANSFER => ['title' => 'Transferir borrador', 'ttl' => 2],
        self::ACTION_CUSTOMER_EDIT => ['title' => 'Editar cliente', 'ttl' => 2],
        self::ACTION_QUICK_PRODUCT => ['title' => 'Producto rapido', 'ttl' => 2],
        self::ACTION_QUICK_STOCK => ['title' => 'Stock rapido', 'ttl' => 2],
    ];

    public function __construct(
        private readonly AdminCredentialResolver $adminCredentialResolver,
        private readonly UserAccessService $userAccess
    ) {
    }

    public function storageAvailable(): bool
    {
        return Schema::hasTable('pos_admin_requests');
    }

    /**
     * @return array<int, string>
     */
    public function supportedActions(): array
    {
        return array_keys(self::ACTIONS);
    }

    public function isActionSupported(string $actionKey): bool
    {
        return array_key_exists($this->normalizeActionKey($actionKey), self::ACTIONS);
    }

    public function normalizeActionKey(string $actionKey): string
    {
        return Str::lower(trim($actionKey));
    }

    public function resolveAdminUserIdByPassword(string $plainPassword): ?int
    {
        $resolved = $this->adminCredentialResolver->resolveAdminUserByPassword($plainPassword);

        return isset($resolved['id']) && (int) $resolved['id'] > 0
            ? (int) $resolved['id']
            : null;
    }

    public function userCanApprove(object|int|null $user): bool
    {
        return $this->userAccess->hasAnyRole(
            $this->userAccess->resolveRoleNamesForUser($user),
            ['admin']
        );
    }

    public function expireStaleRequests(): int
    {
        if (!$this->storageAvailable()) {
            return 0;
        }

        return DB::table('pos_admin_requests')
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => self::STATUS_EXPIRED,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createOrReuse(array $payload): PosAdminRequest
    {
        $this->expireStaleRequests();

        $actionKey = $this->normalizeActionKey((string) ($payload['action_key'] ?? ''));
        if (!$this->isActionSupported($actionKey)) {
            throw new \InvalidArgumentException('Unsupported POS admin approval action.');
        }

        $requesterUserId = isset($payload['requester_user_id']) ? (int) $payload['requester_user_id'] : null;
        $requesterEquipoId = isset($payload['requester_equipo_id']) ? (int) $payload['requester_equipo_id'] : null;
        $contextKey = $this->normalizeNullableString($payload['context_key'] ?? null);
        $payloadJson = is_array($payload['payload_json'] ?? null) ? $payload['payload_json'] : [];
        $payloadHash = $this->buildPayloadHash($payloadJson);

        $existing = PosAdminRequest::query()
            ->where('action_key', '=', $actionKey)
            ->where('status', '=', self::STATUS_PENDING)
            ->where('requester_user_id', '=', $requesterUserId)
            ->where('requester_equipo_id', '=', $requesterEquipoId)
            ->where('payload_hash', '=', $payloadHash)
            ->when($contextKey !== null, static fn ($query) => $query->where('context_key', '=', $contextKey))
            ->orderByDesc('id')
            ->first();

        if ($existing instanceof PosAdminRequest) {
            return $existing;
        }

        $definition = self::ACTIONS[$actionKey];

        return PosAdminRequest::query()->create([
            'action_key' => $actionKey,
            'status' => self::STATUS_PENDING,
            'requester_user_id' => $requesterUserId,
            'requester_equipo_id' => $requesterEquipoId,
            'requester_sucursal_id' => isset($payload['requester_sucursal_id']) ? (int) $payload['requester_sucursal_id'] : null,
            'target_type' => $this->normalizeNullableString($payload['target_type'] ?? null),
            'target_id' => isset($payload['target_id']) && (int) $payload['target_id'] > 0 ? (int) $payload['target_id'] : null,
            'context_key' => $contextKey,
            'title' => $this->normalizeNullableString($payload['title'] ?? null) ?? $definition['title'],
            'summary' => $this->normalizeNullableString($payload['summary'] ?? null),
            'payload_hash' => $payloadHash,
            'payload_json' => $payloadJson,
            'expires_at' => Carbon::now()->addMinutes((int) $definition['ttl']),
            'approved_at' => null,
            'approved_by_user_id' => null,
            'rejected_at' => null,
            'rejected_by_user_id' => null,
            'decision_note' => null,
            'consumed_at' => null,
        ]);
    }

    public function findForRequester(int $requestId, int $requesterUserId): ?PosAdminRequest
    {
        $this->expireStaleRequests();

        if (!$this->storageAvailable() || $requestId <= 0 || $requesterUserId <= 0) {
            return null;
        }

        return PosAdminRequest::query()
            ->where('id', '=', $requestId)
            ->where('requester_user_id', '=', $requesterUserId)
            ->first();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForDashboard(int $limit = 40): array
    {
        $this->expireStaleRequests();

        if (!$this->storageAvailable()) {
            return [];
        }

        $limit = max(1, min(120, $limit));
        $rows = PosAdminRequest::query()
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return $rows->map(fn (PosAdminRequest $row): array => $this->formatDashboardRow($row))->values()->all();
    }

    public function approve(int $requestId, int $approvedByUserId, ?string $note = null): ?PosAdminRequest
    {
        $this->expireStaleRequests();

        if (!$this->storageAvailable() || $requestId <= 0 || $approvedByUserId <= 0) {
            return null;
        }

        $request = PosAdminRequest::query()
            ->where('id', '=', $requestId)
            ->where('status', '=', self::STATUS_PENDING)
            ->first();

        if (!$request instanceof PosAdminRequest) {
            return null;
        }

        $request->status = self::STATUS_APPROVED;
        $request->approved_at = now();
        $request->approved_by_user_id = $approvedByUserId;
        $request->decision_note = $this->normalizeNullableString($note);
        if ($request->action_key === self::ACTION_REMOTE_SCANNER_ACCESS) {
            $request->expires_at = now()->addMinutes((int) (self::ACTIONS[self::ACTION_REMOTE_SCANNER_ACCESS]['ttl'] ?? 10));
        }
        $request->save();

        return $request->fresh();
    }

    public function reject(int $requestId, int $rejectedByUserId, ?string $note = null): ?PosAdminRequest
    {
        $this->expireStaleRequests();

        if (!$this->storageAvailable() || $requestId <= 0 || $rejectedByUserId <= 0) {
            return null;
        }

        $request = PosAdminRequest::query()
            ->where('id', '=', $requestId)
            ->where('status', '=', self::STATUS_PENDING)
            ->first();

        if (!$request instanceof PosAdminRequest) {
            return null;
        }

        $request->status = self::STATUS_REJECTED;
        $request->rejected_at = now();
        $request->rejected_by_user_id = $rejectedByUserId;
        $request->decision_note = $this->normalizeNullableString($note);
        $request->save();

        return $request->fresh();
    }

    public function cancelForRequester(int $requestId, int $requesterUserId): ?PosAdminRequest
    {
        $this->expireStaleRequests();

        if (!$this->storageAvailable() || $requestId <= 0 || $requesterUserId <= 0) {
            return null;
        }

        $request = PosAdminRequest::query()
            ->where('id', '=', $requestId)
            ->where('requester_user_id', '=', $requesterUserId)
            ->where('status', '=', self::STATUS_PENDING)
            ->first();

        if (!$request instanceof PosAdminRequest) {
            return null;
        }

        $request->status = self::STATUS_CANCELLED;
        $request->save();

        return $request->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function validateApprovedRequest(
        int $requestId,
        string $actionKey,
        int $requesterUserId,
        ?int $requesterEquipoId,
        array $payload,
        ?string $contextKey = null
    ): ?PosAdminRequest {
        $this->expireStaleRequests();

        if (!$this->storageAvailable() || $requestId <= 0 || $requesterUserId <= 0) {
            return null;
        }

        $actionKey = $this->normalizeActionKey($actionKey);
        $request = PosAdminRequest::query()
            ->where('id', '=', $requestId)
            ->where('action_key', '=', $actionKey)
            ->where('status', '=', self::STATUS_APPROVED)
            ->where('requester_user_id', '=', $requesterUserId)
            ->first();

        if (!$request instanceof PosAdminRequest) {
            return null;
        }

        if ($requesterEquipoId !== null && (int) ($request->requester_equipo_id ?? 0) !== $requesterEquipoId) {
            return null;
        }

        $normalizedContextKey = $this->normalizeNullableString($contextKey);
        if ($normalizedContextKey !== null && $normalizedContextKey !== $this->normalizeNullableString($request->context_key)) {
            return null;
        }

        if ($request->payload_hash !== $this->buildPayloadHash($payload)) {
            return null;
        }

        if ($request->action_key !== self::ACTION_REMOTE_SCANNER_ACCESS && $request->consumed_at !== null) {
            return null;
        }

        if ($request->expires_at !== null && $request->expires_at->lte(now())) {
            return null;
        }

        return $request;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function findLatestApprovedRequest(
        string $actionKey,
        int $requesterUserId,
        ?int $requesterEquipoId,
        array $payload,
        ?string $contextKey = null
    ): ?PosAdminRequest {
        $this->expireStaleRequests();

        if (!$this->storageAvailable() || $requesterUserId <= 0) {
            return null;
        }

        $actionKey = $this->normalizeActionKey($actionKey);
        $query = PosAdminRequest::query()
            ->where('action_key', '=', $actionKey)
            ->where('status', '=', self::STATUS_APPROVED)
            ->where('requester_user_id', '=', $requesterUserId)
            ->where('payload_hash', '=', $this->buildPayloadHash($payload))
            ->orderByDesc('id');

        if ($requesterEquipoId !== null) {
            $query->where('requester_equipo_id', '=', $requesterEquipoId);
        }

        $normalizedContextKey = $this->normalizeNullableString($contextKey);
        if ($normalizedContextKey !== null) {
            $query->where('context_key', '=', $normalizedContextKey);
        }

        if ($actionKey !== self::ACTION_REMOTE_SCANNER_ACCESS) {
            $query->whereNull('consumed_at');
        }

        /** @var PosAdminRequest|null $request */
        $request = $query->first();
        if (!$request instanceof PosAdminRequest) {
            return null;
        }

        if ($request->expires_at !== null && $request->expires_at->lte(now())) {
            return null;
        }

        return $request;
    }

    public function findLatestApprovedRequestForAction(
        string $actionKey,
        int $requesterUserId,
        ?int $requesterEquipoId = null
    ): ?PosAdminRequest {
        $this->expireStaleRequests();

        if (!$this->storageAvailable() || $requesterUserId <= 0) {
            return null;
        }

        $actionKey = $this->normalizeActionKey($actionKey);
        $query = PosAdminRequest::query()
            ->where('action_key', '=', $actionKey)
            ->where('status', '=', self::STATUS_APPROVED)
            ->where('requester_user_id', '=', $requesterUserId)
            ->orderByDesc('id');

        if ($requesterEquipoId !== null) {
            $query->where('requester_equipo_id', '=', $requesterEquipoId);
        }

        if ($actionKey !== self::ACTION_REMOTE_SCANNER_ACCESS) {
            $query->whereNull('consumed_at');
        }

        /** @var PosAdminRequest|null $request */
        $request = $query->first();
        if (!$request instanceof PosAdminRequest) {
            return null;
        }

        if ($request->expires_at !== null && $request->expires_at->lte(now())) {
            return null;
        }

        return $request;
    }

    public function consumeApprovedRequest(int $requestId): ?PosAdminRequest
    {
        $this->expireStaleRequests();

        if (!$this->storageAvailable() || $requestId <= 0) {
            return null;
        }

        $request = PosAdminRequest::query()
            ->where('id', '=', $requestId)
            ->where('status', '=', self::STATUS_APPROVED)
            ->first();

        if (!$request instanceof PosAdminRequest) {
            return null;
        }

        if ($request->action_key === self::ACTION_REMOTE_SCANNER_ACCESS) {
            return $request;
        }

        $request->status = self::STATUS_CONSUMED;
        $request->consumed_at = now();
        $request->save();

        return $request->fresh();
    }

    public function hasActiveApprovedScannerAccess(int $requesterUserId, ?int $requesterEquipoId): bool
    {
        $this->expireStaleRequests();

        if (
            !$this->storageAvailable()
            || $requesterUserId <= 0
            || $requesterEquipoId === null
            || $requesterEquipoId <= 0
        ) {
            return false;
        }

        return PosAdminRequest::query()
            ->where('action_key', '=', self::ACTION_REMOTE_SCANNER_ACCESS)
            ->where('status', '=', self::STATUS_APPROVED)
            ->where('requester_user_id', '=', $requesterUserId)
            ->where('requester_equipo_id', '=', $requesterEquipoId)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->exists();
    }

    /**
     * @param  array<string, mixed>|PosAdminRequest  $row
     * @return array<string, mixed>
     */
    public function formatRow(array|PosAdminRequest $row): array
    {
        $data = $row instanceof PosAdminRequest ? $row->toArray() : $row;
        $createdAt = isset($data['created_at']) && $data['created_at'] !== null ? Carbon::parse((string) $data['created_at']) : null;
        $expiresAt = isset($data['expires_at']) && $data['expires_at'] !== null ? Carbon::parse((string) $data['expires_at']) : null;
        $approvedAt = isset($data['approved_at']) && $data['approved_at'] !== null ? Carbon::parse((string) $data['approved_at']) : null;
        $rejectedAt = isset($data['rejected_at']) && $data['rejected_at'] !== null ? Carbon::parse((string) $data['rejected_at']) : null;
        $consumedAt = isset($data['consumed_at']) && $data['consumed_at'] !== null ? Carbon::parse((string) $data['consumed_at']) : null;
        $payloadJson = $data['payload_json'] ?? [];
        if (!is_array($payloadJson)) {
            $decoded = json_decode((string) $payloadJson, true);
            $payloadJson = is_array($decoded) ? $decoded : [];
        }

        return [
            'id' => (int) ($data['id'] ?? 0),
            'action_key' => $this->normalizeActionKey((string) ($data['action_key'] ?? '')),
            'action_label' => self::ACTIONS[$this->normalizeActionKey((string) ($data['action_key'] ?? ''))]['title'] ?? Str::headline((string) ($data['action_key'] ?? '')),
            'status' => $this->normalizeActionKey((string) ($data['status'] ?? self::STATUS_PENDING)),
            'status_label' => $this->statusLabel((string) ($data['status'] ?? self::STATUS_PENDING)),
            'requester_user_id' => isset($data['requester_user_id']) ? (int) $data['requester_user_id'] : null,
            'requester_equipo_id' => isset($data['requester_equipo_id']) ? (int) $data['requester_equipo_id'] : null,
            'requester_sucursal_id' => isset($data['requester_sucursal_id']) ? (int) $data['requester_sucursal_id'] : null,
            'title' => $this->normalizeNullableString($data['title'] ?? null),
            'summary' => $this->normalizeNullableString($data['summary'] ?? null),
            'context_key' => $this->normalizeNullableString($data['context_key'] ?? null),
            'target_type' => $this->normalizeNullableString($data['target_type'] ?? null),
            'target_id' => isset($data['target_id']) ? (int) $data['target_id'] : null,
            'decision_note' => $this->normalizeNullableString($data['decision_note'] ?? null),
            'payload_json' => $payloadJson,
            'approved_by_user_id' => isset($data['approved_by_user_id']) ? (int) $data['approved_by_user_id'] : null,
            'created_at' => $createdAt?->format('Y-m-d H:i:s'),
            'created_at_label' => $createdAt?->format('d/m/Y h:i A'),
            'created_ago' => $createdAt?->diffForHumans(),
            'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
            'expires_at_label' => $expiresAt?->format('d/m/Y h:i A'),
            'approved_at' => $approvedAt?->format('Y-m-d H:i:s'),
            'approved_at_label' => $approvedAt?->format('d/m/Y h:i A'),
            'rejected_at' => $rejectedAt?->format('Y-m-d H:i:s'),
            'rejected_at_label' => $rejectedAt?->format('d/m/Y h:i A'),
            'consumed_at' => $consumedAt?->format('Y-m-d H:i:s'),
            'consumed_at_label' => $consumedAt?->format('d/m/Y h:i A'),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function buildPayloadHash(array $payload): string
    {
        return hash('sha256', json_encode($this->sortPayload($payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function formatDashboardRow(PosAdminRequest $row): array
    {
        $formatted = $this->formatRow($row);
        $formatted['requester_label'] = $this->resolveUserLabel((int) ($row->requester_user_id ?? 0));
        $formatted['approver_label'] = $this->resolveUserLabel((int) ($row->approved_by_user_id ?? 0));
        $formatted['equipo_label'] = $this->resolveEquipoLabel((int) ($row->requester_equipo_id ?? 0));
        $formatted['sucursal_label'] = $this->resolveSucursalLabel((int) ($row->requester_sucursal_id ?? 0));

        return $formatted;
    }

    private function resolveUserLabel(int $userId): ?string
    {
        if ($userId <= 0 || !Schema::hasTable('users')) {
            return null;
        }

        $row = DB::table('users')
            ->where('id', '=', $userId)
            ->first(['first_name', 'last_name', 'username', 'email']);

        if ($row === null) {
            return null;
        }

        $fullName = trim(((string) ($row->first_name ?? '')) . ' ' . ((string) ($row->last_name ?? '')));
        if ($fullName !== '') {
            return $fullName;
        }

        $username = trim((string) ($row->username ?? ''));
        if ($username !== '') {
            return $username;
        }

        $email = trim((string) ($row->email ?? ''));

        return $email !== '' ? $email : null;
    }

    private function resolveEquipoLabel(int $equipoId): ?string
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $row = DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->first(['codigo', 'nombre']);

        if ($row === null) {
            return null;
        }

        $nombre = trim((string) ($row->nombre ?? ''));
        if ($nombre !== '') {
            return $nombre;
        }

        $codigo = trim((string) ($row->codigo ?? ''));

        return $codigo !== '' ? $codigo : null;
    }

    private function resolveSucursalLabel(int $sucursalId): ?string
    {
        if ($sucursalId <= 0 || !Schema::hasTable('sucursales')) {
            return null;
        }

        $row = DB::table('sucursales')
            ->where('id', '=', $sucursalId)
            ->first(['codigo', 'nombre']);

        if ($row === null) {
            return null;
        }

        $nombre = trim((string) ($row->nombre ?? ''));
        if ($nombre !== '') {
            return $nombre;
        }

        $codigo = trim((string) ($row->codigo ?? ''));

        return $codigo !== '' ? $codigo : null;
    }

    private function statusLabel(string $status): string
    {
        return match ($this->normalizeActionKey($status)) {
            self::STATUS_APPROVED => 'Aprobada',
            self::STATUS_REJECTED => 'Rechazada',
            self::STATUS_EXPIRED => 'Vencida',
            self::STATUS_CONSUMED => 'Consumida',
            self::STATUS_CANCELLED => 'Cancelada',
            default => 'Pendiente',
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sortPayload(array $payload): array
    {
        $normalized = [];
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                if ($this->isAssociativeArray($value)) {
                    $normalized[(string) $key] = $this->sortPayload($value);
                } else {
                    $normalized[(string) $key] = array_map(
                        fn ($item) => is_array($item) ? $this->sortPayload($item) : $item,
                        $value
                    );
                }
                continue;
            }

            $normalized[(string) $key] = is_string($value) ? trim($value) : $value;
        }

        ksort($normalized);

        return $normalized;
    }

    /**
     * @param  array<int|string, mixed>  $value
     */
    private function isAssociativeArray(array $value): bool
    {
        return array_keys($value) !== range(0, count($value) - 1);
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $string = trim((string) ($value ?? ''));

        return $string !== '' ? $string : null;
    }
}
