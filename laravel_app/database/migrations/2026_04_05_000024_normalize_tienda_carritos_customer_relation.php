<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tienda_carritos')) {
            return;
        }

        $hasClienteId = Schema::hasColumn('tienda_carritos', 'cliente_id');
        $hasClienteDocumento = Schema::hasColumn('tienda_carritos', 'cliente_documento');
        $hasClienteNombre = Schema::hasColumn('tienda_carritos', 'cliente_nombre');

        if (
            $hasClienteId
            && ($hasClienteDocumento || $hasClienteNombre)
            && Schema::hasTable('clientes')
        ) {
            $rows = DB::table('tienda_carritos')
                ->whereNull('cliente_id')
                ->where(function ($query) use ($hasClienteDocumento, $hasClienteNombre): void {
                    if ($hasClienteDocumento) {
                        $query->orWhereRaw("TRIM(COALESCE(cliente_documento, '')) <> ''");
                    }
                    if ($hasClienteNombre) {
                        $query->orWhereRaw("TRIM(COALESCE(cliente_nombre, '')) <> ''");
                    }
                })
                ->get([
                    'id',
                    Schema::hasColumn('tienda_carritos', 'sucursal_origen_id')
                        ? 'sucursal_origen_id'
                        : DB::raw('NULL as sucursal_origen_id'),
                    $hasClienteDocumento ? 'cliente_documento' : DB::raw('NULL as cliente_documento'),
                    $hasClienteNombre ? 'cliente_nombre' : DB::raw('NULL as cliente_nombre'),
                ]);

            foreach ($rows as $row) {
                $document = $this->normalizeCustomerDocument((string) ($row->cliente_documento ?? ''));
                if ($document === '') {
                    continue;
                }

                $name = trim((string) ($row->cliente_nombre ?? ''));
                $name = $name !== '' ? $name : ('Cliente ' . $document);
                $branchId = isset($row->sucursal_origen_id) ? (int) $row->sucursal_origen_id : 0;

                $query = DB::table('clientes');
                $candidates = $this->buildCustomerDocumentCandidates($document);
                if ($candidates !== []) {
                    $query->whereIn('rif', $candidates);
                } else {
                    $query->where('rif', '=', $document);
                }

                $existing = $query
                    ->orderByRaw('CASE WHEN rif = ? THEN 0 ELSE 1 END', [$document])
                    ->orderByDesc('id')
                    ->first(['id']);

                $customerId = $existing !== null ? (int) $existing->id : 0;
                if ($customerId <= 0) {
                    $payload = [
                        'rif' => Str::limit($document, 40, ''),
                        'razon_social' => Str::limit($name, 150, ''),
                        'updated_at' => now(),
                    ];
                    if (Schema::hasColumn('clientes', 'tipo')) {
                        $payload['tipo'] = 'final';
                    }
                    if (Schema::hasColumn('clientes', 'limite_credito')) {
                        $payload['limite_credito'] = number_format(0, 2, '.', '');
                    }
                    if (Schema::hasColumn('clientes', 'sucursal_id')) {
                        $payload['sucursal_id'] = $branchId > 0 ? $branchId : null;
                    }
                    if (Schema::hasColumn('clientes', 'activo')) {
                        $payload['activo'] = 1;
                    }
                    if (Schema::hasColumn('clientes', 'created_at')) {
                        $payload['created_at'] = now();
                    }

                    $customerId = (int) DB::table('clientes')->insertGetId($payload);
                }

                DB::table('tienda_carritos')
                    ->where('id', '=', (int) $row->id)
                    ->update([
                        'cliente_id' => $customerId > 0 ? $customerId : null,
                        'updated_at' => now(),
                    ]);
            }
        }

        if (Schema::hasColumn('tienda_carritos', 'cliente_documento') || Schema::hasColumn('tienda_carritos', 'cliente_nombre')) {
            Schema::table('tienda_carritos', function (Blueprint $table): void {
                if (Schema::hasColumn('tienda_carritos', 'cliente_documento')) {
                    $table->dropColumn('cliente_documento');
                }
                if (Schema::hasColumn('tienda_carritos', 'cliente_nombre')) {
                    $table->dropColumn('cliente_nombre');
                }
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tienda_carritos')) {
            return;
        }

        Schema::table('tienda_carritos', function (Blueprint $table): void {
            if (!Schema::hasColumn('tienda_carritos', 'cliente_documento')) {
                $table->string('cliente_documento', 40)->nullable()->after('cliente_id');
            }
            if (!Schema::hasColumn('tienda_carritos', 'cliente_nombre')) {
                $table->string('cliente_nombre', 180)->nullable()->after('cliente_documento');
            }
        });

        if (Schema::hasTable('clientes') && Schema::hasColumn('tienda_carritos', 'cliente_id')) {
            DB::statement("
                UPDATE tienda_carritos c
                LEFT JOIN clientes cli ON cli.id = c.cliente_id
                SET
                    c.cliente_documento = CASE
                        WHEN TRIM(COALESCE(c.cliente_documento, '')) = '' THEN cli.rif
                        ELSE c.cliente_documento
                    END,
                    c.cliente_nombre = CASE
                        WHEN TRIM(COALESCE(c.cliente_nombre, '')) = '' THEN cli.razon_social
                        ELSE c.cliente_nombre
                    END
                WHERE c.cliente_id IS NOT NULL
            ");
        }
    }

    private function normalizeCustomerDocument(string $document): string
    {
        $raw = Str::upper(trim($document));
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^([JGEPV])\s*-\s*(\d+)\s*-\s*(\d)$/', $raw, $matches) === 1) {
            return Str::limit(((string) $matches[1]) . '-' . ((string) $matches[2]) . '-' . ((string) $matches[3]), 40, '');
        }

        $compact = preg_replace('/[^A-Z0-9]/', '', $raw);
        if (!is_string($compact) || $compact === '') {
            return '';
        }

        if (preg_match('/^([JGEPV])(\d{2,})(\d)$/', $compact, $matches) === 1) {
            $prefix = (string) $matches[1];
            $body = (string) $matches[2];
            $checkDigit = (string) $matches[3];
            if (in_array($prefix, ['J', 'G', 'P'], true)) {
                return Str::limit($prefix . '-' . $body . '-' . $checkDigit, 40, '');
            }
        }

        if (preg_match('/^([VE])(\d{4,10})$/', $compact, $matches) === 1) {
            return Str::limit(((string) $matches[1]) . '-' . ((string) $matches[2]), 40, '');
        }

        if (preg_match('/^\d{4,10}$/', $compact) === 1) {
            return Str::limit('V-' . $compact, 40, '');
        }

        return Str::limit($raw, 40, '');
    }

    /**
     * @return array<int, string>
     */
    private function buildCustomerDocumentCandidates(string $document): array
    {
        $normalized = $this->normalizeCustomerDocument($document);
        if ($normalized === '') {
            return [];
        }

        $candidates = [$normalized];
        if (preg_match('/^([VE])-(\d{4,10})$/', $normalized, $matches) === 1) {
            $prefix = (string) $matches[1];
            $digits = (string) $matches[2];
            $candidates[] = $digits;
            $candidates[] = $prefix . $digits;
        }
        if (preg_match('/^([JGEPV])-(\d{2,})-(\d)$/', $normalized, $matches) === 1) {
            $candidates[] = ((string) $matches[1]) . ((string) $matches[2]) . ((string) $matches[3]);
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($value): string => Str::limit(Str::upper(trim((string) $value)), 40, ''),
            $candidates
        ), static fn (string $value): bool => $value !== '')));
    }
};
