<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminCredentialResolver
{
    /**
     * @return array{id:int}|null
     */
    public function resolveAdminUserByPassword(string $plainPassword): ?array
    {
        $password = trim($plainPassword);
        if ($password === '' || !Schema::hasTable('users') || !Schema::hasTable('user_roles') || !Schema::hasTable('roles')) {
            return null;
        }

        if (!Schema::hasColumn('user_roles', 'user_id')) {
            return null;
        }

        $roleColumn = null;
        if (Schema::hasColumn('user_roles', 'role_id')) {
            $roleColumn = 'role_id';
        } elseif (Schema::hasColumn('user_roles', 'rol_id')) {
            $roleColumn = 'rol_id';
        }
        if ($roleColumn === null) {
            return null;
        }

        $passwordColumn = null;
        if (Schema::hasColumn('users', 'password_hash')) {
            $passwordColumn = 'password_hash';
        } elseif (Schema::hasColumn('users', 'password')) {
            $passwordColumn = 'password';
        }
        if ($passwordColumn === null) {
            return null;
        }

        $roleNameColumn = null;
        if (Schema::hasColumn('roles', 'nombre')) {
            $roleNameColumn = 'nombre';
        } elseif (Schema::hasColumn('roles', 'name')) {
            $roleNameColumn = 'name';
        }

        $roleCodeColumn = null;
        if (Schema::hasColumn('roles', 'codigo')) {
            $roleCodeColumn = 'codigo';
        } elseif (Schema::hasColumn('roles', 'code')) {
            $roleCodeColumn = 'code';
        }

        if ($roleNameColumn === null && $roleCodeColumn === null) {
            return null;
        }

        $query = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.' . $roleColumn)
            ->join('users as u', 'u.id', '=', 'ur.user_id')
            ->where(function ($builder) use ($roleNameColumn, $roleCodeColumn): void {
                if ($roleNameColumn !== null) {
                    $builder
                        ->whereRaw('LOWER(TRIM(r.' . $roleNameColumn . ')) = ?', ['admin'])
                        ->orWhereRaw('LOWER(TRIM(r.' . $roleNameColumn . ')) LIKE ?', ['%admin%']);
                }

                if ($roleCodeColumn !== null) {
                    if ($roleNameColumn === null) {
                        $builder
                            ->whereRaw('LOWER(TRIM(r.' . $roleCodeColumn . ')) = ?', ['admin'])
                            ->orWhereRaw('LOWER(TRIM(r.' . $roleCodeColumn . ')) LIKE ?', ['%admin%']);
                    } else {
                        $builder
                            ->orWhereRaw('LOWER(TRIM(r.' . $roleCodeColumn . ')) = ?', ['admin'])
                            ->orWhereRaw('LOWER(TRIM(r.' . $roleCodeColumn . ')) LIKE ?', ['%admin%']);
                    }
                }
            });

        if (Schema::hasColumn('users', 'status')) {
            $query->where('u.status', '=', 'active');
        }
        if (Schema::hasColumn('users', 'locked_until')) {
            $query->where(function ($builder): void {
                $builder
                    ->whereNull('u.locked_until')
                    ->orWhere('u.locked_until', '<=', now());
            });
        }

        $users = $query
            ->distinct()
            ->get([
                'u.id',
                DB::raw('u.' . $passwordColumn . ' as password_value'),
            ]);

        foreach ($users as $candidate) {
            $hash = trim((string) ($candidate->password_value ?? ''));
            if ($hash === '') {
                continue;
            }

            if (Hash::check($password, $hash)) {
                return [
                    'id' => (int) $candidate->id,
                ];
            }
        }

        return null;
    }
}
