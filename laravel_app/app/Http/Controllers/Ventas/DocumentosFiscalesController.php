<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentosFiscalesController extends Controller
{
    private const PER_PAGE = 12;

    /**
     * @var array<string, string>
     */
    private const DOC_TYPE_LABELS = [
        'factura' => 'Factura',
        'factura_simplificada' => 'Factura simplificada',
        'nota_credito' => 'Nota de credito',
        'nota_debito' => 'Nota de debito',
        'ticket' => 'Ticket',
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'emitido' => 'Emitido',
        'pendiente' => 'Pendiente',
        'anulado' => 'Anulado',
    ];

    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $branches = $this->resolveBranchOptions();
        $validBranchIds = collect($branches)
            ->pluck('id')
            ->map(static fn ($value): int => (int) $value)
            ->all();

        if ($filters['sucursal_id'] !== null && !in_array($filters['sucursal_id'], $validBranchIds, true)) {
            $filters['sucursal_id'] = null;
        }

        $documentPaginator = $this->resolveDocumentsPaginator($request, $filters);

        return view('ventas.documentos.index', [
            'filters' => $filters,
            'branches' => $branches,
            'docTypes' => $this->documentTypeOptions(),
            'statusOptions' => $this->statusOptions(),
            'summary' => $this->resolveSummary($filters),
            'seriesRows' => $this->resolveSeries($filters['sucursal_id']),
            'documentPaginator' => $documentPaginator,
            'documentRows' => collect($documentPaginator->items())->values()->all(),
            'documentsReady' => Schema::hasTable('documentos_fiscales'),
            'seriesReady' => Schema::hasTable('series_correlativos'),
        ]);
    }

    /**
     * @return array<string, int|string|null>
     */
    private function resolveFilters(Request $request): array
    {
        $tipo = trim((string) $request->query('tipo', ''));
        $estado = trim((string) $request->query('estado', ''));
        $sucursalId = $request->query('sucursal_id');

        return [
            'q' => trim((string) $request->query('q', '')),
            'tipo' => array_key_exists($tipo, self::DOC_TYPE_LABELS) ? $tipo : '',
            'estado' => array_key_exists($estado, self::STATUS_LABELS) ? $estado : '',
            'sucursal_id' => is_numeric($sucursalId) && (int) $sucursalId > 0 ? (int) $sucursalId : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveBranchOptions(): array
    {
        if (!Schema::hasTable('sucursales')) {
            return [];
        }

        return DB::table('sucursales')
            ->select(['id', 'codigo', 'nombre'])
            ->orderBy('nombre')
            ->get()
            ->map(static function (object $row): array {
                $code = trim((string) ($row->codigo ?? ''));
                $name = trim((string) ($row->nombre ?? 'Sucursal'));
                $label = trim(implode(' | ', array_values(array_filter([$code, $name], static fn ($value): bool => $value !== ''))));

                return [
                    'id' => (int) ($row->id ?? 0),
                    'codigo' => $code !== '' ? $code : null,
                    'nombre' => $name,
                    'label' => $label !== '' ? $label : $name,
                ];
            })
            ->values()
            ->all();
    }

    private function resolveDocumentsPaginator(Request $request, array $filters): LengthAwarePaginator
    {
        if (!Schema::hasTable('documentos_fiscales')) {
            return new LengthAwarePaginator(
                [],
                0,
                self::PER_PAGE,
                max(1, (int) $request->integer('page', 1)),
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
        }

        $query = $this->buildDocumentsQuery($filters);
        $paginator = $query
            ->orderByRaw('CASE WHEN df.emitido_at IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw('COALESCE(df.emitido_at, df.created_at) DESC')
            ->orderByDesc('df.id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->setCollection(
            collect($paginator->items())
                ->map(fn (object $row): array => $this->mapDocumentRow($row))
                ->values()
        );

        return $paginator;
    }

    /**
     * @return \Illuminate\Database\Query\Builder
     */
    private function buildDocumentsQuery(array $filters)
    {
        $hasSales = Schema::hasTable('ventas');
        $hasClients = Schema::hasTable('clientes');
        $hasSeries = Schema::hasTable('series_correlativos');
        $hasBranches = Schema::hasTable('sucursales');

        $query = DB::table('documentos_fiscales as df')
            ->select([
                'df.id',
                'df.venta_id',
                'df.tipo',
                'df.correlativo',
                'df.estado',
                'df.hash',
                'df.emitido_at',
                'df.archivo_pdf',
                'df.created_at',
            ]);

        if ($hasSales) {
            $query->leftJoin('ventas as v', 'v.id', '=', 'df.venta_id');
            $query->addSelect([
                'v.documento_numero as venta_documento_numero',
                'v.fecha as venta_fecha',
                'v.total as venta_total',
                'v.moneda as venta_moneda',
                'v.sucursal_id as venta_sucursal_id',
            ]);
        } else {
            $query->addSelect([
                DB::raw('NULL as venta_documento_numero'),
                DB::raw('NULL as venta_fecha'),
                DB::raw('NULL as venta_total'),
                DB::raw('NULL as venta_moneda'),
                DB::raw('NULL as venta_sucursal_id'),
            ]);
        }

        if ($hasClients && $hasSales) {
            $query->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id');
            $query->addSelect([
                'c.rif as cliente_documento',
                'c.razon_social as cliente_nombre',
            ]);
        } else {
            $query->addSelect([
                DB::raw('NULL as cliente_documento'),
                DB::raw('NULL as cliente_nombre'),
            ]);
        }

        if ($hasSeries) {
            $query->leftJoin('series_correlativos as sc', 'sc.id', '=', 'df.serie_correlativo_id');
            $query->addSelect([
                'sc.prefijo as serie_prefijo',
                'sc.terminal as serie_terminal',
                'sc.tipo_documento as serie_tipo_documento',
            ]);
        } else {
            $query->addSelect([
                DB::raw('NULL as serie_prefijo'),
                DB::raw('NULL as serie_terminal'),
                DB::raw('NULL as serie_tipo_documento'),
            ]);
        }

        if ($hasBranches && $hasSales) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id');
            $query->addSelect([
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ]);
        } else {
            $query->addSelect([
                DB::raw('NULL as sucursal_codigo'),
                DB::raw('NULL as sucursal_nombre'),
            ]);
        }

        if (($filters['sucursal_id'] ?? null) !== null && $hasSales) {
            $query->where('v.sucursal_id', '=', (int) $filters['sucursal_id']);
        }

        $tipo = trim((string) ($filters['tipo'] ?? ''));
        if ($tipo !== '') {
            $query->where('df.tipo', '=', $tipo);
        }

        $estado = trim((string) ($filters['estado'] ?? ''));
        if ($estado !== '') {
            $query->where('df.estado', '=', $estado);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search, $hasSales, $hasClients, $hasSeries): void {
                $builder
                    ->where('df.correlativo', 'like', '%' . $search . '%')
                    ->orWhere('df.hash', 'like', '%' . $search . '%');

                if ($hasSales) {
                    $builder->orWhere('v.documento_numero', 'like', '%' . $search . '%');
                }
                if ($hasClients) {
                    $builder
                        ->orWhere('c.rif', 'like', '%' . $search . '%')
                        ->orWhere('c.razon_social', 'like', '%' . $search . '%');
                }
                if ($hasSeries) {
                    $builder
                        ->orWhere('sc.prefijo', 'like', '%' . $search . '%')
                        ->orWhere('sc.terminal', 'like', '%' . $search . '%');
                }
            });
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapDocumentRow(object $row): array
    {
        $tipo = trim((string) ($row->tipo ?? ''));
        $estado = trim((string) ($row->estado ?? 'pendiente'));
        $customerDocument = trim((string) ($row->cliente_documento ?? ''));
        $customerName = trim((string) ($row->cliente_nombre ?? ''));
        $customerLabel = trim(implode(' | ', array_values(array_filter([$customerDocument, $customerName], static fn ($value): bool => $value !== ''))));
        $branchCode = trim((string) ($row->sucursal_codigo ?? ''));
        $branchName = trim((string) ($row->sucursal_nombre ?? ''));
        $branchLabel = trim(implode(' | ', array_values(array_filter([$branchCode, $branchName], static fn ($value): bool => $value !== ''))));
        $seriesPrefix = trim((string) ($row->serie_prefijo ?? ''));
        $seriesTerminal = trim((string) ($row->serie_terminal ?? ''));
        $seriesLabel = trim(implode(' | ', array_values(array_filter([$seriesPrefix, $seriesTerminal], static fn ($value): bool => $value !== ''))));
        $saleDocument = trim((string) ($row->venta_documento_numero ?? ''));
        $amount = $row->venta_total !== null ? (float) $row->venta_total : null;
        $currency = Str::upper(trim((string) ($row->venta_moneda ?? 'VES')));
        if ($currency === '' || $currency === 'VEF') {
            $currency = 'VES';
        }

        return [
            'id' => (int) ($row->id ?? 0),
            'tipo' => $tipo,
            'tipo_label' => self::DOC_TYPE_LABELS[$tipo] ?? 'Documento',
            'tipo_class' => 'is-' . Str::slug($tipo !== '' ? $tipo : 'documento'),
            'correlativo' => trim((string) ($row->correlativo ?? '')),
            'estado' => $estado,
            'estado_label' => self::STATUS_LABELS[$estado] ?? 'Sin estado',
            'estado_class' => 'is-' . Str::slug($estado !== '' ? $estado : 'pendiente'),
            'cliente_label' => $customerLabel !== '' ? $customerLabel : 'Consumidor final',
            'venta_label' => $saleDocument !== ''
                ? $saleDocument
                : ('Venta #' . (int) ($row->venta_id ?? 0)),
            'monto_label' => $amount !== null
                ? number_format($amount, 2, ',', '.') . ' ' . $currency
                : 'N/D',
            'sucursal_label' => $branchLabel !== '' ? $branchLabel : 'Sin sucursal',
            'serie_label' => $seriesLabel !== '' ? $seriesLabel : 'Sin serie',
            'emitido_label' => $row->emitido_at
                ? date('d/m/Y h:i A', strtotime((string) $row->emitido_at))
                : ($row->created_at ? date('d/m/Y h:i A', strtotime((string) $row->created_at)) : 'Sin fecha'),
            'hash_short' => trim((string) ($row->hash ?? '')) !== ''
                ? Str::upper(Str::limit((string) $row->hash, 12, ''))
                : null,
            'pdf_url' => $this->resolvePdfUrl($row->archivo_pdf ?? null),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function resolveSummary(array $filters): array
    {
        $documentsTotal = 0;
        $documentsIssued = 0;
        $documentsPending = 0;
        $documentsCanceled = 0;

        if (Schema::hasTable('documentos_fiscales')) {
            $baseQuery = $this->buildDocumentsQuery($filters);
            $documentsTotal = (int) (clone $baseQuery)->count('df.id');
            $documentsIssued = (int) (clone $baseQuery)->where('df.estado', '=', 'emitido')->count('df.id');
            $documentsPending = (int) (clone $baseQuery)->where('df.estado', '=', 'pendiente')->count('df.id');
            $documentsCanceled = (int) (clone $baseQuery)->where('df.estado', '=', 'anulado')->count('df.id');
        }

        $seriesTotal = 0;
        $seriesActive = 0;
        if (Schema::hasTable('series_correlativos')) {
            $query = DB::table('series_correlativos');
            if (($filters['sucursal_id'] ?? null) !== null) {
                $query->where('sucursal_id', '=', (int) $filters['sucursal_id']);
            }
            $seriesTotal = (int) (clone $query)->count('id');
            $seriesActive = (int) (clone $query)->where('activo', '=', 1)->count('id');
        }

        return [
            'documents_total' => $documentsTotal,
            'documents_issued' => $documentsIssued,
            'documents_pending' => $documentsPending,
            'documents_canceled' => $documentsCanceled,
            'series_total' => $seriesTotal,
            'series_active' => $seriesActive,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveSeries(?int $branchId = null): array
    {
        if (!Schema::hasTable('series_correlativos')) {
            return [];
        }

        $query = DB::table('series_correlativos as sc')
            ->select([
                'sc.id',
                'sc.sucursal_id',
                'sc.terminal',
                'sc.tipo_documento',
                'sc.prefijo',
                'sc.correlativo_actual',
                'sc.longitud',
                'sc.activo',
            ]);

        if (Schema::hasTable('sucursales')) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'sc.sucursal_id');
            $query->addSelect([
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ]);
        } else {
            $query->addSelect([
                DB::raw('NULL as sucursal_codigo'),
                DB::raw('NULL as sucursal_nombre'),
            ]);
        }

        if ($branchId !== null && $branchId > 0) {
            $query->where('sc.sucursal_id', '=', $branchId);
        }

        return $query
            ->orderByDesc('sc.activo')
            ->orderBy('sucursal_nombre')
            ->orderBy('sc.terminal')
            ->limit(8)
            ->get()
            ->map(function (object $row): array {
                $prefix = trim((string) ($row->prefijo ?? ''));
                $terminal = trim((string) ($row->terminal ?? ''));
                $branchCode = trim((string) ($row->sucursal_codigo ?? ''));
                $branchName = trim((string) ($row->sucursal_nombre ?? ''));
                $branchLabel = trim(implode(' | ', array_values(array_filter([$branchCode, $branchName], static fn ($value): bool => $value !== ''))));
                $nextNumber = str_pad(
                    (string) max(0, ((int) ($row->correlativo_actual ?? 0)) + 1),
                    max(1, (int) ($row->longitud ?? 1)),
                    '0',
                    STR_PAD_LEFT
                );

                return [
                    'id' => (int) ($row->id ?? 0),
                    'terminal' => $terminal !== '' ? $terminal : 'Terminal',
                    'tipo_label' => self::DOC_TYPE_LABELS[trim((string) ($row->tipo_documento ?? ''))] ?? 'Documento',
                    'prefijo' => $prefix !== '' ? $prefix : null,
                    'correlativo_actual_label' => number_format((int) ($row->correlativo_actual ?? 0), 0, ',', '.'),
                    'siguiente_label' => ($prefix !== '' ? $prefix . '-' : '') . $nextNumber,
                    'estado_label' => (bool) ($row->activo ?? false) ? 'Activa' : 'Inactiva',
                    'estado_class' => (bool) ($row->activo ?? false) ? 'is-activa' : 'is-inactiva',
                    'sucursal_label' => $branchLabel !== '' ? $branchLabel : 'Sin sucursal',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function documentTypeOptions(): array
    {
        return collect(self::DOC_TYPE_LABELS)
            ->map(static fn (string $label, string $id): array => [
                'id' => $id,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function statusOptions(): array
    {
        return collect(self::STATUS_LABELS)
            ->map(static fn (string $label, string $id): array => [
                'id' => $id,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    private function resolvePdfUrl(mixed $path): ?string
    {
        $value = trim((string) $path);
        if ($value === '') {
            return null;
        }

        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        if (Str::startsWith($value, ['/'])) {
            return url(ltrim($value, '/'));
        }

        if (Str::startsWith($value, ['storage/', 'build/'])) {
            return url($value);
        }

        return url('storage/' . ltrim($value, '/'));
    }
}
