<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\MetodoPago;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MetodoPagoController extends Controller
{
    private const ICON_DIRECTORY = 'assets/images/payment-methods';
    private const DEFAULT_ICON = self::ICON_DIRECTORY . '/default.svg';

    /**
     * @var array<string, string>
     */
    private const TYPE_LABELS = [
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'tarjeta' => 'Tarjeta',
        'biopago' => 'BioPago',
        'otro' => 'Otro',
    ];

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = MetodoPago::query()->select([
            'id',
            'nombre',
            'tipo',
            'moneda',
            'icono_path',
            'activo',
            'permite_cambio',
            'usa_en_caja',
            'usa_en_apertura_caja',
            'requiere_declaracion_cierre',
            'participa_arqueo_caja',
            'abre_gaveta',
            'orden_caja',
            'created_at',
        ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('nombre', 'like', "%{$search}%")
                    ->orWhere('tipo', 'like', "%{$search}%")
                    ->orWhere('moneda', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(function (MetodoPago $metodo): array {
            $tipo = trim((string) $metodo->tipo);
            $iconoPath = $this->resolveIconPath($metodo->icono_path);

            return [
                'id' => (int) $metodo->id,
                'nombre' => trim((string) $metodo->nombre),
                'tipo' => $tipo,
                'tipo_label' => self::TYPE_LABELS[$tipo] ?? ucfirst($tipo),
                'moneda' => strtoupper(trim((string) $metodo->moneda)),
                'icono_path' => $iconoPath,
                'icono_url' => asset($iconoPath),
                'activo' => (bool) $metodo->activo,
                'estado' => (bool) $metodo->activo ? 'Activo' : 'Inactivo',
                'permite_cambio' => (bool) ($metodo->permite_cambio ?? false),
                'permite_cambio_label' => (bool) ($metodo->permite_cambio ?? false) ? 'Permitido' : 'No permitido',
                'usa_en_caja' => Schema::hasColumn('metodos_pago', 'usa_en_caja')
                    ? (bool) ($metodo->usa_en_caja ?? true)
                    : true,
                'usa_en_caja_label' => Schema::hasColumn('metodos_pago', 'usa_en_caja') && !(bool) ($metodo->usa_en_caja ?? true)
                    ? 'No'
                    : 'Si',
                'usa_en_apertura_caja' => Schema::hasColumn('metodos_pago', 'usa_en_apertura_caja')
                    ? (bool) ($metodo->usa_en_apertura_caja ?? false)
                    : false,
                'usa_en_apertura_caja_label' => Schema::hasColumn('metodos_pago', 'usa_en_apertura_caja') && (bool) ($metodo->usa_en_apertura_caja ?? false)
                    ? 'Si'
                    : 'No',
                'requiere_declaracion_cierre' => Schema::hasColumn('metodos_pago', 'requiere_declaracion_cierre')
                    ? (bool) ($metodo->requiere_declaracion_cierre ?? false)
                    : false,
                'requiere_declaracion_cierre_label' => Schema::hasColumn('metodos_pago', 'requiere_declaracion_cierre') && (bool) ($metodo->requiere_declaracion_cierre ?? false)
                    ? 'Si'
                    : 'No',
                'participa_arqueo_caja' => Schema::hasColumn('metodos_pago', 'participa_arqueo_caja')
                    ? (bool) ($metodo->participa_arqueo_caja ?? false)
                    : false,
                'participa_arqueo_caja_label' => Schema::hasColumn('metodos_pago', 'participa_arqueo_caja') && (bool) ($metodo->participa_arqueo_caja ?? false)
                    ? 'Si'
                    : 'No',
                'abre_gaveta' => Schema::hasColumn('metodos_pago', 'abre_gaveta')
                    ? (bool) ($metodo->abre_gaveta ?? false)
                    : false,
                'abre_gaveta_label' => Schema::hasColumn('metodos_pago', 'abre_gaveta') && (bool) ($metodo->abre_gaveta ?? false)
                    ? 'Si'
                    : 'No',
                'orden_caja' => Schema::hasColumn('metodos_pago', 'orden_caja')
                    ? (int) ($metodo->orden_caja ?? 0)
                    : 0,
                'creado_el' => optional($metodo->created_at)->format('d/m/Y H:i'),
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'icono_url', 'label' => 'Icono'],
                ['key' => 'nombre', 'label' => 'Metodo de pago'],
                ['key' => 'tipo_label', 'label' => 'Tipo'],
                ['key' => 'moneda', 'label' => 'Moneda'],
                ['key' => 'permite_cambio_label', 'label' => 'Cambio'],
                ['key' => 'usa_en_apertura_caja_label', 'label' => 'Apertura'],
                ['key' => 'requiere_declaracion_cierre_label', 'label' => 'Cierre'],
                ['key' => 'participa_arqueo_caja_label', 'label' => 'Arqueo'],
                ['key' => 'estado', 'label' => 'Estado'],
                ['key' => 'creado_el', 'label' => 'Creado el'],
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

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);

        $iconoPath = self::DEFAULT_ICON;
        if ($request->hasFile('icono')) {
            /** @var UploadedFile $icono */
            $icono = $request->file('icono');
            $iconoPath = $this->storeIcon($icono);
        }
        $operationalFlags = $this->resolveOperationalFlags($payload);

        $metodo = MetodoPago::query()->create([
            'nombre' => trim((string) $payload['nombre']),
            'tipo' => trim((string) $payload['tipo']),
            'moneda' => strtoupper(trim((string) $payload['moneda'])),
            'icono_path' => $iconoPath,
            'activo' => (bool) ($payload['activo'] ?? true),
            'permite_cambio' => $this->resolvePermiteCambio($payload),
            ...$operationalFlags,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Metodo de pago creado correctamente.',
            'data' => ['id' => $metodo->id],
        ], 201);
    }

    public function update(Request $request, MetodoPago $metodoPago): JsonResponse
    {
        $payload = $this->validatePayload($request, $metodoPago);
        $currentIcon = $this->resolveIconPath($metodoPago->icono_path);
        $iconoPath = $currentIcon;

        $forceDefaultIcon = (bool) ($payload['usar_icono_default'] ?? false);
        if ($request->hasFile('icono')) {
            /** @var UploadedFile $icono */
            $icono = $request->file('icono');
            $iconoPath = $this->storeIcon($icono);
            $this->deleteIconIfCustom($currentIcon);
        } elseif ($forceDefaultIcon) {
            $iconoPath = self::DEFAULT_ICON;
            $this->deleteIconIfCustom($currentIcon);
        }
        $operationalFlags = $this->resolveOperationalFlags($payload);

        $metodoPago->fill([
            'nombre' => trim((string) $payload['nombre']),
            'tipo' => trim((string) $payload['tipo']),
            'moneda' => strtoupper(trim((string) $payload['moneda'])),
            'icono_path' => $iconoPath,
            'activo' => (bool) ($payload['activo'] ?? false),
            'permite_cambio' => $this->resolvePermiteCambio($payload),
            ...$operationalFlags,
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Metodo de pago actualizado correctamente.',
        ]);
    }

    public function destroy(MetodoPago $metodoPago): JsonResponse
    {
        $iconoPath = $this->resolveIconPath($metodoPago->icono_path);

        try {
            $metodoPago->delete();
            $this->deleteIconIfCustom($iconoPath);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar el metodo de pago porque tiene registros asociados.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Metodo de pago eliminado correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?MetodoPago $current = null): array
    {
        $nameRule = Rule::unique('metodos_pago', 'nombre')
            ->where(static function ($query) use ($request): void {
                $query
                    ->where('tipo', (string) $request->input('tipo'))
                    ->where('moneda', strtoupper(trim((string) $request->input('moneda'))));
            });

        if ($current !== null) {
            $nameRule = $nameRule->ignore($current->id);
        }

        return $request->validate([
            'nombre' => ['required', 'string', 'max:80', $nameRule],
            'tipo' => ['required', Rule::in(array_keys(self::TYPE_LABELS))],
            'moneda' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'activo' => ['nullable', 'boolean'],
            'permite_cambio' => ['nullable', 'boolean'],
            'usa_en_caja' => ['nullable', 'boolean'],
            'usa_en_apertura_caja' => ['nullable', 'boolean'],
            'requiere_declaracion_cierre' => ['nullable', 'boolean'],
            'participa_arqueo_caja' => ['nullable', 'boolean'],
            'abre_gaveta' => ['nullable', 'boolean'],
            'orden_caja' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'usar_icono_default' => ['nullable', 'boolean'],
            'icono' => ['nullable', 'file', 'max:1024', 'mimetypes:image/png,image/jpeg,image/webp,image/svg+xml,image/gif'],
        ], [
            'nombre.required' => 'El nombre del metodo de pago es obligatorio.',
            'nombre.unique' => 'Ya existe un metodo de pago con ese nombre, tipo y moneda.',
            'tipo.required' => 'Debes seleccionar un tipo de metodo de pago.',
            'tipo.in' => 'El tipo seleccionado no es valido.',
            'moneda.required' => 'La moneda es obligatoria.',
            'moneda.regex' => 'La moneda tiene formato invalido.',
            'icono.max' => 'El icono no debe superar 1 MB.',
            'icono.mimetypes' => 'El icono debe ser PNG, JPG, WEBP, SVG o GIF.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolvePermiteCambio(array $payload): bool
    {
        $tipo = trim((string) ($payload['tipo'] ?? ''));
        if (in_array($tipo, ['tarjeta', 'biopago'], true)) {
            return false;
        }

        return (bool) ($payload['permite_cambio'] ?? false);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function resolveOperationalFlags(array $payload): array
    {
        $tipo = trim((string) ($payload['tipo'] ?? ''));
        $permiteCambio = $this->resolvePermiteCambio($payload);
        $usaEnCaja = (bool) ($payload['usa_en_caja'] ?? true);
        $usaEnApertura = (bool) ($payload['usa_en_apertura_caja'] ?? false);
        $requiereCierre = (bool) ($payload['requiere_declaracion_cierre'] ?? false);
        $participaArqueo = (bool) ($payload['participa_arqueo_caja'] ?? false);
        $abreGaveta = (bool) ($payload['abre_gaveta'] ?? false);

        if ($permiteCambio) {
            $usaEnCaja = true;
            $usaEnApertura = true;
            $requiereCierre = true;
            $participaArqueo = true;
        }

        if ($tipo === 'efectivo') {
            $usaEnCaja = true;
            $abreGaveta = true;
        }

        if (!$usaEnCaja) {
            $usaEnApertura = false;
            $requiereCierre = false;
            $participaArqueo = false;
            $abreGaveta = false;
        }

        if (!$requiereCierre) {
            $participaArqueo = false;
        }

        return [
            'usa_en_caja' => $usaEnCaja,
            'usa_en_apertura_caja' => $usaEnApertura,
            'requiere_declaracion_cierre' => $requiereCierre,
            'participa_arqueo_caja' => $participaArqueo,
            'abre_gaveta' => $abreGaveta,
            'orden_caja' => max(0, (int) ($payload['orden_caja'] ?? 0)),
        ];
    }

    private function resolveIconPath(?string $iconPath): string
    {
        $path = trim((string) $iconPath);
        if ($path === '' || !str_starts_with(str_replace('\\', '/', $path), self::ICON_DIRECTORY . '/')) {
            return self::DEFAULT_ICON;
        }

        return str_replace('\\', '/', $path);
    }

    private function storeIcon(UploadedFile $icon): string
    {
        $directory = public_path(self::ICON_DIRECTORY);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $mime = strtolower((string) $icon->getMimeType());
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            'image/gif' => 'gif',
            default => strtolower((string) $icon->extension()),
        };
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if ($extension === '') {
            $extension = 'png';
        }

        $filename = 'metodo-pago-' . Str::lower(Str::ulid()->toBase32()) . '.' . $extension;
        $icon->move($directory, $filename);

        return self::ICON_DIRECTORY . '/' . $filename;
    }

    private function deleteIconIfCustom(?string $iconPath): void
    {
        $path = $this->resolveIconPath($iconPath);
        if ($path === self::DEFAULT_ICON) {
            return;
        }

        if (!str_starts_with($path, self::ICON_DIRECTORY . '/')) {
            return;
        }

        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
