<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserAccessService
{
    /**
     * @var array<int, array<int, string>>
     */
    private array $roleNamesCache = [];

    /**
     * @var array<string, string>
     */
    private const ROLE_LABELS = [
        'admin' => 'Administrador',
        'supervisor' => 'Supervisor',
        'cajero' => 'Cajero',
        'cajera' => 'Cajera',
        'delivery' => 'Delivery',
    ];

    /**
     * @return array<int, string>
     */
    public function resolveRoleNames(?int $userId): array
    {
        if ($userId === null || $userId <= 0) {
            return [];
        }

        if (array_key_exists($userId, $this->roleNamesCache)) {
            return $this->roleNamesCache[$userId];
        }

        if (!Schema::hasTable('user_roles') || !Schema::hasTable('roles') || !Schema::hasColumn('user_roles', 'user_id')) {
            return $this->roleNamesCache[$userId] = [];
        }

        $roleColumn = null;
        if (Schema::hasColumn('user_roles', 'role_id')) {
            $roleColumn = 'role_id';
        } elseif (Schema::hasColumn('user_roles', 'rol_id')) {
            $roleColumn = 'rol_id';
        }

        $roleNameColumn = null;
        if (Schema::hasColumn('roles', 'nombre')) {
            $roleNameColumn = 'nombre';
        } elseif (Schema::hasColumn('roles', 'name')) {
            $roleNameColumn = 'name';
        }

        if ($roleColumn === null || $roleNameColumn === null) {
            return $this->roleNamesCache[$userId] = [];
        }

        return $this->roleNamesCache[$userId] = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.'.$roleColumn)
            ->where('ur.user_id', '=', $userId)
            ->pluck('r.'.$roleNameColumn)
            ->map(fn ($name): string => $this->normalizeRoleName((string) $name))
            ->filter(static fn (string $name): bool => $name !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  object|int|null  $user
     * @return array<int, string>
     */
    public function resolveRoleNamesForUser(object|int|null $user): array
    {
        if (is_int($user)) {
            return $this->resolveRoleNames($user);
        }

        if ($user instanceof User) {
            return $this->resolveRoleNames((int) $user->id);
        }

        if (is_object($user) && isset($user->id)) {
            return $this->resolveRoleNames((int) $user->id);
        }

        return [];
    }

    /**
     * @param  array<int, string>  $roleNames
     * @param  array<int, string>  $allowedRoles
     */
    public function hasAnyRole(array $roleNames, array $allowedRoles): bool
    {
        if ($roleNames === [] || $allowedRoles === []) {
            return false;
        }

        $allowed = collect($allowedRoles)
            ->map(fn (string $role): string => $this->normalizeRoleName($role))
            ->filter(static fn (string $role): bool => $role !== '')
            ->values()
            ->all();

        if ($allowed === []) {
            return false;
        }

        foreach ($roleNames as $roleName) {
            if (in_array($this->normalizeRoleName($roleName), $allowed, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function canUsePos(array $roleNames): bool
    {
        return $this->hasAnyRole($roleNames, ['admin', 'supervisor', 'cajero', 'cajera']);
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function canUseDelivery(array $roleNames): bool
    {
        return $this->hasAnyRole($roleNames, ['admin', 'supervisor', 'delivery']);
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function hasAdministrativeAccess(array $roleNames): bool
    {
        return $this->hasAnyRole($roleNames, ['admin', 'supervisor']);
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function isPrivilegedPosUser(array $roleNames): bool
    {
        return $this->hasAdministrativeAccess($roleNames);
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function requiresRegisteredDevice(array $roleNames): bool
    {
        return $this->canUsePos($roleNames);
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function resolveLandingRouteName(array $roleNames): string
    {
        if ($this->hasAdministrativeAccess($roleNames)) {
            return 'dashboard';
        }

        if ($this->canUsePos($roleNames)) {
            return 'ventas.panel.index';
        }

        if ($this->canUseDelivery($roleNames)) {
            return 'tienda.delivery.index';
        }

        return 'dashboard';
    }

    public function resolveLandingRouteNameForUser(object|int|null $user): string
    {
        return $this->resolveLandingRouteName($this->resolveRoleNamesForUser($user));
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function resolveLandingUrl(array $roleNames): string
    {
        $routeName = $this->resolveLandingRouteName($roleNames);

        if (!Route::has($routeName)) {
            return '/';
        }

        return route($routeName);
    }

    public function resolveLandingUrlForUser(object|int|null $user): string
    {
        return $this->resolveLandingUrl($this->resolveRoleNamesForUser($user));
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function formatRoleList(array $roleNames): string
    {
        $labels = collect($roleNames)
            ->map(fn (string $role): string => $this->labelForRole($role))
            ->filter(static fn (string $label): bool => $label !== '')
            ->unique()
            ->values()
            ->all();

        return $labels === [] ? 'Sin rol asignado' : implode(', ', $labels);
    }

    public function labelForRole(string $roleName): string
    {
        $normalized = $this->normalizeRoleName($roleName);
        if ($normalized === '') {
            return '';
        }

        return self::ROLE_LABELS[$normalized] ?? Str::headline($normalized);
    }

    private function normalizeRoleName(string $roleName): string
    {
        return Str::lower(trim($roleName));
    }
}
