<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ trim((string) data_get($document ?? [], 'title', 'Venta A4')) }}</title>
    <style>
        :root {
            --sale-a4-ink: #11284f;
            --sale-a4-muted: #5c6f90;
            --sale-a4-border: #d8e4f6;
            --sale-a4-surface: #ffffff;
            --sale-a4-soft: #f6f9ff;
        }

        * { box-sizing: border-box; }

        body.sale-a4-page {
            margin: 0;
            background: #eef3fb;
            color: var(--sale-a4-ink);
            font-family: "Poppins", "Segoe UI", Arial, sans-serif;
        }

        .sale-a4-shell {
            min-height: 100vh;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }

        .sale-a4-toolbar {
            width: min(100%, 960px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.95rem 1rem;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.94);
            box-shadow: 0 18px 42px rgba(15, 23, 42, 0.12);
        }

        .sale-a4-toolbar-copy small {
            display: block;
            color: var(--sale-a4-muted);
        }

        .sale-a4-toolbar strong {
            color: var(--sale-a4-ink);
        }

        .sale-a4-toolbar-actions button {
            border: 0;
            border-radius: 999px;
            padding: 0.7rem 1rem;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            color: #ffffff;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        }

        .sale-a4-paper {
            width: min(100%, 210mm);
            background: var(--sale-a4-surface);
            border-radius: 24px;
            padding: 14mm 12mm;
            box-shadow: 0 24px 48px rgba(15, 23, 42, 0.14);
        }

        .sale-a4-head,
        .sale-a4-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(280px, 0.8fr);
            gap: 1rem;
            align-items: start;
        }

        .sale-a4-head {
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--sale-a4-border);
        }

        .sale-a4-kicker {
            margin: 0 0 0.2rem;
            color: var(--sale-a4-muted);
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .sale-a4-title {
            margin: 0;
            font-size: 1.7rem;
            line-height: 1.05;
            color: var(--sale-a4-ink);
        }

        .sale-a4-company {
            margin-top: 0.6rem;
            display: grid;
            gap: 0.2rem;
            color: var(--sale-a4-muted);
            font-size: 0.92rem;
        }

        .sale-a4-docbox,
        .sale-a4-chip,
        .sale-a4-summary-card,
        .sale-a4-note-item {
            border: 1px solid var(--sale-a4-border);
            border-radius: 18px;
            background: linear-gradient(180deg, #ffffff 0%, var(--sale-a4-soft) 100%);
            padding: 0.9rem 1rem;
        }

        .sale-a4-docbox,
        .sale-a4-chip,
        .sale-a4-summary-card,
        .sale-a4-note-item {
            display: grid;
            gap: 0.32rem;
        }

        .sale-a4-chip-grid,
        .sale-a4-summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .sale-a4-chip span,
        .sale-a4-summary-card span {
            color: var(--sale-a4-muted);
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .sale-a4-chip strong,
        .sale-a4-summary-card strong,
        .sale-a4-docbox strong,
        .sale-a4-note-item strong {
            color: var(--sale-a4-ink);
            font-size: 0.98rem;
            line-height: 1.12;
        }

        .sale-a4-chip small,
        .sale-a4-summary-card small,
        .sale-a4-note-item small {
            color: var(--sale-a4-muted);
            font-size: 0.78rem;
            line-height: 1.4;
        }

        .sale-a4-section {
            margin-top: 1rem;
            display: grid;
            gap: 0.75rem;
        }

        .sale-a4-section h2 {
            margin: 0;
            font-size: 1rem;
            color: var(--sale-a4-ink);
        }

        .sale-a4-table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        .sale-a4-table thead th {
            padding: 0.7rem 0.8rem;
            background: #edf4ff;
            color: #214271;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            text-align: left;
            border-bottom: 1px solid var(--sale-a4-border);
        }

        .sale-a4-table tbody td {
            padding: 0.72rem 0.8rem;
            border-bottom: 1px solid #e7eef9;
            color: #274166;
            font-size: 0.86rem;
            vertical-align: top;
        }

        .sale-a4-table td.is-right,
        .sale-a4-table th.is-right {
            text-align: right;
        }

        .sale-a4-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 0.28rem 0.65rem;
            font-size: 0.74rem;
            font-weight: 700;
            color: #ffffff;
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
        }

        .sale-a4-badge.is-warning {
            background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
        }

        .sale-a4-badge.is-danger {
            background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
        }

        .sale-a4-note-list {
            display: grid;
            gap: 0.55rem;
        }

        @media (max-width: 960px) {
            .sale-a4-shell { padding: 0.85rem; }
            .sale-a4-toolbar,
            .sale-a4-head,
            .sale-a4-layout,
            .sale-a4-chip-grid,
            .sale-a4-summary-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }

            html,
            body.sale-a4-page {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .sale-a4-shell {
                min-height: auto !important;
                padding: 0 !important;
                gap: 0 !important;
                display: block !important;
            }

            .sale-a4-toolbar { display: none !important; }

            .sale-a4-paper {
                width: 100% !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
@php
    $documentData = is_array($document ?? null) ? $document : [];
    $company = is_array($documentData['company'] ?? null) ? $documentData['company'] : [];
    $sale = is_array($documentData['sale'] ?? null) ? $documentData['sale'] : [];
    $detailData = is_array($detail ?? null) ? $detail : [];
    $documents = is_array($detailData['documents'] ?? null) ? $detailData['documents'] : [];
    $notes = is_array($detailData['notes'] ?? null) ? $detailData['notes'] : [];
    $credit = is_array($detailData['credit'] ?? null) ? $detailData['credit'] : null;
    $items = is_array($sale['items'] ?? null) ? $sale['items'] : [];
    $payments = is_array($sale['payments'] ?? null) ? $sale['payments'] : [];
    $status = trim((string) ($detailData['sale']['estado'] ?? $sale['estado'] ?? 'emitida'));
    $statusLabel = trim((string) ($detailData['sale']['estado_label'] ?? $sale['estado_label'] ?? ucfirst($status)));
    $statusClass = match ($status) {
        'anulada' => 'is-danger',
        'vigente', 'pendiente' => 'is-warning',
        default => '',
    };
    $formatMoney = static fn ($amount, $currency = 'VES') => trim((string) $currency) . ' ' . number_format((float) $amount, 2, ',', '.');
    $formatDate = static function ($value): string {
        $raw = trim((string) $value);
        if ($raw === '') {
            return 'Sin fecha';
        }

        try {
            return \Illuminate\Support\Carbon::parse($raw)->format('d/m/Y H:i');
        } catch (\Throwable) {
            return $raw;
        }
    };
@endphp
<body
    class="sale-a4-page"
    data-sale-a4-auto-print="{{ !empty($autoprint) ? '1' : '0' }}"
>
    <main class="sale-a4-shell">
        @if (empty($embedded))
            <div class="sale-a4-toolbar">
                <div class="sale-a4-toolbar-copy">
                    <small>Impresion de compra</small>
                    <strong>{{ trim((string) ($sale['documento_numero'] ?? 'Venta')) }}</strong>
                </div>
                <div class="sale-a4-toolbar-actions">
                    <button type="button" onclick="window.print()">Imprimir A4</button>
                </div>
            </div>
        @endif

        <article class="sale-a4-paper">
            <header class="sale-a4-head">
                <div>
                    <p class="sale-a4-kicker">Compra</p>
                    <h1 class="sale-a4-title">{{ trim((string) ($sale['documento_numero'] ?? 'Venta')) }}</h1>
                    <div class="sale-a4-company">
                        <strong>{{ trim((string) ($company['nombre_comercial'] ?? 'Empresa')) }}</strong>
                        @if (trim((string) ($company['razon_social'] ?? '')) !== '')
                            <span>{{ trim((string) $company['razon_social']) }}</span>
                        @endif
                        @if (trim((string) ($company['documento_fiscal'] ?? '')) !== '')
                            <span>{{ trim((string) $company['documento_fiscal']) }}</span>
                        @endif
                        @if (trim((string) ($company['direccion_fiscal'] ?? '')) !== '')
                            <span>{{ trim((string) $company['direccion_fiscal']) }}</span>
                        @endif
                    </div>
                </div>

                <div class="sale-a4-docbox">
                    <span class="sale-a4-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                    <strong>{{ $formatDate($sale['fecha_label'] ?? $detailData['sale']['fecha'] ?? null) }}</strong>
                    <small>Cliente: {{ trim((string) ($sale['customer'] ?? $detailData['sale']['cliente_nombre'] ?? 'Cliente')) }}</small>
                    <small>Sucursal: {{ trim((string) ($sale['branch'] ?? $detailData['sale']['sucursal_label'] ?? 'Sin sucursal')) }}</small>
                    <small>Cajero: {{ trim((string) ($sale['cashier'] ?? $detailData['sale']['usuario_label'] ?? 'Sistema')) }}</small>
                </div>
            </header>

            <section class="sale-a4-section">
                <div class="sale-a4-chip-grid">
                    <article class="sale-a4-chip">
                        <span>Documento cliente</span>
                        <strong>{{ trim((string) ($detailData['sale']['cliente_rif'] ?? 'Sin documento')) }}</strong>
                        <small>Identificacion asociada a la compra.</small>
                    </article>
                    <article class="sale-a4-chip">
                        <span>Tipo documento</span>
                        <strong>{{ trim((string) ($sale['tipo_documento'] ?? $detailData['sale']['tipo_documento'] ?? 'ticket')) }}</strong>
                        <small>Formato comercial registrado para la venta.</small>
                    </article>
                    <article class="sale-a4-chip">
                        <span>Total compra</span>
                        <strong>{{ $formatMoney($sale['total'] ?? 0, $sale['currency'] ?? 'VES') }}</strong>
                        <small>Subtotal {{ $formatMoney($sale['subtotal'] ?? 0, $sale['currency'] ?? 'VES') }}</small>
                    </article>
                    <article class="sale-a4-chip">
                        <span>Totales impuestos</span>
                        <strong>IVA {{ $formatMoney($sale['iva'] ?? 0, $sale['currency'] ?? 'VES') }}</strong>
                        <small>IGTF {{ $formatMoney($sale['igtf'] ?? 0, $sale['currency'] ?? 'VES') }}</small>
                    </article>
                </div>
            </section>

            <div class="sale-a4-layout">
                <section class="sale-a4-section">
                    <h2>Detalle de articulos</h2>
                    <table class="sale-a4-table">
                        <thead>
                            <tr>
                                <th>Articulo</th>
                                <th>SKU</th>
                                <th class="is-right">Cantidad</th>
                                <th class="is-right">Unitario</th>
                                <th class="is-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr>
                                    <td>{{ trim((string) ($item['name'] ?? $item['descripcion'] ?? 'Item')) }}</td>
                                    <td>{{ trim((string) ($item['sku'] ?? 'N/D')) }}</td>
                                    <td class="is-right">{{ number_format((float) ($item['qty'] ?? $item['cantidad'] ?? 0), 2, ',', '.') }}</td>
                                    <td class="is-right">{{ $formatMoney($item['unit_price_display'] ?? $item['precio_unitario'] ?? 0, $sale['currency'] ?? 'VES') }}</td>
                                    <td class="is-right">{{ $formatMoney($item['total'] ?? 0, $sale['currency'] ?? 'VES') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">No hay articulos registrados para esta compra.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>

                <aside class="sale-a4-section">
                    <div class="sale-a4-summary-grid">
                        <article class="sale-a4-summary-card">
                            <span>Pagos</span>
                            <strong>{{ count($payments) }}</strong>
                            <small>Movimientos asociados a la compra.</small>
                        </article>
                        <article class="sale-a4-summary-card">
                            <span>Credito</span>
                            <strong>{{ $credit ? $formatMoney($credit['saldo_usd'] ?? 0, 'USD') : 'No aplica' }}</strong>
                            <small>{{ $credit ? trim((string) ($credit['estado_label'] ?? $credit['estado'] ?? 'Vigente')) : 'Venta sin credito asociado.' }}</small>
                        </article>
                    </div>
                </aside>
            </div>

            <section class="sale-a4-section">
                <h2>Pagos y movimientos</h2>
                <table class="sale-a4-table">
                    <thead>
                        <tr>
                            <th>Metodo</th>
                            <th>Referencia</th>
                            <th>Fecha</th>
                            <th class="is-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td>{{ trim((string) ($payment['name'] ?? $payment['metodo_pago'] ?? 'Pago')) }}</td>
                                <td>{{ trim((string) ($payment['reference'] ?? $payment['referencia'] ?? 'N/D')) }}</td>
                                <td>{{ $formatDate($payment['fecha'] ?? null) }}</td>
                                <td class="is-right">{{ $formatMoney($payment['amount'] ?? $payment['monto'] ?? 0, $payment['currency'] ?? $payment['moneda'] ?? ($sale['currency'] ?? 'VES')) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">No hay pagos registrados para esta compra.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            @if ($documents !== [] || $notes !== [])
                <section class="sale-a4-section">
                    <h2>Documentos y notas relacionadas</h2>
                    <div class="sale-a4-note-list">
                        @foreach ($documents as $doc)
                            <article class="sale-a4-note-item">
                                <strong>{{ trim((string) ($doc['correlativo'] ?? ('Documento #' . ($doc['id'] ?? 0)))) }}</strong>
                                <small>{{ trim((string) ($doc['tipo'] ?? 'Documento')) }} | {{ trim((string) ($doc['estado'] ?? 'pendiente')) }} | {{ $doc['emitido_at'] ? $formatDate($doc['emitido_at']) : 'Sin emision' }}</small>
                            </article>
                        @endforeach
                        @foreach ($notes as $note)
                            <article class="sale-a4-note-item">
                                <strong>{{ trim((string) ($note['motivo'] ?? ('Nota #' . ($note['id'] ?? 0)))) }}</strong>
                                <small>{{ trim((string) ($note['tipo'] ?? 'nota')) }} | {{ trim((string) ($note['estado'] ?? 'registrada')) }} | {{ $formatMoney($note['monto'] ?? 0, $note['moneda'] ?? 'VES') }}</small>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </article>
    </main>

    <script>
        (() => {
            if (String(document.body?.dataset?.saleA4AutoPrint || '0') !== '1') {
                return;
            }

            const printPage = () => {
                window.setTimeout(() => window.print(), 220);
            };

            if (document.readyState === 'complete') {
                printPage();
                return;
            }

            window.addEventListener('load', printPage, { once: true });
        })();
    </script>
</body>
</html>
