import React, { useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';

function DashboardApp({ userName }) {
    const [updatedAt, setUpdatedAt] = useState(new Date());

    const kpis = useMemo(() => {
        return [
            { title: 'Ventas del dia', value: '128', trend: '+14%', tone: 'up' },
            { title: 'Facturas emitidas', value: '36', trend: '+8%', tone: 'up' },
            { title: 'Stock critico', value: '19', trend: '-3%', tone: 'down' },
            { title: 'Notas pendientes', value: '2', trend: '0%', tone: 'flat' },
        ];
    }, []);

    const channels = useMemo(() => {
        return [
            { label: 'Mostrador', value: 56, className: 'is-primary' },
            { label: 'Despacho', value: 28, className: 'is-info' },
            { label: 'Credito', value: 16, className: 'is-warning' },
        ];
    }, []);

    const activity = useMemo(() => {
        return [
            { title: 'Factura F-004129 emitida', time: 'Hace 3 min', status: 'ok' },
            { title: 'Pendon compuesto reservado', time: 'Hace 11 min', status: 'ok' },
            { title: 'Stock bajo en vinil mate', time: 'Hace 21 min', status: 'warn' },
            { title: 'Ajuste de tasa de cambio', time: 'Hace 36 min', status: 'info' },
        ];
    }, []);

    const orders = useMemo(() => {
        return [
            { doc: 'F-004129', customer: 'Corporacion Atlas', amount: '$1,240.00', status: 'Emitida' },
            { doc: 'F-004128', customer: 'Industrias Pixel', amount: '$820.00', status: 'Emitida' },
            { doc: 'F-004127', customer: 'Marketing Dos', amount: '$310.00', status: 'Borrador' },
            { doc: 'F-004126', customer: 'Punto Norte', amount: '$150.00', status: 'Emitida' },
        ];
    }, []);

    const refresh = () => setUpdatedAt(new Date());

    return (
        <section className="analytics-layout">
            <article className="panel-card panel-main">
                <div className="panel-head">
                    <div>
                        <p className="panel-kicker mb-1">Bienvenido, {userName}</p>
                        <h3 className="panel-title mb-0">Rendimiento general</h3>
                    </div>
                    <button type="button" className="btn page-btn-soft" onClick={refresh}>
                        Actualizar
                    </button>
                </div>

                <div className="kpi-grid">
                    {kpis.map((item) => (
                        <article className="kpi-card" key={item.title}>
                            <p className="kpi-title mb-1">{item.title}</p>
                            <p className="kpi-value mb-2">{item.value}</p>
                            <span className={`kpi-trend ${item.tone === 'up' ? 'is-up' : item.tone === 'down' ? 'is-down' : 'is-flat'}`}>
                                {item.trend}
                            </span>
                        </article>
                    ))}
                </div>

                <div className="channel-breakdown">
                    <h4 className="channel-title">Canales de facturacion</h4>
                    {channels.map((channel) => (
                        <div key={channel.label} className="channel-item">
                            <div className="d-flex justify-content-between align-items-center mb-1">
                                <span>{channel.label}</span>
                                <strong>{channel.value}%</strong>
                            </div>
                            <div className="channel-track">
                                <div className={`channel-bar ${channel.className}`} style={{ width: `${channel.value}%` }} />
                            </div>
                        </div>
                    ))}
                </div>

                <p className="panel-footnote mb-0">
                    Ultima actualizacion: {updatedAt.toLocaleString('es-VE')}
                </p>
            </article>

            <article className="panel-card panel-side">
                <h3 className="panel-title mb-3">Actividad reciente</h3>
                <ul className="activity-list">
                    {activity.map((event) => (
                        <li key={event.title}>
                            <span className={`activity-dot is-${event.status}`} />
                            <div>
                                <p className="mb-0 activity-title">{event.title}</p>
                                <small className="activity-time">{event.time}</small>
                            </div>
                        </li>
                    ))}
                </ul>
            </article>

            <article className="panel-card panel-wide">
                <div className="d-flex justify-content-between align-items-center mb-3">
                    <h3 className="panel-title mb-0">Ultimas facturas</h3>
                    <span className="panel-chip">Tiempo real</span>
                </div>
                <div className="table-responsive">
                    <table className="table analytics-table mb-0">
                        <thead>
                            <tr>
                                <th>Documento</th>
                                <th>Cliente</th>
                                <th>Monto</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            {orders.map((order) => (
                                <tr key={order.doc}>
                                    <td>{order.doc}</td>
                                    <td>{order.customer}</td>
                                    <td>{order.amount}</td>
                                    <td>
                                        <span className={`table-status ${order.status === 'Emitida' ? 'is-success' : 'is-neutral'}`}>
                                            {order.status}
                                        </span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    );
}

const rootNode = document.getElementById('dashboard-root');

if (rootNode) {
    const userName = rootNode.dataset.userName || 'Operador';
    createRoot(rootNode).render(<DashboardApp userName={userName} />);
}
