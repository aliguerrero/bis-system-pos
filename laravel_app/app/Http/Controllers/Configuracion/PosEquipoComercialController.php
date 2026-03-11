<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PosEquipoComercialController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const DRIVER_LABELS = [
        'ninguno' => 'Sin integracion',
        'biopago_bdv' => 'BioPago BDV',
    ];

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
    ) {
    }

    public function list(Request $request): JsonResponse
    {
        if (!Schema::hasTable('pos_equipos')) {
            return response()->json([
                'columns' => [],
                'rows' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                ],
                'filters' => [
                    'q' => '',
                ],
            ]);
        }

        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));
        $columns = array_flip(Schema::getColumnListing('pos_equipos'));

        $query = DB::table('pos_equipos as e')
            ->select([
                'e.id',
                'e.codigo',
                'e.nombre',
                'e.sucursal_id',
                'e.activo',
                'e.created_at',
            ]);

        foreach (['nombre_visible', 'usa_caja_registradora', 'apertura_automatica', 'integracion_driver', 'estado'] as $column) {
            if (isset($columns[$column])) {
                $query->addSelect('e.' . $column);
            }
        }

        if (Schema::hasTable('sucursales')) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'e.sucursal_id');
            $query->addSelect([
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ]);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search, $columns): void {
                $builder
                    ->where('e.codigo', 'like', '%' . $search . '%')
                    ->orWhere('e.nombre', 'like', '%' . $search . '%');

                if (isset($columns['nombre_visible'])) {
                    $builder->orWhere('e.nombre_visible', 'like', '%' . $search . '%');
                }
            });
        }

        $paginator = $query
            ->orderByDesc('e.activo')
            ->orderBy('e.nombre')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(function (object $row) use ($columns): array {
            $nombreVisible = isset($columns['nombre_visible']) ? trim((string) ($row->nombre_visible ?? '')) : '';
            $nombre = $nombreVisible !== '' ? $nombreVisible : trim((string) ($row->nombre ?? ''));
            $driver = isset($columns['integracion_driver']) ? trim((string) ($row->integracion_driver ?? '')) : '';
            $sucursal = trim((string) (($row->sucursal_codigo ?? '') . ' | ' . ($row->sucursal_nombre ?? '')));

            return [
                'id' => (int) $row->id,
                'codigo' => trim((string) ($row->codigo ?? '')),
                'nombre' => $nombre,
                'nombre_base' => trim((string) ($row->nombre ?? '')),
                'usa_caja_registradora' => isset($columns['usa_caja_registradora'])
                    ? (bool) ($row->usa_caja_registradora ?? true)
                    : true,
                'usa_caja_registradora_label' => isset($columns['usa_caja_registradora']) && !(bool) ($row->usa_caja_registradora ?? true)
                    ? 'No'
                    : 'Si',
                'apertura_automatica' => isset($columns['apertura_automatica'])
                    ? (bool) ($row->apertura_automatica ?? false)
                    : false,
                'apertura_automatica_label' => isset($columns['apertura_automatica']) && (bool) ($row->apertura_automatica ?? false)
                    ? 'Activa'
                    : 'Manual',
                'integracion_driver' => $driver !== '' ? $driver : 'ninguno',
                'integracion_driver_label' => self::DRIVER_LABELS[$driver !== '' ? $driver : 'ninguno'] ?? Str::headline($driver),
                'activo' => (bool) ($row->activo ?? true),
                'estado' => (bool) ($row->activo ?? true) ? 'Activo' : 'Inactivo',
                'sucursal_label' => trim($sucursal, ' |') !== '' ? trim($sucursal, ' |') : 'Sin sucursal',
                'creado_el' => $row->created_at ? date('d/m/Y H:i', strtotime((string) $row->created_at)) : null,
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'codigo', 'label' => 'Equipo'],
                ['key' => 'sucursal_label', 'label' => 'Sucursal'],
                ['key' => 'usa_caja_registradora_label', 'label' => 'Caja'],
                ['key' => 'apertura_automatica_label', 'label' => 'Apertura'],
                ['key' => 'integracion_driver_label', 'label' => 'Driver'],
                ['key' => 'estado', 'label' => 'Estado'],
            ],
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'q' => $search,
            ],
        ]);
    }

    public function update(Request $request, int $equipo): JsonResponse
    {
        if (!Schema::hasTable('pos_equipos')) {
            return response()->json([
                'ok' => false,
                'message' => 'La tabla de equipos POS no existe.',
            ], 409);
        }

        $payload = $request->validate([
            'usa_caja_registradora' => ['nullable', 'boolean'],
            'apertura_automatica' => ['nullable', 'boolean'],
            'integracion_driver' => ['nullable', Rule::in(array_keys(self::DRIVER_LABELS))],
        ], [
            'integracion_driver.in' => 'El driver seleccionado no es valido.',
        ]);

        $updated = $this->equipoRegistry->updateCommercialSettings(
            $equipo,
            [
                'usa_caja_registradora' => (bool) ($payload['usa_caja_registradora'] ?? false),
                'apertura_automatica' => (bool) ($payload['apertura_automatica'] ?? false),
                'integracion_driver' => isset($payload['integracion_driver']) && trim((string) $payload['integracion_driver']) !== ''
                    ? trim((string) $payload['integracion_driver'])
                    : null,
            ],
            $request->user() ? (int) $request->user()->id : null
        );

        if ($updated === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo POS no existe o no pudo actualizarse.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Configuracion comercial del equipo actualizada.',
            'data' => $updated,
        ]);
    }
}
