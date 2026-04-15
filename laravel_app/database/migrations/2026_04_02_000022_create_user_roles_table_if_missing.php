<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_roles')) {
            Schema::create('user_roles', function (Blueprint $table): void {
                $table->unsignedBigInteger('user_id');
                $table->unsignedSmallInteger('role_id');
                $table->dateTime('assigned_at')->useCurrent();

                $table->primary(['user_id', 'role_id'], 'pk_user_roles');
                $table->index(['role_id'], 'idx_user_roles_role');
            });
        }

        if (!Schema::hasTable('users') || !Schema::hasTable('roles')) {
            return;
        }

        $roleNameColumn = null;
        if (Schema::hasColumn('roles', 'nombre')) {
            $roleNameColumn = 'nombre';
        } elseif (Schema::hasColumn('roles', 'name')) {
            $roleNameColumn = 'name';
        }
        if ($roleNameColumn === null) {
            return;
        }

        $adminRoleId = DB::table('roles')
            ->whereRaw('LOWER(TRIM('.$roleNameColumn.')) = ?', ['admin'])
            ->value('id');
        if ($adminRoleId === null) {
            return;
        }

        $adminUserId = null;
        if (Schema::hasColumn('users', 'username')) {
            $adminUserId = DB::table('users')
                ->whereRaw('LOWER(TRIM(username)) = ?', ['admin'])
                ->value('id');
        }
        if ($adminUserId === null && Schema::hasColumn('users', 'email')) {
            $adminUserId = DB::table('users')
                ->whereRaw('LOWER(TRIM(email)) = ?', ['admin@example.com'])
                ->value('id');
        }
        if ($adminUserId === null) {
            return;
        }

        DB::table('user_roles')->updateOrInsert(
            [
                'user_id' => (int) $adminUserId,
                'role_id' => (int) $adminRoleId,
            ],
            [
                'assigned_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
    }
};
