<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->cleanupOrphans();
        $this->normalizeSucursalColumnTypes();
        $this->addForeignKeys();
    }

    public function down(): void
    {
        $this->dropForeignKeys();
        $this->restoreSucursalColumnTypes();
    }

    private function cleanupOrphans(): void
    {
        if (Schema::hasTable('ventas') && Schema::hasTable('pos_equipos') && Schema::hasColumn('ventas', 'equipo_id')) {
            DB::statement("
                UPDATE ventas v
                LEFT JOIN pos_equipos pe ON pe.id = v.equipo_id
                SET v.equipo_id = NULL
                WHERE v.equipo_id IS NOT NULL AND pe.id IS NULL
            ");
        }

        if (Schema::hasTable('ventas') && Schema::hasTable('pos_caja_sesiones') && Schema::hasColumn('ventas', 'caja_sesion_id')) {
            DB::statement("
                UPDATE ventas v
                LEFT JOIN pos_caja_sesiones pcs ON pcs.id = v.caja_sesion_id
                SET v.caja_sesion_id = NULL
                WHERE v.caja_sesion_id IS NOT NULL AND pcs.id IS NULL
            ");
        }

        if (Schema::hasTable('pos_caja_sesiones')) {
            if (Schema::hasColumn('pos_caja_sesiones', 'sucursal_id') && Schema::hasTable('sucursales')) {
                DB::statement("
                    UPDATE pos_caja_sesiones pcs
                    LEFT JOIN sucursales s ON s.id = pcs.sucursal_id
                    SET pcs.sucursal_id = NULL
                    WHERE pcs.sucursal_id IS NOT NULL AND s.id IS NULL
                ");
            }
            if (Schema::hasColumn('pos_caja_sesiones', 'equipo_id') && Schema::hasTable('pos_equipos')) {
                DB::statement("
                    UPDATE pos_caja_sesiones pcs
                    LEFT JOIN pos_equipos pe ON pe.id = pcs.equipo_id
                    SET pcs.equipo_id = NULL
                    WHERE pcs.equipo_id IS NOT NULL AND pe.id IS NULL
                ");
            }
            if (Schema::hasColumn('pos_caja_sesiones', 'usuario_apertura_id') && Schema::hasTable('users')) {
                DB::statement("
                    UPDATE pos_caja_sesiones pcs
                    LEFT JOIN users u ON u.id = pcs.usuario_apertura_id
                    SET pcs.usuario_apertura_id = NULL
                    WHERE pcs.usuario_apertura_id IS NOT NULL AND u.id IS NULL
                ");
            }
            if (Schema::hasColumn('pos_caja_sesiones', 'usuario_cierre_id') && Schema::hasTable('users')) {
                DB::statement("
                    UPDATE pos_caja_sesiones pcs
                    LEFT JOIN users u ON u.id = pcs.usuario_cierre_id
                    SET pcs.usuario_cierre_id = NULL
                    WHERE pcs.usuario_cierre_id IS NOT NULL AND u.id IS NULL
                ");
            }
        }

        if (Schema::hasTable('biopago_configuraciones')) {
            if (Schema::hasColumn('biopago_configuraciones', 'sucursal_id') && Schema::hasTable('sucursales')) {
                DB::statement("
                    UPDATE biopago_configuraciones bc
                    LEFT JOIN sucursales s ON s.id = bc.sucursal_id
                    SET bc.sucursal_id = NULL
                    WHERE bc.sucursal_id IS NOT NULL AND s.id IS NULL
                ");
            }
            if (Schema::hasColumn('biopago_configuraciones', 'equipo_id') && Schema::hasTable('pos_equipos')) {
                DB::statement("
                    UPDATE biopago_configuraciones bc
                    LEFT JOIN pos_equipos pe ON pe.id = bc.equipo_id
                    SET bc.equipo_id = NULL
                    WHERE bc.equipo_id IS NOT NULL AND pe.id IS NULL
                ");
            }
            if (Schema::hasColumn('biopago_configuraciones', 'created_by') && Schema::hasTable('users')) {
                DB::statement("
                    UPDATE biopago_configuraciones bc
                    LEFT JOIN users u ON u.id = bc.created_by
                    SET bc.created_by = NULL
                    WHERE bc.created_by IS NOT NULL AND u.id IS NULL
                ");
            }
            if (Schema::hasColumn('biopago_configuraciones', 'updated_by') && Schema::hasTable('users')) {
                DB::statement("
                    UPDATE biopago_configuraciones bc
                    LEFT JOIN users u ON u.id = bc.updated_by
                    SET bc.updated_by = NULL
                    WHERE bc.updated_by IS NOT NULL AND u.id IS NULL
                ");
            }
        }

        if (Schema::hasTable('biopago_transacciones')) {
            if (Schema::hasColumn('biopago_transacciones', 'configuracion_id') && Schema::hasTable('biopago_configuraciones')) {
                DB::statement("
                    UPDATE biopago_transacciones bt
                    LEFT JOIN biopago_configuraciones bc ON bc.id = bt.configuracion_id
                    SET bt.configuracion_id = NULL
                    WHERE bt.configuracion_id IS NOT NULL AND bc.id IS NULL
                ");
            }
            if (Schema::hasColumn('biopago_transacciones', 'venta_id') && Schema::hasTable('ventas')) {
                DB::statement("
                    UPDATE biopago_transacciones bt
                    LEFT JOIN ventas v ON v.id = bt.venta_id
                    SET bt.venta_id = NULL
                    WHERE bt.venta_id IS NOT NULL AND v.id IS NULL
                ");
            }
            if (Schema::hasColumn('biopago_transacciones', 'sucursal_id') && Schema::hasTable('sucursales')) {
                DB::statement("
                    UPDATE biopago_transacciones bt
                    LEFT JOIN sucursales s ON s.id = bt.sucursal_id
                    SET bt.sucursal_id = NULL
                    WHERE bt.sucursal_id IS NOT NULL AND s.id IS NULL
                ");
            }
            if (Schema::hasColumn('biopago_transacciones', 'equipo_id') && Schema::hasTable('pos_equipos')) {
                DB::statement("
                    UPDATE biopago_transacciones bt
                    LEFT JOIN pos_equipos pe ON pe.id = bt.equipo_id
                    SET bt.equipo_id = NULL
                    WHERE bt.equipo_id IS NOT NULL AND pe.id IS NULL
                ");
            }
            if (Schema::hasColumn('biopago_transacciones', 'usuario_id') && Schema::hasTable('users')) {
                DB::statement("
                    UPDATE biopago_transacciones bt
                    LEFT JOIN users u ON u.id = bt.usuario_id
                    SET bt.usuario_id = NULL
                    WHERE bt.usuario_id IS NOT NULL AND u.id IS NULL
                ");
            }
        }

        if (Schema::hasTable('lector_remoto_eventos') && Schema::hasTable('lector_remoto_sesiones')) {
            DB::statement("
                DELETE lre FROM lector_remoto_eventos lre
                LEFT JOIN lector_remoto_sesiones lrs ON lrs.id = lre.sesion_id
                WHERE lrs.id IS NULL
            ");
        }
        if (Schema::hasTable('lector_remoto_eventos') && Schema::hasTable('pos_equipos')) {
            DB::statement("
                DELETE lre FROM lector_remoto_eventos lre
                LEFT JOIN pos_equipos pe ON pe.id = lre.equipo_id
                WHERE pe.id IS NULL
            ");
        }
        if (Schema::hasTable('lector_remoto_sesiones') && Schema::hasTable('pos_equipos')) {
            DB::statement("
                DELETE lrs FROM lector_remoto_sesiones lrs
                LEFT JOIN pos_equipos pe ON pe.id = lrs.equipo_id
                WHERE pe.id IS NULL
            ");
        }

        if (Schema::hasTable('pos_equipo_rt_sesiones') && Schema::hasTable('pos_equipos')) {
            DB::statement("
                DELETE rt FROM pos_equipo_rt_sesiones rt
                LEFT JOIN pos_equipos pe ON pe.id = rt.equipo_id
                WHERE pe.id IS NULL
            ");
        }
        if (Schema::hasTable('pos_equipo_rt_sesiones') && Schema::hasTable('users') && Schema::hasColumn('pos_equipo_rt_sesiones', 'owner_user_id')) {
            DB::statement("
                UPDATE pos_equipo_rt_sesiones rt
                LEFT JOIN users u ON u.id = rt.owner_user_id
                SET rt.owner_user_id = NULL
                WHERE rt.owner_user_id IS NOT NULL AND u.id IS NULL
            ");
        }

        if (Schema::hasTable('stock_reservas')) {
            if (Schema::hasColumn('stock_reservas', 'venta_id') && Schema::hasTable('ventas')) {
                DB::statement("
                    UPDATE stock_reservas sr
                    LEFT JOIN ventas v ON v.id = sr.venta_id
                    SET sr.venta_id = NULL
                    WHERE sr.venta_id IS NOT NULL AND v.id IS NULL
                ");
            }
            if (Schema::hasColumn('stock_reservas', 'equipo_id') && Schema::hasTable('pos_equipos')) {
                DB::statement("
                    UPDATE stock_reservas sr
                    LEFT JOIN pos_equipos pe ON pe.id = sr.equipo_id
                    SET sr.equipo_id = NULL
                    WHERE sr.equipo_id IS NOT NULL AND pe.id IS NULL
                ");
            }
            if (Schema::hasColumn('stock_reservas', 'usuario_id') && Schema::hasTable('users')) {
                DB::statement("
                    UPDATE stock_reservas sr
                    LEFT JOIN users u ON u.id = sr.usuario_id
                    SET sr.usuario_id = NULL
                    WHERE sr.usuario_id IS NOT NULL AND u.id IS NULL
                ");
            }
        }

        if (Schema::hasTable('venta_bloqueos') && Schema::hasTable('ventas')) {
            DB::statement("
                DELETE vb FROM venta_bloqueos vb
                LEFT JOIN ventas v ON v.id = vb.venta_id
                WHERE v.id IS NULL
            ");
        }
        if (Schema::hasTable('venta_bloqueos') && Schema::hasTable('users') && Schema::hasColumn('venta_bloqueos', 'usuario_id')) {
            DB::statement("
                UPDATE venta_bloqueos vb
                LEFT JOIN users u ON u.id = vb.usuario_id
                SET vb.usuario_id = NULL
                WHERE vb.usuario_id IS NOT NULL AND u.id IS NULL
            ");
        }
        if (Schema::hasTable('venta_bloqueos') && Schema::hasTable('pos_equipos') && Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
            DB::statement("
                UPDATE venta_bloqueos vb
                LEFT JOIN pos_equipos pe ON pe.id = vb.equipo_id
                SET vb.equipo_id = NULL
                WHERE vb.equipo_id IS NOT NULL AND pe.id IS NULL
            ");
        }

        if (Schema::hasTable('audit_log') && Schema::hasTable('pos_equipos') && Schema::hasColumn('audit_log', 'equipo_id')) {
            DB::statement("
                UPDATE audit_log a
                LEFT JOIN pos_equipos pe ON pe.id = a.equipo_id
                SET a.equipo_id = NULL
                WHERE a.equipo_id IS NOT NULL AND pe.id IS NULL
            ");
        }
    }

    private function normalizeSucursalColumnTypes(): void
    {
        if (Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'sucursal_id')) {
            DB::statement("UPDATE pos_equipos SET sucursal_id = NULL WHERE sucursal_id > 65535");
            DB::statement("ALTER TABLE pos_equipos MODIFY sucursal_id SMALLINT UNSIGNED NULL");
        }

        if (Schema::hasTable('biopago_configuraciones') && Schema::hasColumn('biopago_configuraciones', 'sucursal_id')) {
            DB::statement("UPDATE biopago_configuraciones SET sucursal_id = NULL WHERE sucursal_id > 65535");
            DB::statement("ALTER TABLE biopago_configuraciones MODIFY sucursal_id SMALLINT UNSIGNED NULL");
        }

        if (Schema::hasTable('biopago_transacciones') && Schema::hasColumn('biopago_transacciones', 'sucursal_id')) {
            DB::statement("UPDATE biopago_transacciones SET sucursal_id = NULL WHERE sucursal_id > 65535");
            DB::statement("ALTER TABLE biopago_transacciones MODIFY sucursal_id SMALLINT UNSIGNED NULL");
        }
    }

    private function addForeignKeys(): void
    {
        $definitions = [
            ['ventas', 'equipo_id', 'pos_equipos', 'id', 'fk_ventas_equipo', 'SET NULL', 'CASCADE'],
            ['ventas', 'caja_sesion_id', 'pos_caja_sesiones', 'id', 'fk_ventas_caja_sesion', 'SET NULL', 'CASCADE'],

            ['pos_caja_sesiones', 'sucursal_id', 'sucursales', 'id', 'fk_pos_caja_sucursal', 'SET NULL', 'CASCADE'],
            ['pos_caja_sesiones', 'equipo_id', 'pos_equipos', 'id', 'fk_pos_caja_equipo', 'SET NULL', 'CASCADE'],
            ['pos_caja_sesiones', 'usuario_apertura_id', 'users', 'id', 'fk_pos_caja_usuario_ap', 'SET NULL', 'CASCADE'],
            ['pos_caja_sesiones', 'usuario_cierre_id', 'users', 'id', 'fk_pos_caja_usuario_ci', 'SET NULL', 'CASCADE'],

            ['pos_equipos', 'sucursal_id', 'sucursales', 'id', 'fk_pos_equipos_sucursal', 'SET NULL', 'CASCADE'],
            ['pos_equipos', 'created_by', 'users', 'id', 'fk_pos_equipos_created_by', 'SET NULL', 'CASCADE'],
            ['pos_equipos', 'owner_user_id', 'users', 'id', 'fk_pos_equipos_owner_user', 'SET NULL', 'CASCADE'],

            ['biopago_configuraciones', 'sucursal_id', 'sucursales', 'id', 'fk_biopago_cfg_sucursal', 'SET NULL', 'CASCADE'],
            ['biopago_configuraciones', 'equipo_id', 'pos_equipos', 'id', 'fk_biopago_cfg_equipo', 'SET NULL', 'CASCADE'],
            ['biopago_configuraciones', 'created_by', 'users', 'id', 'fk_biopago_cfg_created_by', 'SET NULL', 'CASCADE'],
            ['biopago_configuraciones', 'updated_by', 'users', 'id', 'fk_biopago_cfg_updated_by', 'SET NULL', 'CASCADE'],

            ['biopago_transacciones', 'configuracion_id', 'biopago_configuraciones', 'id', 'fk_biopago_tx_config', 'SET NULL', 'CASCADE'],
            ['biopago_transacciones', 'venta_id', 'ventas', 'id', 'fk_biopago_tx_venta', 'SET NULL', 'CASCADE'],
            ['biopago_transacciones', 'sucursal_id', 'sucursales', 'id', 'fk_biopago_tx_sucursal', 'SET NULL', 'CASCADE'],
            ['biopago_transacciones', 'equipo_id', 'pos_equipos', 'id', 'fk_biopago_tx_equipo', 'SET NULL', 'CASCADE'],
            ['biopago_transacciones', 'usuario_id', 'users', 'id', 'fk_biopago_tx_usuario', 'SET NULL', 'CASCADE'],

            ['lector_remoto_sesiones', 'equipo_id', 'pos_equipos', 'id', 'fk_lector_ses_equipo', 'CASCADE', 'CASCADE'],
            ['lector_remoto_sesiones', 'creado_por_usuario_id', 'users', 'id', 'fk_lector_ses_creado_por', 'SET NULL', 'CASCADE'],
            ['lector_remoto_sesiones', 'lector_usuario_id', 'users', 'id', 'fk_lector_ses_lector_user', 'SET NULL', 'CASCADE'],

            ['lector_remoto_eventos', 'sesion_id', 'lector_remoto_sesiones', 'id', 'fk_lector_evt_sesion', 'CASCADE', 'CASCADE'],
            ['lector_remoto_eventos', 'equipo_id', 'pos_equipos', 'id', 'fk_lector_evt_equipo', 'CASCADE', 'CASCADE'],
            ['lector_remoto_eventos', 'lector_usuario_id', 'users', 'id', 'fk_lector_evt_lector_user', 'SET NULL', 'CASCADE'],

            ['pos_equipo_rt_sesiones', 'equipo_id', 'pos_equipos', 'id', 'fk_pos_rt_equipo', 'CASCADE', 'CASCADE'],
            ['pos_equipo_rt_sesiones', 'owner_user_id', 'users', 'id', 'fk_pos_rt_owner_user', 'SET NULL', 'CASCADE'],

            ['stock_reservas', 'venta_id', 'ventas', 'id', 'fk_stock_res_venta', 'SET NULL', 'CASCADE'],
            ['stock_reservas', 'usuario_id', 'users', 'id', 'fk_stock_res_usuario', 'SET NULL', 'CASCADE'],
            ['stock_reservas', 'equipo_id', 'pos_equipos', 'id', 'fk_stock_res_equipo', 'SET NULL', 'CASCADE'],
            ['stock_reservas', 'producto_id', 'productos', 'id', 'fk_stock_res_producto', 'RESTRICT', 'CASCADE'],

            ['venta_bloqueos', 'venta_id', 'ventas', 'id', 'fk_venta_bloq_venta', 'CASCADE', 'CASCADE'],
            ['venta_bloqueos', 'usuario_id', 'users', 'id', 'fk_venta_bloq_usuario', 'SET NULL', 'CASCADE'],
            ['venta_bloqueos', 'equipo_id', 'pos_equipos', 'id', 'fk_venta_bloq_equipo', 'SET NULL', 'CASCADE'],

            ['audit_log', 'equipo_id', 'pos_equipos', 'id', 'fk_audit_equipo', 'SET NULL', 'CASCADE'],
        ];

        foreach ($definitions as [$table, $column, $refTable, $refColumn, $constraint, $onDelete, $onUpdate]) {
            $this->addForeignKeyIfMissing(
                $table,
                $column,
                $refTable,
                $refColumn,
                $constraint,
                $onDelete,
                $onUpdate
            );
        }
    }

    private function dropForeignKeys(): void
    {
        $constraints = [
            ['audit_log', 'fk_audit_equipo'],

            ['venta_bloqueos', 'fk_venta_bloq_equipo'],
            ['venta_bloqueos', 'fk_venta_bloq_usuario'],
            ['venta_bloqueos', 'fk_venta_bloq_venta'],

            ['stock_reservas', 'fk_stock_res_producto'],
            ['stock_reservas', 'fk_stock_res_equipo'],
            ['stock_reservas', 'fk_stock_res_usuario'],
            ['stock_reservas', 'fk_stock_res_venta'],

            ['pos_equipo_rt_sesiones', 'fk_pos_rt_owner_user'],
            ['pos_equipo_rt_sesiones', 'fk_pos_rt_equipo'],

            ['lector_remoto_eventos', 'fk_lector_evt_lector_user'],
            ['lector_remoto_eventos', 'fk_lector_evt_equipo'],
            ['lector_remoto_eventos', 'fk_lector_evt_sesion'],

            ['lector_remoto_sesiones', 'fk_lector_ses_lector_user'],
            ['lector_remoto_sesiones', 'fk_lector_ses_creado_por'],
            ['lector_remoto_sesiones', 'fk_lector_ses_equipo'],

            ['biopago_transacciones', 'fk_biopago_tx_usuario'],
            ['biopago_transacciones', 'fk_biopago_tx_equipo'],
            ['biopago_transacciones', 'fk_biopago_tx_sucursal'],
            ['biopago_transacciones', 'fk_biopago_tx_venta'],
            ['biopago_transacciones', 'fk_biopago_tx_config'],

            ['biopago_configuraciones', 'fk_biopago_cfg_updated_by'],
            ['biopago_configuraciones', 'fk_biopago_cfg_created_by'],
            ['biopago_configuraciones', 'fk_biopago_cfg_equipo'],
            ['biopago_configuraciones', 'fk_biopago_cfg_sucursal'],

            ['pos_equipos', 'fk_pos_equipos_owner_user'],
            ['pos_equipos', 'fk_pos_equipos_created_by'],
            ['pos_equipos', 'fk_pos_equipos_sucursal'],

            ['pos_caja_sesiones', 'fk_pos_caja_usuario_ci'],
            ['pos_caja_sesiones', 'fk_pos_caja_usuario_ap'],
            ['pos_caja_sesiones', 'fk_pos_caja_equipo'],
            ['pos_caja_sesiones', 'fk_pos_caja_sucursal'],

            ['ventas', 'fk_ventas_caja_sesion'],
            ['ventas', 'fk_ventas_equipo'],
        ];

        foreach ($constraints as [$table, $constraint]) {
            if (!$this->hasTable($table) || !$this->foreignKeyExists($table, $constraint)) {
                continue;
            }

            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
        }
    }

    private function restoreSucursalColumnTypes(): void
    {
        if (Schema::hasTable('biopago_transacciones') && Schema::hasColumn('biopago_transacciones', 'sucursal_id')) {
            DB::statement("ALTER TABLE biopago_transacciones MODIFY sucursal_id BIGINT UNSIGNED NULL");
        }
        if (Schema::hasTable('biopago_configuraciones') && Schema::hasColumn('biopago_configuraciones', 'sucursal_id')) {
            DB::statement("ALTER TABLE biopago_configuraciones MODIFY sucursal_id BIGINT UNSIGNED NULL");
        }
        if (Schema::hasTable('pos_equipos') && Schema::hasColumn('pos_equipos', 'sucursal_id')) {
            DB::statement("ALTER TABLE pos_equipos MODIFY sucursal_id BIGINT UNSIGNED NULL");
        }
    }

    private function addForeignKeyIfMissing(
        string $table,
        string $column,
        string $referencedTable,
        string $referencedColumn,
        string $constraint,
        string $onDelete,
        string $onUpdate
    ): void {
        if (
            !$this->hasTable($table) ||
            !$this->hasTable($referencedTable) ||
            !Schema::hasColumn($table, $column) ||
            !Schema::hasColumn($referencedTable, $referencedColumn) ||
            $this->foreignKeyExists($table, $constraint)
        ) {
            return;
        }

        DB::statement(
            "ALTER TABLE `{$table}` " .
            "ADD CONSTRAINT `{$constraint}` FOREIGN KEY (`{$column}`) " .
            "REFERENCES `{$referencedTable}` (`{$referencedColumn}`) " .
            "ON DELETE {$onDelete} ON UPDATE {$onUpdate}"
        );
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', '=', DB::getDatabaseName())
            ->where('TABLE_NAME', '=', $table)
            ->where('CONSTRAINT_NAME', '=', $constraint)
            ->where('CONSTRAINT_TYPE', '=', 'FOREIGN KEY')
            ->exists();
    }

    private function hasTable(string $table): bool
    {
        return Schema::hasTable($table);
    }
};

