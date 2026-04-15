@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $totalEquipos = count($equipos);
    $equiposConImpresora = collect($equipos)->where('usa_impresora_termica', true)->count();
    $equipos58 = collect($equipos)->where('impresora_ancho_mm', 58)->count();
    $equipos80 = collect($equipos)->where('impresora_ancho_mm', 80)->count();
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Configuracion</p>
        <h1 class="page-title mb-2">Impresoras por equipo POS</h1>
        <p class="page-description mb-0">
            Define que equipo imprime, por cual driver saldra el ticket de venta y como debe responder el cierre de caja en impresion y reporte.
        </p>
    </div>
</section>

<section
    id="printer-config-app"
    class="printer-config-page"
    data-update-url-template="{{ route('config.printers.update', ['equipo' => '__id__']) }}"
    data-test-url-template="{{ route('config.printers.test', ['equipo' => '__id__']) }}"
>
    <div class="printer-config-summary">
        <article class="printer-config-stat">
            <span class="printer-config-stat-label"><i class="bi bi-pc-display-horizontal me-1" aria-hidden="true"></i>Equipos</span>
            <strong>{{ $totalEquipos }}</strong>
            <small>Equipos POS visibles para configurar impresion.</small>
        </article>
        <article class="printer-config-stat">
            <span class="printer-config-stat-label"><i class="bi bi-printer me-1" aria-hidden="true"></i>Con impresora</span>
            <strong>{{ $equiposConImpresora }}</strong>
            <small>Equipos que ya tienen salida termica habilitada.</small>
        </article>
        <article class="printer-config-stat">
            <span class="printer-config-stat-label"><i class="bi bi-receipt me-1" aria-hidden="true"></i>58 mm</span>
            <strong>{{ $equipos58 }}</strong>
            <small>Equipos configurados con ancho fisico de 58 mm.</small>
        </article>
        <article class="printer-config-stat">
            <span class="printer-config-stat-label"><i class="bi bi-receipt-cutoff me-1" aria-hidden="true"></i>80 mm</span>
            <strong>{{ $equipos80 }}</strong>
            <small>Equipos configurados con ancho fisico de 80 mm.</small>
        </article>
    </div>

    <div class="printer-config-shell">
        <aside class="printer-config-sidebar">
            <div class="printer-config-card">
                <div class="printer-config-card-head is-tight">
                    <div>
                        <p class="printer-config-card-kicker mb-1">Equipos</p>
                        <h2 class="printer-config-card-title mb-0">Selecciona una estacion</h2>
                    </div>
                </div>
                <label class="form-label" for="printer_config_search">Buscar equipo</label>
                <input id="printer_config_search" type="search" class="form-control js-printer-search" placeholder="Codigo, nombre o sucursal">
                <div class="printer-config-list js-printer-list" aria-live="polite"></div>
            </div>
        </aside>

        <div class="printer-config-main">
            <form class="printer-config-form js-printer-form" novalidate>
                <input type="hidden" name="equipo_id" class="js-printer-equipo-id">

                <div class="printer-config-card">
                    <div class="printer-config-card-head">
                        <div>
                            <p class="printer-config-card-kicker mb-1">Equipo seleccionado</p>
                            <h2 class="printer-config-card-title mb-1 js-printer-equipo-title">Selecciona un equipo</h2>
                            <p class="printer-config-card-meta mb-0 js-printer-equipo-meta">No hay un equipo activo seleccionado.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn page-btn-soft js-printer-test">
                                <i class="bi bi-printer me-1" aria-hidden="true"></i>
                                Probar impresion
                            </button>
                            <button type="submit" class="btn page-btn-primary js-printer-save">
                                <i class="bi bi-save me-1" aria-hidden="true"></i>
                                Guardar impresora
                            </button>
                        </div>
                    </div>
                    <div class="printer-config-selected js-printer-selected-summary">
                        Selecciona un equipo en la columna izquierda para comenzar.
                    </div>
                </div>

                <div class="printer-config-card">
                    <div class="printer-config-card-head is-tight">
                        <div>
                            <p class="printer-config-card-kicker mb-1">Salida</p>
                            <h3 class="printer-config-subtitle mb-0">Activacion, driver y plantilla</h3>
                        </div>
                    </div>

                    <div class="printer-config-grid printer-config-grid-top">
                        <label class="printer-config-switch-card">
                            <span class="printer-config-switch-head">
                                <i class="bi bi-printer" aria-hidden="true"></i>
                                <span>Usa impresora termica</span>
                            </span>
                            <span class="printer-config-switch-help">Si esta apagado, el equipo no intentara imprimir tickets automaticamente.</span>
                            <span class="form-check form-switch mb-0">
                                <input class="form-check-input js-printer-input" type="checkbox" role="switch" name="usa_impresora_termica">
                            </span>
                        </label>

                        <div class="printer-config-field">
                            <label class="form-label" for="printer_driver">Driver / conexion</label>
                            <select id="printer_driver" class="form-select js-printer-input" name="impresora_driver">
                                <option value="">Selecciona una opcion</option>
                                @foreach ($driverOptions as $driverValue => $driverLabel)
                                    <option value="{{ $driverValue }}">{{ $driverLabel }}</option>
                                @endforeach
                            </select>
                            <small class="form-text-help">Define como el equipo enviara el ticket a la impresora.</small>
                        </div>

                        <div class="printer-config-field">
                            <label class="form-label" for="printer_width">Ancho fisico</label>
                            <select id="printer_width" class="form-select js-printer-input" name="impresora_ancho_mm">
                                <option value="58">58 mm</option>
                                <option value="80">80 mm</option>
                            </select>
                            <small class="form-text-help">Filtra plantillas compatibles y evita mezclar tickets de 58 mm con impresoras de 80 mm, o viceversa.</small>
                        </div>

                        <div class="printer-config-field">
                            <label class="form-label" for="printer_template">Plantilla de ticket</label>
                            <select id="printer_template" class="form-select js-printer-input" name="ticket_plantilla_codigo">
                                <option value="">Selecciona una plantilla</option>
                                @foreach ($templates as $template)
                                    <option value="{{ $template['codigo'] }}">{{ $template['label'] ?? ($template['nombre'] . ' | ' . $template['ancho_mm'] . ' mm') }}</option>
                                @endforeach
                            </select>
                            <small class="form-text-help">La plantilla define ancho, bloques visibles y formato del ticket.</small>
                        </div>
                    </div>
                </div>

                <div class="printer-config-card">
                    <div class="printer-config-card-head is-tight">
                        <div>
                            <p class="printer-config-card-kicker mb-1">Conexion</p>
                            <h3 class="printer-config-subtitle mb-0">Nombre local o parametros de red</h3>
                        </div>
                    </div>

                    <div class="printer-config-grid printer-config-grid-connection">
                        <div class="printer-config-field">
                            <label class="form-label" for="printer_name">Nombre de cola / alias</label>
                            <input id="printer_name" type="text" class="form-control js-printer-input" name="impresora_nombre" maxlength="120" placeholder="Ej: TM-T20III Caja 1">
                            <small class="form-text-help">Obligatorio si trabajas con Cola Windows RAW. Puedes usar el nombre local instalado o una compartida como \\SERVIDOR\TICKET / smb://SERVIDOR/TICKET.</small>
                        </div>

                        <div class="printer-config-field">
                            <label class="form-label" for="printer_host">Host o IP</label>
                            <input id="printer_host" type="text" class="form-control js-printer-input" name="impresora_host" maxlength="120" placeholder="Ej: 192.168.1.40">
                            <small class="form-text-help">Solo aplica cuando el driver es ESC/POS por red.</small>
                        </div>

                        <div class="printer-config-field">
                            <label class="form-label" for="printer_port">
                                Puerto TCP
                                <i class="bi bi-question-circle field-help-icon" data-bs-toggle="tooltip" data-bs-placement="top" title="Rango permitido: 1 a 65535. Puerto comun en impresoras ESC/POS: 9100."></i>
                            </label>
                            <input id="printer_port" type="number" min="1" max="65535" step="1" class="form-control js-printer-input" name="impresora_puerto" data-no-auto-clear placeholder="9100">
                            <small class="form-text-help">Usa 9100 salvo que el fabricante indique otro puerto.</small>
                        </div>
                    </div>
                </div>

                <div class="printer-config-card">
                    <div class="printer-config-card-head is-tight">
                        <div>
                            <p class="printer-config-card-kicker mb-1">Cierre de caja</p>
                            <h3 class="printer-config-subtitle mb-0">Ticket termico y salida del reporte</h3>
                        </div>
                    </div>

                    <div class="printer-config-grid printer-config-grid-top">
                        <div class="printer-config-field">
                            <label class="form-label" for="printer_cash_close_template">Plantilla ticket cierre</label>
                            <select id="printer_cash_close_template" class="form-select js-printer-input" name="cash_close_ticket_plantilla_codigo">
                                <option value="">Usar plantilla sugerida segun ancho</option>
                                @foreach ($cashCloseTemplates as $template)
                                    <option value="{{ $template['codigo'] }}">{{ $template['label'] ?? ($template['nombre'] . ' | ' . $template['ancho_mm'] . ' mm') }}</option>
                                @endforeach
                            </select>
                            <small class="form-text-help">Si lo dejas vacio, el POS tomara la de cierre que mejor coincida con el ancho del equipo.</small>
                        </div>

                        <label class="printer-config-switch-card">
                            <span class="printer-config-switch-head">
                                <i class="bi bi-printer-fill" aria-hidden="true"></i>
                                <span>Imprimir cierre por defecto</span>
                            </span>
                            <span class="printer-config-switch-help">Solo define el valor inicial del modal de cierre; el cajero puede cambiarlo antes de confirmar.</span>
                            <span class="form-check form-switch mb-0">
                                <input class="form-check-input js-printer-input" type="checkbox" role="switch" name="cash_close_auto_print">
                            </span>
                        </label>

                        <div class="printer-config-field">
                            <label class="form-label" for="printer_cash_close_report_mode">Reporte cierre por defecto</label>
                            <select id="printer_cash_close_report_mode" class="form-select js-printer-input" name="cash_close_report_mode">
                                @foreach ($cashCloseReportModes as $modeValue => $modeLabel)
                                    <option value="{{ $modeValue }}">{{ $modeLabel }}</option>
                                @endforeach
                            </select>
                            <small class="form-text-help">El cierre solo permite reporte PDF o Excel (CSV), o desactivarlo.</small>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <aside class="printer-config-aside">
            <div class="printer-config-card">
                <div class="printer-config-card-head is-tight">
                    <div>
                        <p class="printer-config-card-kicker mb-1">Orientacion</p>
                        <h3 class="printer-config-subtitle mb-0">Como pensar esta configuracion</h3>
                    </div>
                </div>
                <ul class="printer-config-help-list mb-0">
                    <li><i class="bi bi-windows" aria-hidden="true"></i><span><strong>Cola Windows RAW:</strong> requiere que la cola exista en Windows y que su datatype sea RAW.</span></li>
                    <li><i class="bi bi-hdd-network" aria-hidden="true"></i><span><strong>ESC/POS por red:</strong> requiere IP fija y puerto TCP de la impresora.</span></li>
                    <li><i class="bi bi-diagram-3" aria-hidden="true"></i><span><strong>Compartida en red:</strong> instalala en Windows o registra una ruta \\SERVIDOR\IMPRESORA / smb://SERVIDOR/IMPRESORA que el servidor pueda consultar.</span></li>
                    <li><i class="bi bi-shield-check" aria-hidden="true"></i><span><strong>Compatibilidad:</strong> el equipo bloquea plantillas de 58 mm en impresoras 80 mm y viceversa.</span></li>
                </ul>
            </div>

            <div class="printer-config-card">
                <div class="printer-config-card-head is-tight">
                    <div>
                        <p class="printer-config-card-kicker mb-1">Resumen tecnico</p>
                        <h3 class="printer-config-subtitle mb-0">Lo que usara el POS</h3>
                    </div>
                </div>
                <div class="printer-config-insight js-printer-insight">
                    Selecciona un equipo para ver aqui el resumen tecnico de impresion.
                </div>
                <div class="printer-config-tech-list js-printer-tech-list"></div>
            </div>

            <div class="printer-config-card">
                <div class="printer-config-card-head is-tight">
                    <div>
                        <p class="printer-config-card-kicker mb-1">Relacion con tickets</p>
                        <h3 class="printer-config-subtitle mb-0">Ventas y cierres</h3>
                    </div>
                </div>
                <p class="printer-config-card-meta mb-3">
                    La plantilla de venta define el ticket emitido al cobrar. La plantilla de cierre define el arqueo termico que puede imprimirse al cerrar caja.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('config.tickets.index') }}" class="btn page-btn-soft">
                        <i class="bi bi-receipt me-1" aria-hidden="true"></i>
                        Abrir tickets termicos
                    </a>
                    <a href="{{ route('config.cash-close-tickets.index') }}" class="btn page-btn-soft">
                        <i class="bi bi-safe2 me-1" aria-hidden="true"></i>
                        Abrir tickets cierre caja
                    </a>
                </div>
            </div>
        </aside>
    </div>
</section>

<script type="application/json" id="printer-config-bootstrap">
{!! json_encode([
    'equipos' => $equipos,
    'templates' => $templates,
    'cashCloseTemplates' => $cashCloseTemplates,
    'driverOptions' => $driverOptions,
    'cashCloseReportModes' => $cashCloseReportModes,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endsection
