const initConfiguracionMaestrasModule = (scope = document) => {
    const root = scope instanceof HTMLElement && scope.id === 'master-config-app'
        ? scope
        : scope.querySelector('#master-config-app');

if (root) {
    if (root.dataset.masterConfigReady === '1') return;
    root.dataset.masterConfigReady = '1';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const urls = {
        data: root.dataset.dataUrl || '',
        sucursales: {
            list: root.dataset.sucursalListUrl || '',
            store: root.dataset.sucursalStoreUrl || '',
            update: root.dataset.sucursalUpdateUrlTemplate || '',
            destroy: root.dataset.sucursalDeleteUrlTemplate || '',
        },
        almacenes: {
            list: root.dataset.almacenListUrl || '',
            store: root.dataset.almacenStoreUrl || '',
            update: root.dataset.almacenUpdateUrlTemplate || '',
            destroy: root.dataset.almacenDeleteUrlTemplate || '',
            branches: root.dataset.almacenSucursalesUrl || '',
        },
        impuestos: {
            list: root.dataset.impuestoListUrl || '',
            store: root.dataset.impuestoStoreUrl || '',
            update: root.dataset.impuestoUpdateUrlTemplate || '',
            destroy: root.dataset.impuestoDeleteUrlTemplate || '',
        },
        igtfReglas: {
            list: root.dataset.igtfListUrl || '',
            store: root.dataset.igtfStoreUrl || '',
            update: root.dataset.igtfUpdateUrlTemplate || '',
            destroy: root.dataset.igtfDeleteUrlTemplate || '',
        },
        series: {
            list: root.dataset.seriesListUrl || '',
            store: root.dataset.seriesStoreUrl || '',
            update: root.dataset.seriesUpdateUrlTemplate || '',
            destroy: root.dataset.seriesDeleteUrlTemplate || '',
            branches: root.dataset.seriesSucursalesUrl || '',
        },
        tasas: {
            list: root.dataset.tasasListUrl || '',
            store: root.dataset.tasasStoreUrl || '',
            update: root.dataset.tasasUpdateUrlTemplate || '',
            destroy: root.dataset.tasasDeleteUrlTemplate || '',
            auto: root.dataset.tasasAutoUrl || '',
        },
        metodos: {
            list: root.dataset.metodoListUrl || '',
            options: root.dataset.metodoOptionsUrl || '',
            store: root.dataset.metodoStoreUrl || '',
            update: root.dataset.metodoUpdateUrlTemplate || '',
            destroy: root.dataset.metodoDeleteUrlTemplate || '',
        },
        cuentasFinancieras: {
            list: root.dataset.cuentaFinancieraListUrl || '',
            options: root.dataset.cuentaFinancieraOptionsUrl || '',
            store: root.dataset.cuentaFinancieraStoreUrl || '',
            update: root.dataset.cuentaFinancieraUpdateUrlTemplate || '',
            destroy: root.dataset.cuentaFinancieraDeleteUrlTemplate || '',
        },
        posEquipos: {
            list: root.dataset.posEquipoListUrl || '',
            update: root.dataset.posEquipoUpdateUrlTemplate || '',
        },
        biopago: {
            list: root.dataset.biopagoListUrl || '',
            options: root.dataset.biopagoOptionsUrl || '',
            store: root.dataset.biopagoStoreUrl || '',
            update: root.dataset.biopagoUpdateUrlTemplate || '',
            destroy: root.dataset.biopagoDeleteUrlTemplate || '',
        },
        categorias: {
            list: root.dataset.categoriaListUrl || '',
            store: root.dataset.categoriaStoreUrl || '',
            update: root.dataset.categoriaUpdateUrlTemplate || '',
            destroy: root.dataset.categoriaDeleteUrlTemplate || '',
        },
        listas: {
            list: root.dataset.listaListUrl || '',
            store: root.dataset.listaStoreUrl || '',
            update: root.dataset.listaUpdateUrlTemplate || '',
            destroy: root.dataset.listaDeleteUrlTemplate || '',
        },
    };

    const ui = {
        tableButtons: Array.from(root.querySelectorAll('.js-master-table-btn')),
        tabsTrack: root.querySelector('.js-master-tabs-track'),
        tableSelect: root.querySelector('.js-master-table-select'),
        title: root.querySelector('.js-master-title'),
        description: root.querySelector('.js-master-description'),
        thead: root.querySelector('.js-master-thead'),
        tbody: root.querySelector('.js-master-tbody'),
        tableWrap: root.querySelector('.master-table-wrap'),
        mobileCards: root.querySelector('.js-master-mobile-cards'),
        pagination: root.querySelector('.js-master-pagination'),
        search: root.querySelector('.js-master-search'),
        refresh: root.querySelector('.js-master-refresh'),
        create: root.querySelector('.js-master-create'),
        statsWrap: root.querySelector('.js-master-sucursal-stats'),
        statTotal: root.querySelector('.js-master-stat-total'),
        statActive: root.querySelector('.js-master-stat-active'),
        statInactive: root.querySelector('.js-master-stat-inactive'),
    };

    const sucModalEl = document.getElementById('masterSucursalModal');
    const sucModal = sucModalEl ? new bootstrap.Modal(sucModalEl) : null;
    const suc = {
        form: sucModalEl?.querySelector('.js-master-sucursal-form'),
        title: sucModalEl?.querySelector('.js-master-sucursal-modal-title'),
        submit: sucModalEl?.querySelector('.js-master-sucursal-submit'),
        id: sucModalEl?.querySelector('.js-master-sucursal-id'),
        codigo: sucModalEl?.querySelector('.js-master-sucursal-codigo'),
        nombre: sucModalEl?.querySelector('.js-master-sucursal-nombre'),
        direccion: sucModalEl?.querySelector('.js-master-sucursal-direccion'),
        activo: sucModalEl?.querySelector('.js-master-sucursal-activo'),
        errCodigo: sucModalEl?.querySelector('.js-master-error-codigo'),
        errNombre: sucModalEl?.querySelector('.js-master-error-nombre'),
        errDireccion: sucModalEl?.querySelector('.js-master-error-direccion'),
    };

    const almModalEl = document.getElementById('masterAlmacenModal');
    const almModal = almModalEl ? new bootstrap.Modal(almModalEl) : null;
    const alm = {
        form: almModalEl?.querySelector('.js-master-almacen-form'),
        title: almModalEl?.querySelector('.js-master-almacen-modal-title'),
        submit: almModalEl?.querySelector('.js-master-almacen-submit'),
        id: almModalEl?.querySelector('.js-master-almacen-id'),
        sucursal: almModalEl?.querySelector('.js-master-almacen-sucursal'),
        codigo: almModalEl?.querySelector('.js-master-almacen-codigo'),
        nombre: almModalEl?.querySelector('.js-master-almacen-nombre'),
        direccion: almModalEl?.querySelector('.js-master-almacen-direccion'),
        activo: almModalEl?.querySelector('.js-master-almacen-activo'),
        errSucursal: almModalEl?.querySelector('.js-master-almacen-error-sucursal_id'),
        errCodigo: almModalEl?.querySelector('.js-master-almacen-error-codigo'),
        errNombre: almModalEl?.querySelector('.js-master-almacen-error-nombre'),
        errDireccion: almModalEl?.querySelector('.js-master-almacen-error-direccion'),
    };
    const impModalEl = document.getElementById('masterImpuestoModal');
    const impModal = impModalEl ? new bootstrap.Modal(impModalEl) : null;
    const imp = {
        form: impModalEl?.querySelector('.js-master-impuesto-form'),
        title: impModalEl?.querySelector('.js-master-impuesto-modal-title'),
        submit: impModalEl?.querySelector('.js-master-impuesto-submit'),
        id: impModalEl?.querySelector('.js-master-impuesto-id'),
        nombre: impModalEl?.querySelector('.js-master-impuesto-nombre'),
        tipo: impModalEl?.querySelector('.js-master-impuesto-tipo'),
        porcentaje: impModalEl?.querySelector('.js-master-impuesto-porcentaje'),
        activo: impModalEl?.querySelector('.js-master-impuesto-activo'),
        errNombre: impModalEl?.querySelector('.js-master-impuesto-error-nombre'),
        errTipo: impModalEl?.querySelector('.js-master-impuesto-error-tipo'),
        errPorcentaje: impModalEl?.querySelector('.js-master-impuesto-error-porcentaje'),
    };
    const igtfModalEl = document.getElementById('masterIgtfModal');
    const igtfModal = igtfModalEl ? new bootstrap.Modal(igtfModalEl) : null;
    const igtf = {
        form: igtfModalEl?.querySelector('.js-master-igtf-form'),
        title: igtfModalEl?.querySelector('.js-master-igtf-modal-title'),
        submit: igtfModalEl?.querySelector('.js-master-igtf-submit'),
        id: igtfModalEl?.querySelector('.js-master-igtf-id'),
        nombre: igtfModalEl?.querySelector('.js-master-igtf-nombre'),
        porcentaje: igtfModalEl?.querySelector('.js-master-igtf-porcentaje'),
        moneda: igtfModalEl?.querySelector('.js-master-igtf-moneda'),
        vigenciaInicio: igtfModalEl?.querySelector('.js-master-igtf-vigencia-inicio'),
        vigenciaFin: igtfModalEl?.querySelector('.js-master-igtf-vigencia-fin'),
        descripcion: igtfModalEl?.querySelector('.js-master-igtf-descripcion'),
        activo: igtfModalEl?.querySelector('.js-master-igtf-activo'),
        errNombre: igtfModalEl?.querySelector('.js-master-igtf-error-nombre'),
        errPorcentaje: igtfModalEl?.querySelector('.js-master-igtf-error-porcentaje'),
        errMoneda: igtfModalEl?.querySelector('.js-master-igtf-error-moneda'),
        errVigenciaInicio: igtfModalEl?.querySelector('.js-master-igtf-error-vigencia_inicio'),
        errVigenciaFin: igtfModalEl?.querySelector('.js-master-igtf-error-vigencia_fin'),
        errDescripcion: igtfModalEl?.querySelector('.js-master-igtf-error-descripcion'),
    };
    const serieModalEl = document.getElementById('masterSerieModal');
    const serieModal = serieModalEl ? new bootstrap.Modal(serieModalEl) : null;
    const serie = {
        form: serieModalEl?.querySelector('.js-master-serie-form'),
        title: serieModalEl?.querySelector('.js-master-serie-modal-title'),
        submit: serieModalEl?.querySelector('.js-master-serie-submit'),
        id: serieModalEl?.querySelector('.js-master-serie-id'),
        sucursal: serieModalEl?.querySelector('.js-master-serie-sucursal'),
        terminal: serieModalEl?.querySelector('.js-master-serie-terminal'),
        tipo: serieModalEl?.querySelector('.js-master-serie-tipo'),
        prefijo: serieModalEl?.querySelector('.js-master-serie-prefijo'),
        correlativo: serieModalEl?.querySelector('.js-master-serie-correlativo'),
        longitud: serieModalEl?.querySelector('.js-master-serie-longitud'),
        preview: serieModalEl?.querySelector('.js-master-serie-preview'),
        activo: serieModalEl?.querySelector('.js-master-serie-activo'),
        errSucursal: serieModalEl?.querySelector('.js-master-serie-error-sucursal_id'),
        errTerminal: serieModalEl?.querySelector('.js-master-serie-error-terminal'),
        errTipo: serieModalEl?.querySelector('.js-master-serie-error-tipo_documento'),
        errPrefijo: serieModalEl?.querySelector('.js-master-serie-error-prefijo'),
        errCorrelativo: serieModalEl?.querySelector('.js-master-serie-error-correlativo_actual'),
        errLongitud: serieModalEl?.querySelector('.js-master-serie-error-longitud'),
    };
    const tasaModalEl = document.getElementById('masterTasaModal');
    const tasaModal = tasaModalEl ? new bootstrap.Modal(tasaModalEl) : null;
    const tasa = {
        form: tasaModalEl?.querySelector('.js-master-tasa-form'),
        title: tasaModalEl?.querySelector('.js-master-tasa-modal-title'),
        submit: tasaModalEl?.querySelector('.js-master-tasa-submit'),
        id: tasaModalEl?.querySelector('.js-master-tasa-id'),
        monedaOrigen: tasaModalEl?.querySelector('.js-master-tasa-moneda-origen'),
        monedaDestino: tasaModalEl?.querySelector('.js-master-tasa-moneda-destino'),
        valor: tasaModalEl?.querySelector('.js-master-tasa-valor'),
        fuente: tasaModalEl?.querySelector('.js-master-tasa-fuente'),
        fecha: tasaModalEl?.querySelector('.js-master-tasa-fecha'),
        aprobado: tasaModalEl?.querySelector('.js-master-tasa-aprobado'),
        provider: tasaModalEl?.querySelector('.js-master-tasa-provider'),
        vigenciaHoras: tasaModalEl?.querySelector('.js-master-tasa-vigencia-horas'),
        providerConfig: tasaModalEl?.querySelector('.js-master-tasa-provider-config'),
        autoRun: tasaModalEl?.querySelector('.js-master-tasa-auto-run'),
        autoInfo: tasaModalEl?.querySelector('.js-master-tasa-auto-info'),
        errMonedaOrigen: tasaModalEl?.querySelector('.js-master-tasa-error-moneda_origen'),
        errMonedaDestino: tasaModalEl?.querySelector('.js-master-tasa-error-moneda_destino'),
        errValor: tasaModalEl?.querySelector('.js-master-tasa-error-valor'),
        errFuente: tasaModalEl?.querySelector('.js-master-tasa-error-fuente'),
        errFecha: tasaModalEl?.querySelector('.js-master-tasa-error-fecha'),
        errVigenciaHoras: tasaModalEl?.querySelector('.js-master-tasa-error-vigencia_horas'),
        errProviderConfig: tasaModalEl?.querySelector('.js-master-tasa-error-proveedor_config_json'),
    };
    const catModalEl = document.getElementById('masterCategoriaModal');
    const catModal = catModalEl ? new bootstrap.Modal(catModalEl) : null;
    const cat = {
        form: catModalEl?.querySelector('.js-master-categoria-form'),
        title: catModalEl?.querySelector('.js-master-categoria-modal-title'),
        submit: catModalEl?.querySelector('.js-master-categoria-submit'),
        id: catModalEl?.querySelector('.js-master-categoria-id'),
        nombre: catModalEl?.querySelector('.js-master-categoria-nombre'),
        descripcion: catModalEl?.querySelector('.js-master-categoria-descripcion'),
        activo: catModalEl?.querySelector('.js-master-categoria-activo'),
        errNombre: catModalEl?.querySelector('.js-master-categoria-error-nombre'),
        errDescripcion: catModalEl?.querySelector('.js-master-categoria-error-descripcion'),
    };
    const listaModalEl = document.getElementById('masterListaPrecioModal');
    const listaModal = listaModalEl ? new bootstrap.Modal(listaModalEl) : null;
    const lista = {
        form: listaModalEl?.querySelector('.js-master-lista-form'),
        title: listaModalEl?.querySelector('.js-master-lista-modal-title'),
        submit: listaModalEl?.querySelector('.js-master-lista-submit'),
        id: listaModalEl?.querySelector('.js-master-lista-id'),
        nombre: listaModalEl?.querySelector('.js-master-lista-nombre'),
        moneda: listaModalEl?.querySelector('.js-master-lista-moneda'),
        descripcion: listaModalEl?.querySelector('.js-master-lista-descripcion'),
        activo: listaModalEl?.querySelector('.js-master-lista-activo'),
        errNombre: listaModalEl?.querySelector('.js-master-lista-error-nombre'),
        errMoneda: listaModalEl?.querySelector('.js-master-lista-error-moneda'),
        errDescripcion: listaModalEl?.querySelector('.js-master-lista-error-descripcion'),
    };
    const cuentaModalEl = document.getElementById('masterCuentaFinancieraModal');
    const cuentaModal = cuentaModalEl ? new bootstrap.Modal(cuentaModalEl) : null;
    const cuenta = {
        form: cuentaModalEl?.querySelector('.js-master-cuenta-form'),
        title: cuentaModalEl?.querySelector('.js-master-cuenta-modal-title'),
        submit: cuentaModalEl?.querySelector('.js-master-cuenta-submit'),
        id: cuentaModalEl?.querySelector('.js-master-cuenta-id'),
        nombre: cuentaModalEl?.querySelector('.js-master-cuenta-nombre'),
        institucion: cuentaModalEl?.querySelector('.js-master-cuenta-institucion'),
        tipo: cuentaModalEl?.querySelector('.js-master-cuenta-tipo'),
        moneda: cuentaModalEl?.querySelector('.js-master-cuenta-moneda'),
        currencyNote: cuentaModalEl?.querySelector('.js-master-cuenta-currency-note'),
        titular: cuentaModalEl?.querySelector('.js-master-cuenta-titular'),
        documento: cuentaModalEl?.querySelector('.js-master-cuenta-documento'),
        numero: cuentaModalEl?.querySelector('.js-master-cuenta-numero'),
        telefono: cuentaModalEl?.querySelector('.js-master-cuenta-telefono'),
        email: cuentaModalEl?.querySelector('.js-master-cuenta-email'),
        descripcion: cuentaModalEl?.querySelector('.js-master-cuenta-descripcion'),
        saldoInicial: cuentaModalEl?.querySelector('.js-master-cuenta-saldo-inicial'),
        saldoActualPreview: cuentaModalEl?.querySelector('.js-master-cuenta-saldo-actual-preview'),
        saldoActualNote: cuentaModalEl?.querySelector('.js-master-cuenta-saldo-actual-note'),
        permiteNegativo: cuentaModalEl?.querySelector('.js-master-cuenta-permite-negativo'),
        activo: cuentaModalEl?.querySelector('.js-master-cuenta-activo'),
        metodosList: cuentaModalEl?.querySelector('.js-master-cuenta-metodos-list'),
        errNombre: cuentaModalEl?.querySelector('.js-master-cuenta-error-nombre'),
        errInstitucion: cuentaModalEl?.querySelector('.js-master-cuenta-error-institucion'),
        errTipo: cuentaModalEl?.querySelector('.js-master-cuenta-error-tipo_cuenta'),
        errMoneda: cuentaModalEl?.querySelector('.js-master-cuenta-error-moneda'),
        errTitular: cuentaModalEl?.querySelector('.js-master-cuenta-error-titular'),
        errDocumento: cuentaModalEl?.querySelector('.js-master-cuenta-error-documento_titular'),
        errNumero: cuentaModalEl?.querySelector('.js-master-cuenta-error-numero_cuenta'),
        errTelefono: cuentaModalEl?.querySelector('.js-master-cuenta-error-telefono'),
        errEmail: cuentaModalEl?.querySelector('.js-master-cuenta-error-email'),
        errDescripcion: cuentaModalEl?.querySelector('.js-master-cuenta-error-descripcion'),
        errSaldoInicial: cuentaModalEl?.querySelector('.js-master-cuenta-error-saldo_inicial'),
        errMetodosPago: cuentaModalEl?.querySelector('.js-master-cuenta-error-metodos_pago'),
    };
    const metodoModalEl = document.getElementById('masterMetodoPagoModal');
    const metodoModal = metodoModalEl ? new bootstrap.Modal(metodoModalEl) : null;
    const metodo = {
        form: metodoModalEl?.querySelector('.js-master-metodo-form'),
        title: metodoModalEl?.querySelector('.js-master-metodo-modal-title'),
        submit: metodoModalEl?.querySelector('.js-master-metodo-submit'),
        id: metodoModalEl?.querySelector('.js-master-metodo-id'),
        nombre: metodoModalEl?.querySelector('.js-master-metodo-nombre'),
        tipo: metodoModalEl?.querySelector('.js-master-metodo-tipo'),
        moneda: metodoModalEl?.querySelector('.js-master-metodo-moneda'),
        currencyNote: metodoModalEl?.querySelector('.js-master-metodo-currency-note'),
        icono: metodoModalEl?.querySelector('.js-master-metodo-icono'),
        usarIconoDefault: metodoModalEl?.querySelector('.js-master-metodo-icono-default'),
        activo: metodoModalEl?.querySelector('.js-master-metodo-activo'),
        permiteCambio: metodoModalEl?.querySelector('.js-master-metodo-permite-cambio'),
        usaEnCaja: metodoModalEl?.querySelector('.js-master-metodo-usa-caja'),
        usaEnAperturaCaja: metodoModalEl?.querySelector('.js-master-metodo-apertura-caja'),
        requiereCierreCaja: metodoModalEl?.querySelector('.js-master-metodo-cierre-caja'),
        participaArqueoCaja: metodoModalEl?.querySelector('.js-master-metodo-arqueo-caja'),
        abreGaveta: metodoModalEl?.querySelector('.js-master-metodo-abre-gaveta'),
        ordenCaja: metodoModalEl?.querySelector('.js-master-metodo-orden-caja'),
        cuentasList: metodoModalEl?.querySelector('.js-master-metodo-cuentas-list'),
        preview: metodoModalEl?.querySelector('.js-master-metodo-icono-preview'),
        previewText: metodoModalEl?.querySelector('.js-master-metodo-icono-preview-text'),
        errNombre: metodoModalEl?.querySelector('.js-master-metodo-error-nombre'),
        errTipo: metodoModalEl?.querySelector('.js-master-metodo-error-tipo'),
        errMoneda: metodoModalEl?.querySelector('.js-master-metodo-error-moneda'),
        errIcono: metodoModalEl?.querySelector('.js-master-metodo-error-icono'),
        errCuentasFinancieras: metodoModalEl?.querySelector('.js-master-metodo-error-cuentas_financieras'),
    };
    const posEquipoModalEl = document.getElementById('masterPosEquipoModal');
    const posEquipoModal = posEquipoModalEl ? new bootstrap.Modal(posEquipoModalEl) : null;
    const posEquipo = {
        form: posEquipoModalEl?.querySelector('.js-master-pos-equipo-form'),
        title: posEquipoModalEl?.querySelector('.js-master-pos-equipo-modal-title'),
        submit: posEquipoModalEl?.querySelector('.js-master-pos-equipo-submit'),
        id: posEquipoModalEl?.querySelector('.js-master-pos-equipo-id'),
        codigo: posEquipoModalEl?.querySelector('.js-master-pos-equipo-codigo'),
        nombre: posEquipoModalEl?.querySelector('.js-master-pos-equipo-nombre'),
        usaCaja: posEquipoModalEl?.querySelector('.js-master-pos-equipo-caja'),
        aperturaAuto: posEquipoModalEl?.querySelector('.js-master-pos-equipo-auto'),
        driver: posEquipoModalEl?.querySelector('.js-master-pos-equipo-driver'),
        errDriver: posEquipoModalEl?.querySelector('.js-master-pos-equipo-error-integracion_driver'),
    };
    const biopagoModalEl = document.getElementById('masterBiopagoModal');
    const biopagoModal = biopagoModalEl ? new bootstrap.Modal(biopagoModalEl) : null;
    const biopago = {
        form: biopagoModalEl?.querySelector('.js-master-biopago-form'),
        title: biopagoModalEl?.querySelector('.js-master-biopago-modal-title'),
        submit: biopagoModalEl?.querySelector('.js-master-biopago-submit'),
        id: biopagoModalEl?.querySelector('.js-master-biopago-id'),
        nombre: biopagoModalEl?.querySelector('.js-master-biopago-nombre'),
        ambito: biopagoModalEl?.querySelector('.js-master-biopago-ambito'),
        sucursalWrap: biopagoModalEl?.querySelector('.js-master-biopago-sucursal-wrap'),
        equipoWrap: biopagoModalEl?.querySelector('.js-master-biopago-equipo-wrap'),
        sucursal: biopagoModalEl?.querySelector('.js-master-biopago-sucursal'),
        equipo: biopagoModalEl?.querySelector('.js-master-biopago-equipo'),
        proveedor: biopagoModalEl?.querySelector('.js-master-biopago-proveedor'),
        modo: biopagoModalEl?.querySelector('.js-master-biopago-modo'),
        timeout: biopagoModalEl?.querySelector('.js-master-biopago-timeout'),
        cierre: biopagoModalEl?.querySelector('.js-master-biopago-cierre'),
        afiliacion: biopagoModalEl?.querySelector('.js-master-biopago-afiliacion'),
        terminal: biopagoModalEl?.querySelector('.js-master-biopago-terminal'),
        merchant: biopagoModalEl?.querySelector('.js-master-biopago-merchant'),
        apiBase: biopagoModalEl?.querySelector('.js-master-biopago-api-base'),
        apiUsuario: biopagoModalEl?.querySelector('.js-master-biopago-api-usuario'),
        apiClave: biopagoModalEl?.querySelector('.js-master-biopago-api-clave'),
        limpiarCredenciales: biopagoModalEl?.querySelector('.js-master-biopago-limpiar-credenciales'),
        observaciones: biopagoModalEl?.querySelector('.js-master-biopago-observaciones'),
        fallback: biopagoModalEl?.querySelector('.js-master-biopago-fallback'),
        activo: biopagoModalEl?.querySelector('.js-master-biopago-activo'),
        errNombre: biopagoModalEl?.querySelector('.js-master-biopago-error-nombre'),
        errAmbito: biopagoModalEl?.querySelector('.js-master-biopago-error-ambito'),
        errSucursal: biopagoModalEl?.querySelector('.js-master-biopago-error-sucursal_id'),
        errEquipo: biopagoModalEl?.querySelector('.js-master-biopago-error-equipo_id'),
        errProveedor: biopagoModalEl?.querySelector('.js-master-biopago-error-proveedor'),
        errModo: biopagoModalEl?.querySelector('.js-master-biopago-error-modo'),
        errTimeout: biopagoModalEl?.querySelector('.js-master-biopago-error-timeout_segundos'),
        errCierre: biopagoModalEl?.querySelector('.js-master-biopago-error-cierre_operativo_hora'),
        errAfiliacion: biopagoModalEl?.querySelector('.js-master-biopago-error-afiliacion_codigo'),
        errTerminal: biopagoModalEl?.querySelector('.js-master-biopago-error-terminal_codigo'),
        errMerchant: biopagoModalEl?.querySelector('.js-master-biopago-error-merchant_codigo'),
        errApiBase: biopagoModalEl?.querySelector('.js-master-biopago-error-api_base_url'),
        errApiUsuario: biopagoModalEl?.querySelector('.js-master-biopago-error-api_usuario'),
        errApiClave: biopagoModalEl?.querySelector('.js-master-biopago-error-api_clave'),
        errObservaciones: biopagoModalEl?.querySelector('.js-master-biopago-error-observaciones'),
    };

    let currentKey = root.dataset.defaultKey || (ui.tableButtons[0]?.dataset.key || null);
    let currentPage = 1;
    let currentSearch = '';
    let requestToken = 0;
    let searchTimeout = null;
    let sucRows = new Map();
    let almRows = new Map();
    let impRows = new Map();
    let igtfRows = new Map();
    let serieRows = new Map();
    let tasaRows = new Map();
    let catRows = new Map();
    let listaRows = new Map();
    let cuentaRows = new Map();
    let metodoRows = new Map();
    let posEquipoRows = new Map();
    let biopagoRows = new Map();
    let almBranches = [];
    let serieBranches = [];
    let tasaCurrencies = [];
    let tasaProviders = [];
    let financialCurrencyOptions = [];
    let metodoOptions = [];
    let cuentaOptions = [];
    let cuentasFinancierasReady = true;
    let cuentasFinancierasUnavailableMessage = '';
    let biopagoOptions = { loaded: false, sucursales: [], equipos: [], defaults: { timeout_segundos: 30, cierre_operativo_hora: '23:00', proveedor: 'BDV' } };
    let metodoPreviewObjectUrl = null;
    const defaultMetodoIconPath = 'assets/images/payment-methods/default.svg';
    const appBaseUrl = String(root.dataset.appBaseUrl || window.location.origin).replace(/\/+$/, '');
    const defaultMetodoIconUrl = String(root.dataset.metodoDefaultIconUrl || `${appBaseUrl}/${defaultMetodoIconPath}`);

    const alerts = () => window.BISAlerts || null;
    const notify = (type, message) => {
        if (!message) return;
        const a = alerts();
        if (a?.toast) return a.toast(type, message);
        if (a?.modal) return a.modal({ type: type === 'error' ? 'error' : 'info', title: type === 'error' ? 'Error' : 'Notificacion', message });
    };
    const confirmAction = async (cfg = {}) => {
        const a = alerts();
        if (!a?.confirm) return false;
        const r = await a.confirm({
            icon: cfg.icon || 'question',
            title: cfg.title || 'Confirmar accion',
            text: cfg.text || 'Deseas continuar?',
            showCancelButton: true,
            confirmButtonText: cfg.confirmButtonText || 'Si, continuar',
            cancelButtonText: cfg.cancelButtonText || 'Cancelar',
            confirmButtonColor: '#111827',
            cancelButtonColor: '#6b7280',
        });
        return Boolean(r?.isConfirmed);
    };

    const e = (v) => String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');

    const setCreateButton = (key) => {
        if (!(ui.create instanceof HTMLButtonElement)) return;
        const cfg = {
            sucursales: { icon: 'bi-building-add', title: 'Nueva sucursal' },
            almacenes: { icon: 'bi-box-seam', title: 'Nuevo almacen' },
            impuestos: { icon: 'bi-percent', title: 'Nuevo impuesto' },
            igtf_reglas: { icon: 'bi-shield-check', title: 'Nueva regla IGTF' },
            series_correlativos: { icon: 'bi-123', title: 'Nueva serie' },
            tasas_cambio: { icon: 'bi-currency-exchange', title: 'Nueva tasa' },
            producto_categorias: { icon: 'bi-tags', title: 'Nueva categoria' },
            listas_precios: { icon: 'bi-cash-stack', title: 'Nueva lista de precios' },
            cuentas_financieras: { icon: 'bi-bank', title: 'Nueva cuenta financiera' },
            metodos_pago: { icon: 'bi-credit-card-2-front', title: 'Nuevo metodo de pago' },
            biopago_configuraciones: { icon: 'bi-fingerprint', title: 'Nueva configuracion BioPago' },
        }[key];
        if (!cfg) {
            ui.create.classList.add('d-none');
            ui.create.innerHTML = '';
            ui.create.removeAttribute('title');
            ui.create.removeAttribute('aria-label');
            ui.create.disabled = false;
            return;
        }
        ui.create.classList.remove('d-none');
        ui.create.disabled = false;
        ui.create.title = cfg.title;
        ui.create.setAttribute('aria-label', cfg.title);
        ui.create.innerHTML = `<i class="bi ${cfg.icon}" aria-hidden="true"></i>`;
    };
    const activateButton = (key) => {
        ui.tableButtons.forEach((button) => {
            const isActive = button.dataset.key === key;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
    };
    const scrollActiveTableIntoView = (key) => {
        if (!(ui.tabsTrack instanceof HTMLElement) || !key) return;
        const activeButton = ui.tableButtons.find((button) => button.dataset.key === key);
        if (!(activeButton instanceof HTMLElement)) return;
        activeButton.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest',
            inline: 'center',
        });
    };
    const syncTableSelect = (key) => {
        if (ui.tableSelect instanceof HTMLSelectElement) {
            ui.tableSelect.value = key || '';
        }
    };
    const setMobileCardsMode = (enabled) => {
        root.classList.toggle('is-mobile-card-mode', Boolean(enabled));
        if (!enabled && ui.mobileCards) {
            ui.mobileCards.innerHTML = '';
        }
    };

    const setStatsVisible = (show) => ui.statsWrap?.classList.toggle('d-none', !show);
    const setStats = (payload, rows) => {
        if (!ui.statTotal) return;
        const total = Number(payload?.pagination?.total || 0);
        const act = rows.reduce((n, r) => n + (r?.activo ? 1 : 0), 0);
        ui.statTotal.textContent = String(total);
        if (ui.statActive) ui.statActive.textContent = String(act);
        if (ui.statInactive) ui.statInactive.textContent = String(Math.max(0, rows.length - act));
    };

    const setLoading = (cols = 1) => {
        if (!ui.tbody) return;
        ui.tbody.innerHTML = `<tr><td colspan="${Math.max(1, cols)}" class="py-4 text-muted">Cargando datos...</td></tr>`;
        if (ui.mobileCards && root.classList.contains('is-mobile-card-mode')) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">Cargando datos...</div>';
        }
    };

    const renderPagination = (p) => {
        if (!ui.pagination) return;
        const page = Number(p?.current_page || 1);
        const total = Number(p?.last_page || 1);
        if (total <= 1) {
            ui.pagination.innerHTML = '';
            return;
        }
        const from = Math.max(1, page - 2);
        const to = Math.min(total, page + 2);
        const pages = [];
        for (let i = from; i <= to; i += 1) {
            pages.push(`<button type="button" class="master-page-btn ${i === page ? 'is-active' : ''}" data-page="${i}">${i}</button>`);
        }
        ui.pagination.innerHTML = `
            <button type="button" class="master-page-btn" data-page="${Math.max(1, page - 1)}" ${page <= 1 ? 'disabled' : ''} aria-label="Pagina anterior" title="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            ${pages.join('')}
            <button type="button" class="master-page-btn" data-page="${Math.min(total, page + 1)}" ${page >= total ? 'disabled' : ''} aria-label="Pagina siguiente" title="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="master-page-info">Pagina ${page} de ${total}</span>
        `;
    };

    const renderGeneric = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(false);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        cuentaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        const cols = Array.isArray(payload.columns) ? payload.columns : [];
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        if (ui.title && payload.table?.label) ui.title.textContent = payload.table.label;
        if (ui.description && payload.table?.description) ui.description.textContent = payload.table.description;
        ui.thead.innerHTML = `<tr>${cols.map((c) => `<th>${e(c)}</th>`).join('')}</tr>`;
        if (!rows.length) {
            ui.tbody.innerHTML = `<tr><td colspan="${Math.max(1, cols.length)}" class="py-4 text-muted">Sin registros para mostrar.</td></tr>`;
            return;
        }
        ui.tbody.innerHTML = rows.map((row) => `<tr>${cols.map((c) => `<td>${row[c] === null || row[c] === undefined || row[c] === '' ? '<span class="master-empty">-</span>' : e(typeof row[c] === 'object' ? JSON.stringify(row[c]) : row[c])}</td>`).join('')}</tr>`).join('');
    };
    const renderSucCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay sucursales registradas.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(r.codigo ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-building" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-geo-alt" aria-hidden="true"></i>${e(r.direccion ?? '-')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-calendar3" aria-hidden="true"></i>${e(r.creada_el ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-sucursal-edit" data-id="${r.id}" title="Editar sucursal" aria-label="Editar sucursal">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-sucursal-delete" data-id="${r.id}" title="Eliminar sucursal" aria-label="Eliminar sucursal">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderAlmCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay almacenes registrados.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(r.codigo ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-box-seam" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-diagram-3" aria-hidden="true"></i>${e(r.sucursal ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-geo-alt" aria-hidden="true"></i>${e(r.direccion ?? '-')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-calendar3" aria-hidden="true"></i>${e(r.creado_el ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-almacen-edit" data-id="${r.id}" title="Editar almacen" aria-label="Editar almacen">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-almacen-delete" data-id="${r.id}" title="Eliminar almacen" aria-label="Eliminar almacen">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderImpCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay impuestos registrados.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-percent" aria-hidden="true"></i>${e(r.porcentaje_label ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-diagram-2" aria-hidden="true"></i>${e(r.tipo_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-calendar3" aria-hidden="true"></i>${e(r.creado_el ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-impuesto-edit" data-id="${r.id}" title="Editar impuesto" aria-label="Editar impuesto">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-impuesto-delete" data-id="${r.id}" title="Eliminar impuesto" aria-label="Eliminar impuesto">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderIgtfCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay reglas IGTF registradas.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-percent" aria-hidden="true"></i>${e(r.porcentaje_label ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-shield-check" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-cash-coin" aria-hidden="true"></i>${e(r.moneda ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-calendar-range" aria-hidden="true"></i>${e(r.vigencia_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-journal-text" aria-hidden="true"></i>${e(r.descripcion ?? 'Sin descripcion')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-igtf-edit" data-id="${r.id}" title="Editar regla IGTF" aria-label="Editar regla IGTF">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-igtf-delete" data-id="${r.id}" title="Eliminar regla IGTF" aria-label="Eliminar regla IGTF">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderSerieCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay series registradas.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(r.terminal ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-file-earmark-text" aria-hidden="true"></i>${e(r.tipo_documento_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-building" aria-hidden="true"></i>${e(r.sucursal ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-hash" aria-hidden="true"></i>${e(r.siguiente_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-123" aria-hidden="true"></i>Actual: ${e(r.correlativo_actual_label ?? '0')} | Longitud: ${e(r.longitud ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-serie-edit" data-id="${r.id}" title="Editar serie" aria-label="Editar serie">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-serie-delete" data-id="${r.id}" title="Eliminar serie" aria-label="Eliminar serie">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderTasaCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay tasas de cambio registradas.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-currency-exchange" aria-hidden="true"></i>${e(r.par ?? '-')}</span>
                    <span class="table-status ${r.aprobado ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-coin" aria-hidden="true"></i>${e(r.valor_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-calendar-date" aria-hidden="true"></i>${e(r.fecha_label ?? '-')} | ${e(r.actualizada_label ?? 'N/D')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-cpu" aria-hidden="true"></i>${e(r.provider_label ?? 'Manual')} | Vigencia: ${e(String(r.vigencia_horas ?? 24))}h</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-database-gear" aria-hidden="true"></i>${e(r.fuente ?? 'Manual')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-tasa-edit" data-id="${r.id}" title="Editar tasa" aria-label="Editar tasa">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-tasa-delete" data-id="${r.id}" title="Eliminar tasa" aria-label="Eliminar tasa">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderCatCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay categorias de productos registradas.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-tags" aria-hidden="true"></i>${e(r.nombre ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-diagram-2" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-journal-text" aria-hidden="true"></i>${e(r.descripcion ?? 'Sin descripcion')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-calendar3" aria-hidden="true"></i>${e(r.creado_el ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-categoria-edit" data-id="${r.id}" title="Editar categoria" aria-label="Editar categoria">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-categoria-delete" data-id="${r.id}" title="Eliminar categoria" aria-label="Eliminar categoria">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderListaCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay listas de precios registradas.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-cash-stack" aria-hidden="true"></i>${e(r.moneda ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-journals" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-boxes" aria-hidden="true"></i>${e(r.items_label ?? '0 productos')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-journal-text" aria-hidden="true"></i>${e(r.descripcion ?? 'Sin descripcion')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-calendar3" aria-hidden="true"></i>${e(r.creado_el ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-lista-edit" data-id="${r.id}" title="Editar lista de precios" aria-label="Editar lista de precios">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-lista-delete" data-id="${r.id}" title="Eliminar lista de precios" aria-label="Eliminar lista de precios">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderCuentaCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay cuentas financieras registradas.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-bank" aria-hidden="true"></i>${e(r.moneda ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-bank2" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-buildings" aria-hidden="true"></i>${e(r.institucion || 'Sin institucion')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-wallet2" aria-hidden="true"></i>Saldo: ${e(r.moneda ?? '')} ${e(r.saldo_actual_label ?? '0,00')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i>${e(r.metodos_pago_label ?? 'Sin metodos')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-calendar3" aria-hidden="true"></i>${e(r.creado_el ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-cuenta-edit" data-id="${r.id}" title="Editar cuenta financiera" aria-label="Editar cuenta financiera">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-cuenta-delete" data-id="${r.id}" title="Eliminar cuenta financiera" aria-label="Eliminar cuenta financiera">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderMetodoCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay metodos de pago registrados.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-payment-chip">
                        <img src="${e(r.icono_url || '')}" class="master-payment-icon" alt="Icono ${e(r.nombre ?? 'metodo')}">
                        <span>${e(r.tipo_label ?? '-')}</span>
                    </span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-currency-dollar" aria-hidden="true"></i>${e(r.moneda ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>Cambio: ${e(r.permite_cambio_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>Apertura: ${e(r.usa_en_apertura_caja_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Cierre: ${e(r.requiere_declaracion_cierre_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-clipboard2-check" aria-hidden="true"></i>Arqueo: ${e(r.participa_arqueo_caja_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-bank" aria-hidden="true"></i>${e(r.cuentas_financieras_label ?? 'Sin cuentas')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-calendar3" aria-hidden="true"></i>${e(r.creado_el ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-metodo-edit" data-id="${r.id}" title="Editar metodo de pago" aria-label="Editar metodo de pago">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-metodo-delete" data-id="${r.id}" title="Eliminar metodo de pago" aria-label="Eliminar metodo de pago">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderPosEquipoCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay equipos POS registrados.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-pc-display" aria-hidden="true"></i>${e(r.codigo ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-pc-display-horizontal" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-building" aria-hidden="true"></i>${e(r.sucursal_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-cash-coin" aria-hidden="true"></i>Caja: ${e(r.usa_caja_registradora_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-lightning-charge" aria-hidden="true"></i>Apertura: ${e(r.apertura_automatica_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-diagram-3" aria-hidden="true"></i>${e(r.integracion_driver_label ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-pos-equipo-edit" data-id="${r.id}" title="Editar configuracion comercial del equipo" aria-label="Editar configuracion comercial del equipo">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };
    const renderBiopagoCards = (rows) => {
        if (!ui.mobileCards) return;
        if (!rows.length) {
            ui.mobileCards.innerHTML = '<div class="master-mobile-empty">No hay configuraciones BioPago registradas.</div>';
            return;
        }
        ui.mobileCards.innerHTML = rows.map((r) => `
            <article class="master-mobile-card">
                <div class="master-mobile-card-head">
                    <span class="master-code-chip"><i class="bi bi-fingerprint" aria-hidden="true"></i>${e(r.modo_label ?? '-')}</span>
                    <span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}">${e(r.estado ?? 'N/A')}</span>
                </div>
                <p class="master-mobile-card-title mb-1"><i class="bi bi-fingerprint" aria-hidden="true"></i>${e(r.nombre ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-diagram-3" aria-hidden="true"></i>${e(r.alcance_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-1"><i class="bi bi-shield-lock" aria-hidden="true"></i>${e(r.has_credentials_label ?? '-')}</p>
                <p class="master-mobile-card-meta mb-0"><i class="bi bi-clock" aria-hidden="true"></i>${e(r.timeout_label ?? '-')}</p>
                <div class="master-mobile-card-actions">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-biopago-edit" data-id="${r.id}" title="Editar configuracion BioPago" aria-label="Editar configuracion BioPago">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-biopago-delete" data-id="${r.id}" title="Eliminar configuracion BioPago" aria-label="Eliminar configuracion BioPago">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        `).join('');
    };

    const renderSuc = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(true);
        setMobileCardsMode(true);
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Sucursales';
        if (ui.description) ui.description.textContent = 'Gestiona las sedes operativas del sistema sin salir de Configuracion.';
        ui.thead.innerHTML = '<tr><th>Codigo</th><th>Sucursal</th><th>Direccion</th><th>Estado</th><th>Creada el</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        sucRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderSucCards(rows);
        setStats(payload, rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay sucursales registradas.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td><span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(r.codigo ?? '-')}</span></td>
                <td><div class="master-branch-name"><i class="bi bi-building" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div></td>
                <td><div class="master-branch-address"><i class="bi bi-geo-alt" aria-hidden="true"></i><span>${e(r.direccion ?? '-')}</span></div></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td>${e(r.creada_el ?? '-')}</td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-sucursal-edit" data-id="${r.id}" title="Editar sucursal"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-sucursal-delete" data-id="${r.id}" title="Eliminar sucursal"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };

    const renderAlm = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Almacenes';
        if (ui.description) ui.description.textContent = 'Administra los almacenes por sucursal para controlar inventario.';
        ui.thead.innerHTML = '<tr><th>Codigo</th><th>Almacen</th><th>Sucursal</th><th>Direccion</th><th>Estado</th><th>Creado el</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        almRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderAlmCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">No hay almacenes registrados.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td><span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(r.codigo ?? '-')}</span></td>
                <td><div class="master-branch-name"><i class="bi bi-box-seam" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div></td>
                <td><div class="master-branch-name"><i class="bi bi-diagram-3" aria-hidden="true"></i><span>${e(r.sucursal ?? '-')}</span></div></td>
                <td><div class="master-branch-address"><i class="bi bi-geo-alt" aria-hidden="true"></i><span>${e(r.direccion ?? '-')}</span></div></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td>${e(r.creado_el ?? '-')}</td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-almacen-edit" data-id="${r.id}" title="Editar almacen"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-almacen-delete" data-id="${r.id}" title="Eliminar almacen"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderImp = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Impuestos';
        if (ui.description) ui.description.textContent = 'Configura tasas e impuestos fiscales aplicables en facturacion.';
        ui.thead.innerHTML = '<tr><th>Impuesto</th><th>Tipo</th><th>Tasa</th><th>Estado</th><th>Creado el</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        impRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderImpCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay impuestos registrados.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td><div class="master-branch-name"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div></td>
                <td>${e(r.tipo_label ?? '-')}</td>
                <td><span class="master-code-chip"><i class="bi bi-percent" aria-hidden="true"></i>${e(r.porcentaje_label ?? '-')}</span></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td>${e(r.creado_el ?? '-')}</td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-impuesto-edit" data-id="${r.id}" title="Editar impuesto"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-impuesto-delete" data-id="${r.id}" title="Eliminar impuesto"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderIgtf = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Reglas IGTF';
        if (ui.description) ui.description.textContent = 'Define tasas IGTF por moneda y periodos de vigencia sin salir de Configuracion.';
        ui.thead.innerHTML = '<tr><th>Regla</th><th>Tasa</th><th>Moneda</th><th>Vigencia</th><th>Estado</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        igtfRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderIgtfCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay reglas IGTF registradas.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td>
                    <div class="master-branch-name"><i class="bi bi-shield-check" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div>
                    <small class="text-muted d-block mt-1">${e(r.descripcion ?? 'Sin descripcion')}</small>
                </td>
                <td><span class="master-code-chip"><i class="bi bi-percent" aria-hidden="true"></i>${e(r.porcentaje_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-cash-coin" aria-hidden="true"></i>${e(r.moneda ?? '-')}</span></td>
                <td><div class="master-branch-address"><i class="bi bi-calendar-range" aria-hidden="true"></i><span>${e(r.vigencia_label ?? '-')}</span></div></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-igtf-edit" data-id="${r.id}" title="Editar regla IGTF"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-igtf-delete" data-id="${r.id}" title="Eliminar regla IGTF"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderSerie = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Series y correlativos';
        if (ui.description) ui.description.textContent = 'Controla la numeracion por sucursal, terminal y tipo de documento.';
        ui.thead.innerHTML = '<tr><th>Terminal</th><th>Documento</th><th>Sucursal</th><th>Prefijo</th><th>Correlativo</th><th>Longitud</th><th>Estado</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        serieRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderSerieCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">No hay series registradas.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td><span class="master-code-chip"><i class="bi bi-upc-scan" aria-hidden="true"></i>${e(r.terminal ?? '-')}</span></td>
                <td><div class="master-branch-name"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><span>${e(r.tipo_documento_label ?? '-')}</span></div></td>
                <td><div class="master-branch-name"><i class="bi bi-building" aria-hidden="true"></i><span>${e(r.sucursal ?? '-')}</span></div></td>
                <td>${e(r.prefijo ?? '-')}</td>
                <td>
                    <div class="master-branch-address"><i class="bi bi-hash" aria-hidden="true"></i><span>${e(r.correlativo_actual_label ?? '0')}</span></div>
                    <small class="text-muted d-block mt-1">Sig.: ${e(r.siguiente_label ?? '-')}</small>
                </td>
                <td>${e(r.longitud ?? '-')}</td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-serie-edit" data-id="${r.id}" title="Editar serie"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-serie-delete" data-id="${r.id}" title="Eliminar serie"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderTasa = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Tasas de cambio';
        const staleTotal = Number(payload?.meta?.stale_total || 0);
        if (ui.description) {
            ui.description.textContent = staleTotal > 0
                ? `Gestiona tasas manuales/automaticas por par. Hay ${staleTotal} tasa(s) vencida(s).`
                : 'Gestiona tasas manuales y automaticas por par de monedas, con vigencia y actualizacion.';
        }
        ui.thead.innerHTML = '<tr><th>Par</th><th>Tasa</th><th>Fecha</th><th>Actualizada</th><th>Proveedor</th><th>Vigencia</th><th>Estado</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        tasaRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderTasaCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">No hay tasas de cambio registradas.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td><span class="master-code-chip"><i class="bi bi-currency-exchange" aria-hidden="true"></i>${e(r.par ?? '-')}</span></td>
                <td><div class="master-branch-name"><i class="bi bi-coin" aria-hidden="true"></i><span>${e(r.valor_label ?? '-')}</span></div></td>
                <td>${e(r.fecha_label ?? '-')}</td>
                <td>${e(r.actualizada_label ?? 'N/D')}</td>
                <td>${e(r.provider_label ?? 'Manual')}</td>
                <td>${e(String(r.vigencia_horas ?? 24))}h ${r.esta_vencida ? '<span class="text-danger">(vencida)</span>' : ''}</td>
                <td><span class="table-status ${r.aprobado ? (r.esta_vencida ? 'is-warning' : 'is-success') : 'is-neutral'}"><i class="bi ${r.aprobado ? (r.esta_vencida ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill') : 'bi-clock-history'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-tasa-edit" data-id="${r.id}" title="Editar tasa"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-tasa-delete" data-id="${r.id}" title="Eliminar tasa"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderCategoria = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Categorias de productos';
        if (ui.description) ui.description.textContent = 'Administra la estructura de clasificacion para productos y reportes comerciales.';
        ui.thead.innerHTML = '<tr><th>Categoria</th><th>Descripcion</th><th>Estado</th><th>Creada el</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        catRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderCatCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-muted">No hay categorias de productos registradas.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td><div class="master-branch-name"><i class="bi bi-tags" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div></td>
                <td><div class="master-branch-address"><i class="bi bi-journal-text" aria-hidden="true"></i><span>${e(r.descripcion ?? 'Sin descripcion')}</span></div></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td>${e(r.creado_el ?? '-')}</td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-categoria-edit" data-id="${r.id}" title="Editar categoria"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-categoria-delete" data-id="${r.id}" title="Eliminar categoria"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderLista = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Listas de precios';
        if (ui.description) ui.description.textContent = 'Administra listas por moneda para estrategias comerciales y precios diferenciados.';
        ui.thead.innerHTML = '<tr><th>Lista de precios</th><th>Moneda</th><th>Productos</th><th>Estado</th><th>Creada el</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        listaRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderListaCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-muted">No hay listas de precios registradas.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td>
                    <div class="master-branch-name"><i class="bi bi-journals" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div>
                    <small class="text-muted d-block mt-1">${e(r.descripcion ?? 'Sin descripcion')}</small>
                </td>
                <td><span class="master-code-chip"><i class="bi bi-cash-stack" aria-hidden="true"></i>${e(r.moneda ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-boxes" aria-hidden="true"></i>${e(r.items_label ?? '0 productos')}</span></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td>${e(r.creado_el ?? '-')}</td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-lista-edit" data-id="${r.id}" title="Editar lista de precios"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-lista-delete" data-id="${r.id}" title="Eliminar lista de precios"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderCuenta = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Cuentas financieras';
        cuentasFinancierasReady = payload?.meta?.available !== false;
        cuentasFinancierasUnavailableMessage = String(payload?.meta?.message || '').trim();
        if (ui.description) {
            ui.description.textContent = cuentasFinancierasReady
                ? 'Administra bancos, cajas, billeteras y otras cuentas operativas con saldo inicial, saldo actual y metodos asociados.'
                : (cuentasFinancierasUnavailableMessage || 'Las tablas de cuentas financieras aun no estan disponibles.');
        }
        if (ui.create instanceof HTMLButtonElement && currentKey === 'cuentas_financieras') {
            ui.create.disabled = !cuentasFinancierasReady;
        }
        ui.thead.innerHTML = '<tr><th>Cuenta</th><th>Institucion</th><th>Tipo</th><th>Moneda</th><th>Saldo actual</th><th>Metodos</th><th>Estado</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        cuentaRows = new Map(rows.map((r) => [Number(r.id), r]));
        if (!cuentasFinancierasReady) {
            renderCuentaCards([]);
            if (ui.mobileCards) {
                ui.mobileCards.innerHTML = `<div class="master-mobile-empty">${e(cuentasFinancierasUnavailableMessage || 'Las tablas de cuentas financieras aun no estan disponibles.')}</div>`;
            }
            ui.tbody.innerHTML = `<tr><td colspan="8" class="py-4 text-muted">${e(cuentasFinancierasUnavailableMessage || 'Las tablas de cuentas financieras aun no estan disponibles.')}</td></tr>`;
            return;
        }
        renderCuentaCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">No hay cuentas financieras registradas.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td>
                    <div class="master-branch-name"><i class="bi bi-bank2" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div>
                    <small class="text-muted d-block mt-1">${e(r.titular || r.numero_cuenta || 'Sin titular')}</small>
                </td>
                <td>
                    <div class="master-branch-name"><i class="bi bi-buildings" aria-hidden="true"></i><span>${e(r.institucion || 'Sin institucion')}</span></div>
                    <small class="text-muted d-block mt-1">${e(r.numero_cuenta || 'Sin identificador')}</small>
                </td>
                <td><span class="master-code-chip"><i class="bi bi-diagram-2" aria-hidden="true"></i>${e(r.tipo_cuenta_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-currency-dollar" aria-hidden="true"></i>${e(r.moneda ?? '-')}</span></td>
                <td>
                    <span class="master-code-chip"><i class="bi bi-wallet2" aria-hidden="true"></i>${e(r.saldo_actual_label ?? '0,00')}</span>
                    <small class="text-muted d-block mt-1">USD ${e(r.saldo_actual_usd_label ?? 'N/D')} | VES ${e(r.saldo_actual_ves_label ?? 'N/D')}</small>
                </td>
                <td><div class="master-branch-address"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i><span>${e(r.metodos_pago_label ?? 'Sin metodos')}</span></div></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-cuenta-edit" data-id="${r.id}" title="Editar cuenta financiera"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-cuenta-delete" data-id="${r.id}" title="Eliminar cuenta financiera"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderMetodo = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        cuentaRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Metodos de pago';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        metodoRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderMetodoCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="11" class="py-4 text-muted">No hay metodos de pago registrados.</td></tr>';
            return;
        }
        if (ui.description) ui.description.textContent = 'Configura canales de cobro y define por datos si participan en apertura, cierre y arqueo de caja.';
        ui.thead.innerHTML = '<tr><th>Icono</th><th>Metodo</th><th>Tipo</th><th>Moneda</th><th>Cuentas</th><th>Cambio</th><th>Apertura</th><th>Cierre</th><th>Arqueo</th><th>Estado</th><th class="text-end">Acciones</th></tr>';
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td><img src="${e(r.icono_url || '')}" class="master-payment-icon" alt="Icono ${e(r.nombre ?? 'metodo')}"></td>
                <td><div class="master-branch-name"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div></td>
                <td><span class="master-code-chip"><i class="bi bi-layers" aria-hidden="true"></i>${e(r.tipo_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-currency-dollar" aria-hidden="true"></i>${e(r.moneda ?? '-')}</span></td>
                <td><div class="master-branch-address"><i class="bi bi-bank" aria-hidden="true"></i><span>${e(r.cuentas_financieras_label ?? 'Sin cuentas')}</span></div></td>
                <td><span class="master-code-chip"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>${e(r.permite_cambio_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>${e(r.usa_en_apertura_caja_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>${e(r.requiere_declaracion_cierre_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-clipboard2-check" aria-hidden="true"></i>${e(r.participa_arqueo_caja_label ?? '-')}</span></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-metodo-edit" data-id="${r.id}" title="Editar metodo de pago"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-metodo-delete" data-id="${r.id}" title="Eliminar metodo de pago"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderPosEquipos = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        biopagoRows = new Map();
        if (ui.title) ui.title.textContent = 'Equipos POS';
        if (ui.description) ui.description.textContent = 'Define si cada equipo usa caja registradora, apertura automatica y el driver comercial disponible.';
        ui.thead.innerHTML = '<tr><th>Equipo</th><th>Sucursal</th><th>Caja</th><th>Apertura</th><th>Driver</th><th>Estado</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        posEquipoRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderPosEquipoCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-muted">No hay equipos POS registrados.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td>
                    <div class="master-branch-name"><i class="bi bi-pc-display" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div>
                    <small class="text-muted d-block mt-1">${e(r.codigo ?? '-')}</small>
                </td>
                <td><div class="master-branch-name"><i class="bi bi-building" aria-hidden="true"></i><span>${e(r.sucursal_label ?? '-')}</span></div></td>
                <td><span class="master-code-chip"><i class="bi bi-cash-coin" aria-hidden="true"></i>${e(r.usa_caja_registradora_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-lightning-charge" aria-hidden="true"></i>${e(r.apertura_automatica_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-diagram-3" aria-hidden="true"></i>${e(r.integracion_driver_label ?? '-')}</span></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-pos-equipo-edit" data-id="${r.id}" title="Editar configuracion comercial del equipo"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };
    const renderBiopago = (payload) => {
        if (!ui.thead || !ui.tbody) return;
        setStatsVisible(false);
        setMobileCardsMode(true);
        sucRows = new Map();
        almRows = new Map();
        impRows = new Map();
        igtfRows = new Map();
        serieRows = new Map();
        tasaRows = new Map();
        catRows = new Map();
        listaRows = new Map();
        metodoRows = new Map();
        if (ui.title) ui.title.textContent = 'BioPago BDV';
        if (ui.description) ui.description.textContent = 'Configura perfiles BioPago por alcance global, sucursal o equipo POS.';
        ui.thead.innerHTML = '<tr><th>Perfil</th><th>Alcance</th><th>Modo</th><th>Credenciales</th><th>Timeout</th><th>Estado</th><th>Creado el</th><th class="text-end">Acciones</th></tr>';
        const rows = Array.isArray(payload.rows) ? payload.rows : [];
        biopagoRows = new Map(rows.map((r) => [Number(r.id), r]));
        renderBiopagoCards(rows);
        if (!rows.length) {
            ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-muted">No hay configuraciones BioPago registradas.</td></tr>';
            return;
        }
        ui.tbody.innerHTML = rows.map((r) => `
            <tr>
                <td>
                    <div class="master-branch-name"><i class="bi bi-fingerprint" aria-hidden="true"></i><span>${e(r.nombre ?? '-')}</span></div>
                    <small class="text-muted d-block mt-1">${e(r.fallback_label ?? '-')}</small>
                </td>
                <td><div class="master-branch-name"><i class="bi bi-diagram-3" aria-hidden="true"></i><span>${e(r.alcance_label ?? '-')}</span></div></td>
                <td><span class="master-code-chip"><i class="bi bi-layers" aria-hidden="true"></i>${e(r.modo_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-shield-lock" aria-hidden="true"></i>${e(r.has_credentials_label ?? '-')}</span></td>
                <td><span class="master-code-chip"><i class="bi bi-clock" aria-hidden="true"></i>${e(r.timeout_label ?? '-')}</span></td>
                <td><span class="table-status ${r.activo ? 'is-success' : 'is-neutral'}"><i class="bi ${r.activo ? 'bi-check-circle-fill' : 'bi-slash-circle'} me-1" aria-hidden="true"></i>${e(r.estado ?? 'N/A')}</span></td>
                <td>${e(r.creado_el ?? '-')}</td>
                <td class="text-end master-actions-col">
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-edit js-master-biopago-edit" data-id="${r.id}" title="Editar configuracion BioPago"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm master-action-btn master-action-btn-delete js-master-biopago-delete" data-id="${r.id}" title="Eliminar configuracion BioPago"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                </td>
            </tr>
        `).join('');
    };

    const urlWithParams = (base, page, q) => {
        const p = new URLSearchParams();
        p.set('page', String(page));
        if (q) p.set('q', q);
        return `${base}?${p.toString()}`;
    };

    const loadGeneric = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading();
        try {
            const response = await fetch(urlWithParams(urls.data.replace('__key__', encodeURIComponent(currentKey)), currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderGeneric(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td class="py-4 text-danger">Error cargando la tabla seleccionada.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };

    const loadSucursales = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(6);
        try {
            const response = await fetch(urlWithParams(urls.sucursales.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderSuc(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-danger">Error cargando sucursales.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };

    const loadAlmacenes = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(7);
        try {
            const response = await fetch(urlWithParams(urls.almacenes.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderAlm(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-danger">Error cargando almacenes.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadImpuestos = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(6);
        try {
            const response = await fetch(urlWithParams(urls.impuestos.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderImp(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-danger">Error cargando impuestos.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadIgtfReglas = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(6);
        try {
            const response = await fetch(urlWithParams(urls.igtfReglas.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderIgtf(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-danger">Error cargando reglas IGTF.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadSeriesCorrelativos = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(8);
        try {
            const response = await fetch(urlWithParams(urls.series.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderSerie(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-danger">Error cargando series y correlativos.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadTasasCambio = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(7);
        try {
            const response = await fetch(urlWithParams(urls.tasas.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            const currencies = Array.isArray(payload?.meta?.currencies) ? payload.meta.currencies : [];
            if (currencies.length) {
                tasaCurrencies = currencies.map((row) => ({
                    value: String(row.value ?? '').toUpperCase(),
                    label: String(row.label ?? row.value ?? '').toUpperCase(),
                })).filter((row) => row.value !== '');
            }
            const providers = Array.isArray(payload?.meta?.providers) ? payload.meta.providers : [];
            if (providers.length) {
                tasaProviders = providers.map((row) => ({
                    value: String(row.value ?? '').toLowerCase(),
                    label: String(row.label ?? row.value ?? '').trim(),
                    supports_auto: Boolean(row.supports_auto),
                    supports_config: Boolean(row.supports_config),
                })).filter((row) => row.value !== '');
            } else {
                tasaProviders = [];
            }
            renderTasa(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-danger">Error cargando tasas de cambio.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadMetodosPago = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(7);
        try {
            const response = await fetch(urlWithParams(urls.metodos.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderMetodo(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-danger">Error cargando metodos de pago.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadCuentasFinancieras = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(8);
        try {
            const response = await fetch(urlWithParams(urls.cuentasFinancieras.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderCuenta(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-danger">Error cargando cuentas financieras.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadPosEquipos = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(7);
        try {
            const response = await fetch(urlWithParams(urls.posEquipos.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderPosEquipos(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-danger">Error cargando equipos POS.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadBiopago = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(8);
        try {
            const response = await fetch(urlWithParams(urls.biopago.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderBiopago(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-danger">Error cargando configuraciones BioPago.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadListasPrecios = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(6);
        try {
            const response = await fetch(urlWithParams(urls.listas.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderLista(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-danger">Error cargando listas de precios.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };
    const loadCategoriasProducto = async () => {
        requestToken += 1;
        const token = requestToken;
        setLoading(5);
        try {
            const response = await fetch(urlWithParams(urls.categorias.list, currentPage, currentSearch), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            if (token !== requestToken) return;
            renderCategoria(payload);
            renderPagination(payload.pagination);
        } catch {
            if (ui.tbody) ui.tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-danger">Error cargando categorias de productos.</td></tr>';
            if (ui.pagination) ui.pagination.innerHTML = '';
        }
    };

    const loadCurrent = async () => {
        if (!currentKey) return;
        if (currentKey === 'sucursales') return loadSucursales();
        if (currentKey === 'almacenes') return loadAlmacenes();
        if (currentKey === 'impuestos') return loadImpuestos();
        if (currentKey === 'igtf_reglas') return loadIgtfReglas();
        if (currentKey === 'series_correlativos') return loadSeriesCorrelativos();
        if (currentKey === 'tasas_cambio') return loadTasasCambio();
        if (currentKey === 'producto_categorias') return loadCategoriasProducto();
        if (currentKey === 'listas_precios') return loadListasPrecios();
        if (currentKey === 'cuentas_financieras') return loadCuentasFinancieras();
        if (currentKey === 'metodos_pago') return loadMetodosPago();
        if (currentKey === 'pos_equipos_comercial') return loadPosEquipos();
        if (currentKey === 'biopago_configuraciones') return loadBiopago();
        return loadGeneric();
    };

    const initTooltips = () => {
        document.querySelectorAll('#master-config-app [data-bs-toggle="tooltip"], #masterSucursalModal [data-bs-toggle="tooltip"], #masterAlmacenModal [data-bs-toggle="tooltip"], #masterImpuestoModal [data-bs-toggle="tooltip"], #masterIgtfModal [data-bs-toggle="tooltip"], #masterSerieModal [data-bs-toggle="tooltip"], #masterTasaModal [data-bs-toggle="tooltip"], #masterCategoriaModal [data-bs-toggle="tooltip"], #masterListaPrecioModal [data-bs-toggle="tooltip"], #masterCuentaFinancieraModal [data-bs-toggle="tooltip"], #masterMetodoPagoModal [data-bs-toggle="tooltip"], #masterPosEquipoModal [data-bs-toggle="tooltip"], #masterBiopagoModal [data-bs-toggle="tooltip"]').forEach((el) => {
            bootstrap.Tooltip.getOrCreateInstance(el);
        });
    };

    const clearSucErrors = () => {
        [suc.codigo, suc.nombre, suc.direccion].forEach((n) => n?.classList.remove('is-invalid'));
        [suc.errCodigo, suc.errNombre, suc.errDireccion].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setSucError = (field, msg) => {
        const map = { codigo: [suc.codigo, suc.errCodigo], nombre: [suc.nombre, suc.errNombre], direccion: [suc.direccion, suc.errDireccion] };
        const t = map[field];
        if (!t) return;
        t[0]?.classList.add('is-invalid');
        if (t[1]) t[1].textContent = msg;
    };
    const resetSucForm = () => {
        if (suc.form instanceof HTMLFormElement) suc.form.reset();
        if (suc.id) suc.id.value = '';
        if (suc.activo) suc.activo.checked = true;
        if (suc.title) suc.title.textContent = 'Nueva sucursal';
        clearSucErrors();
    };

    const clearAlmErrors = () => {
        [alm.sucursal, alm.codigo, alm.nombre, alm.direccion].forEach((n) => n?.classList.remove('is-invalid'));
        [alm.errSucursal, alm.errCodigo, alm.errNombre, alm.errDireccion].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setAlmError = (field, msg) => {
        const map = { sucursal_id: [alm.sucursal, alm.errSucursal], codigo: [alm.codigo, alm.errCodigo], nombre: [alm.nombre, alm.errNombre], direccion: [alm.direccion, alm.errDireccion] };
        const t = map[field];
        if (!t) return;
        t[0]?.classList.add('is-invalid');
        if (t[1]) t[1].textContent = msg;
    };
    const renderBranchOptions = (selected = '') => {
        if (!(alm.sucursal instanceof HTMLSelectElement)) return;
        const s = String(selected || '');
        const opts = ['<option value="">Seleccione una sucursal...</option>'];
        almBranches.forEach((b) => {
            const val = String(b.id);
            const sel = val === s ? ' selected' : '';
            const txt = `${b.label || `${b.codigo} | ${b.nombre}`}${b.activo ? '' : ' (Inactiva)'}`;
            opts.push(`<option value="${e(val)}"${sel}>${e(txt)}</option>`);
        });
        alm.sucursal.innerHTML = opts.join('');
    };
    const loadBranches = async (force = false) => {
        if (!force && almBranches.length) return true;
        try {
            const response = await fetch(urls.almacenes.branches, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('No se pudo cargar sucursales.');
            const payload = await response.json();
            const rows = Array.isArray(payload.rows) ? payload.rows : [];
            almBranches = rows.map((r) => ({ id: Number(r.id), codigo: r.codigo || '', nombre: r.nombre || '', activo: Boolean(r.activo), label: r.label || '' }));
            return true;
        } catch (err) {
            notify('error', err.message || 'No se pudo cargar sucursales.');
            return false;
        }
    };
    const resetAlmForm = (selected = '') => {
        if (alm.form instanceof HTMLFormElement) alm.form.reset();
        if (alm.id) alm.id.value = '';
        if (alm.activo) alm.activo.checked = true;
        if (alm.title) alm.title.textContent = 'Nuevo almacen';
        renderBranchOptions(selected);
        clearAlmErrors();
    };
    const clearImpErrors = () => {
        [imp.nombre, imp.tipo, imp.porcentaje].forEach((n) => n?.classList.remove('is-invalid'));
        [imp.errNombre, imp.errTipo, imp.errPorcentaje].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setImpError = (field, msg) => {
        const map = {
            nombre: [imp.nombre, imp.errNombre],
            tipo: [imp.tipo, imp.errTipo],
            porcentaje: [imp.porcentaje, imp.errPorcentaje],
        };
        const t = map[field];
        if (!t) return;
        t[0]?.classList.add('is-invalid');
        if (t[1]) t[1].textContent = msg;
    };
    const syncImpTipo = () => {
        if (!(imp.tipo instanceof HTMLSelectElement) || !(imp.porcentaje instanceof HTMLInputElement)) return;
        const isExento = imp.tipo.value === 'exento';
        imp.porcentaje.readOnly = isExento;
        if (isExento) {
            imp.porcentaje.value = '0.00';
        }
    };
    const resetImpForm = () => {
        if (imp.form instanceof HTMLFormElement) imp.form.reset();
        if (imp.id) imp.id.value = '';
        if (imp.activo) imp.activo.checked = true;
        if (imp.tipo instanceof HTMLSelectElement) imp.tipo.value = 'iva';
        if (imp.porcentaje instanceof HTMLInputElement) imp.porcentaje.value = '16.00';
        if (imp.title) imp.title.textContent = 'Nuevo impuesto';
        clearImpErrors();
        syncImpTipo();
    };
    const clearIgtfErrors = () => {
        [igtf.nombre, igtf.porcentaje, igtf.moneda, igtf.vigenciaInicio, igtf.vigenciaFin, igtf.descripcion].forEach((n) => n?.classList.remove('is-invalid'));
        [igtf.errNombre, igtf.errPorcentaje, igtf.errMoneda, igtf.errVigenciaInicio, igtf.errVigenciaFin, igtf.errDescripcion].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setIgtfError = (field, msg) => {
        const map = {
            nombre: [igtf.nombre, igtf.errNombre],
            porcentaje: [igtf.porcentaje, igtf.errPorcentaje],
            moneda: [igtf.moneda, igtf.errMoneda],
            vigencia_inicio: [igtf.vigenciaInicio, igtf.errVigenciaInicio],
            vigencia_fin: [igtf.vigenciaFin, igtf.errVigenciaFin],
            descripcion: [igtf.descripcion, igtf.errDescripcion],
        };
        const t = map[field];
        if (!t) return;
        t[0]?.classList.add('is-invalid');
        if (t[1]) t[1].textContent = msg;
    };
    const normalizeCurrencyInput = () => {
        if (!(igtf.moneda instanceof HTMLInputElement)) return;
        igtf.moneda.value = igtf.moneda.value.toUpperCase().replace(/\s+/g, '').slice(0, 10);
    };
    const resetIgtfForm = () => {
        if (igtf.form instanceof HTMLFormElement) igtf.form.reset();
        if (igtf.id) igtf.id.value = '';
        if (igtf.activo) igtf.activo.checked = true;
        if (igtf.porcentaje instanceof HTMLInputElement) igtf.porcentaje.value = '3.00';
        if (igtf.moneda instanceof HTMLInputElement) igtf.moneda.value = 'VES';
        if (igtf.vigenciaInicio instanceof HTMLInputElement) {
            const date = new Date();
            const iso = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
            igtf.vigenciaInicio.value = iso;
        }
        if (igtf.vigenciaFin instanceof HTMLInputElement) igtf.vigenciaFin.value = '';
        if (igtf.title) igtf.title.textContent = 'Nueva regla IGTF';
        clearIgtfErrors();
        normalizeCurrencyInput();
    };
    const clearSerieErrors = () => {
        [serie.sucursal, serie.terminal, serie.tipo, serie.prefijo, serie.correlativo, serie.longitud].forEach((n) => n?.classList.remove('is-invalid'));
        [serie.errSucursal, serie.errTerminal, serie.errTipo, serie.errPrefijo, serie.errCorrelativo, serie.errLongitud].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setSerieError = (field, msg) => {
        const map = {
            sucursal_id: [serie.sucursal, serie.errSucursal],
            terminal: [serie.terminal, serie.errTerminal],
            tipo_documento: [serie.tipo, serie.errTipo],
            prefijo: [serie.prefijo, serie.errPrefijo],
            correlativo_actual: [serie.correlativo, serie.errCorrelativo],
            longitud: [serie.longitud, serie.errLongitud],
        };
        const t = map[field];
        if (!t) return;
        t[0]?.classList.add('is-invalid');
        if (t[1]) t[1].textContent = msg;
    };
    const updateSeriePreview = () => {
        if (!(serie.preview instanceof HTMLElement)) return;
        const prefijoRaw = serie.prefijo instanceof HTMLInputElement ? serie.prefijo.value.trim() : '';
        const correlativoRaw = serie.correlativo instanceof HTMLInputElement ? Number(serie.correlativo.value || '0') : 0;
        const longitudRaw = serie.longitud instanceof HTMLInputElement ? Number(serie.longitud.value || '8') : 8;
        const correlativo = Number.isFinite(correlativoRaw) ? Math.max(0, Math.trunc(correlativoRaw)) : 0;
        const longitud = Number.isFinite(longitudRaw) ? Math.max(1, Math.trunc(longitudRaw)) : 8;
        const siguiente = String(correlativo + 1).padStart(longitud, '0');
        serie.preview.textContent = prefijoRaw !== '' ? `${prefijoRaw}-${siguiente}` : siguiente;
    };
    const renderSerieBranchOptions = (selected = '') => {
        if (!(serie.sucursal instanceof HTMLSelectElement)) return;
        const s = String(selected || '');
        const opts = ['<option value="">Seleccione una sucursal...</option>'];
        serieBranches.forEach((b) => {
            const val = String(b.id);
            const sel = val === s ? ' selected' : '';
            const txt = `${b.label || `${b.codigo} | ${b.nombre}`}${b.activo ? '' : ' (Inactiva)'}`;
            opts.push(`<option value="${e(val)}"${sel}>${e(txt)}</option>`);
        });
        serie.sucursal.innerHTML = opts.join('');
    };
    const loadSeriesBranches = async (force = false) => {
        if (!force && serieBranches.length) return true;
        try {
            const endpoint = urls.series.branches || urls.almacenes.branches;
            const response = await fetch(endpoint, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('No se pudo cargar sucursales.');
            const payload = await response.json();
            const rows = Array.isArray(payload.rows) ? payload.rows : [];
            serieBranches = rows.map((r) => ({ id: Number(r.id), codigo: r.codigo || '', nombre: r.nombre || '', activo: Boolean(r.activo), label: r.label || '' }));
            return true;
        } catch (err) {
            notify('error', err.message || 'No se pudo cargar sucursales.');
            return false;
        }
    };
    const resetSerieForm = (selected = '') => {
        if (serie.form instanceof HTMLFormElement) serie.form.reset();
        if (serie.id) serie.id.value = '';
        if (serie.activo) serie.activo.checked = true;
        if (serie.title) serie.title.textContent = 'Nueva serie';
        if (serie.correlativo instanceof HTMLInputElement) serie.correlativo.value = '0';
        if (serie.longitud instanceof HTMLInputElement) serie.longitud.value = '8';
        renderSerieBranchOptions(selected);
        clearSerieErrors();
        updateSeriePreview();
    };
    const clearTasaErrors = () => {
        [tasa.monedaOrigen, tasa.monedaDestino, tasa.valor, tasa.fuente, tasa.fecha, tasa.provider, tasa.vigenciaHoras, tasa.providerConfig]
            .forEach((n) => n?.classList.remove('is-invalid'));
        [
            tasa.errMonedaOrigen,
            tasa.errMonedaDestino,
            tasa.errValor,
            tasa.errFuente,
            tasa.errFecha,
            tasa.errVigenciaHoras,
            tasa.errProviderConfig,
        ].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setTasaError = (field, msg) => {
        const map = {
            moneda_origen: [tasa.monedaOrigen, tasa.errMonedaOrigen],
            moneda_destino: [tasa.monedaDestino, tasa.errMonedaDestino],
            valor: [tasa.valor, tasa.errValor],
            fuente: [tasa.fuente, tasa.errFuente],
            fecha: [tasa.fecha, tasa.errFecha],
            uniq: [tasa.fecha, tasa.errFecha],
            proveedor_auto: [tasa.provider, tasa.errProviderConfig],
            proveedor_config_json: [tasa.providerConfig, tasa.errProviderConfig],
            vigencia_horas: [tasa.vigenciaHoras, tasa.errVigenciaHoras],
        };
        const t = map[field];
        if (!t) return;
        t[0]?.classList.add('is-invalid');
        if (t[1]) t[1].textContent = msg;
    };
    const setTasaAutoInfo = (message, type = 'info') => {
        if (!(tasa.autoInfo instanceof HTMLElement)) return;
        const icon = type === 'error' ? 'bi-exclamation-triangle' : type === 'success' ? 'bi-check2-circle' : 'bi-lightning-charge';
        tasa.autoInfo.classList.toggle('text-danger', type === 'error');
        tasa.autoInfo.classList.toggle('text-success', type === 'success');
        tasa.autoInfo.innerHTML = `<i class="bi ${icon} me-1" aria-hidden="true"></i>${e(message || '')}`;
    };
    const renderTasaProviderOptions = (selected = 'manual') => {
        if (!(tasa.provider instanceof HTMLSelectElement)) return;
        const fallback = [
            { value: 'manual', label: 'Manual', supports_auto: false, supports_config: false },
            { value: 'bcv', label: 'BCV', supports_auto: true, supports_config: false },
            { value: 'binance', label: 'Binance P2P (USDT/VES)', supports_auto: true, supports_config: false },
            { value: 'http_json', label: 'API HTTP/JSON', supports_auto: true, supports_config: true },
        ];
        const source = tasaProviders.length ? tasaProviders : fallback;
        const selectedValue = String(selected || 'manual').toLowerCase();
        const options = source.map((row) => {
            const value = String(row.value || '').toLowerCase();
            if (!value) return '';
            const label = String(row.label || value);
            const selectedAttr = value === selectedValue ? ' selected' : '';
            return `<option value="${e(value)}"${selectedAttr}>${e(label)}</option>`;
        }).filter(Boolean);
        tasa.provider.innerHTML = options.join('');
    };
    const renderTasaCurrencyOptions = (selectedOrigin = '', selectedDestino = '') => {
        if (!(tasa.monedaOrigen instanceof HTMLSelectElement) || !(tasa.monedaDestino instanceof HTMLSelectElement)) return;
        const fallback = ['VES', 'USD', 'EUR', 'USDT', 'CNY', 'TRY', 'RUB'];
        const source = tasaCurrencies.length ? tasaCurrencies : fallback.map((code) => ({ value: code, label: code }));
        const buildOptions = (selected) => {
            const s = String(selected || '').toUpperCase();
            const options = ['<option value="">Seleccione...</option>'];
            source.forEach((item) => {
                const value = String(item.value || '').toUpperCase();
                if (!value) return;
                const label = String(item.label || value).toUpperCase();
                const sel = value === s ? ' selected' : '';
                options.push(`<option value="${e(value)}"${sel}>${e(label)}</option>`);
            });
            return options.join('');
        };
        tasa.monedaOrigen.innerHTML = buildOptions(selectedOrigin);
        tasa.monedaDestino.innerHTML = buildOptions(selectedDestino);
    };
    const setTasaProviderState = () => {
        if (!(tasa.provider instanceof HTMLSelectElement)) return;
        const providerValue = String(tasa.provider.value || 'manual').toLowerCase();
        const providerRow = (tasaProviders.length ? tasaProviders : [
            { value: 'manual', supports_auto: false, supports_config: false },
            { value: 'bcv', supports_auto: true, supports_config: false },
            { value: 'binance', supports_auto: true, supports_config: false },
            { value: 'http_json', supports_auto: true, supports_config: true },
        ]).find((row) => String(row.value || '').toLowerCase() === providerValue);
        const supportsAuto = Boolean(providerRow?.supports_auto) && providerValue !== 'manual';
        const supportsConfig = Boolean(providerRow?.supports_config);
        if (tasa.autoRun instanceof HTMLButtonElement) {
            tasa.autoRun.disabled = !supportsAuto;
        }
        if (tasa.providerConfig instanceof HTMLTextAreaElement) {
            tasa.providerConfig.disabled = !supportsConfig;
            if (!supportsConfig && tasa.providerConfig.value.trim() !== '') {
                tasa.providerConfig.value = '';
            }
        }
    };
    const todayIso = () => {
        const date = new Date();
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    };
    const resetTasaForm = () => {
        if (tasa.form instanceof HTMLFormElement) tasa.form.reset();
        if (tasa.id) tasa.id.value = '';
        renderTasaCurrencyOptions('USD', 'VES');
        renderTasaProviderOptions('manual');
        if (tasa.valor instanceof HTMLInputElement) tasa.valor.value = '';
        if (tasa.fuente instanceof HTMLInputElement) tasa.fuente.value = 'Manual';
        if (tasa.fecha instanceof HTMLInputElement) tasa.fecha.value = todayIso();
        if (tasa.vigenciaHoras instanceof HTMLInputElement) tasa.vigenciaHoras.value = '24';
        if (tasa.providerConfig instanceof HTMLTextAreaElement) tasa.providerConfig.value = '';
        if (tasa.aprobado instanceof HTMLInputElement) tasa.aprobado.checked = false;
        if (tasa.provider instanceof HTMLSelectElement) tasa.provider.value = 'manual';
        if (tasa.title) tasa.title.textContent = 'Nueva tasa de cambio';
        clearTasaErrors();
        setTasaProviderState();
        setTasaAutoInfo('Puedes precargar desde BCV/Binance/API y luego ajustar manualmente.');
    };
    const clearCatErrors = () => {
        [cat.nombre, cat.descripcion].forEach((n) => n?.classList.remove('is-invalid'));
        [cat.errNombre, cat.errDescripcion].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setCatError = (field, msg) => {
        const map = {
            nombre: [cat.nombre, cat.errNombre],
            descripcion: [cat.descripcion, cat.errDescripcion],
        };
        const target = map[field];
        if (!target) return;
        target[0]?.classList.add('is-invalid');
        if (target[1]) target[1].textContent = msg;
    };
    const resetCatForm = () => {
        if (cat.form instanceof HTMLFormElement) cat.form.reset();
        if (cat.id) cat.id.value = '';
        if (cat.activo instanceof HTMLInputElement) cat.activo.checked = true;
        if (cat.title) cat.title.textContent = 'Nueva categoria de producto';
        clearCatErrors();
    };
    const clearListaErrors = () => {
        [lista.nombre, lista.moneda, lista.descripcion].forEach((n) => n?.classList.remove('is-invalid'));
        [lista.errNombre, lista.errMoneda, lista.errDescripcion].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setListaError = (field, msg) => {
        const map = {
            nombre: [lista.nombre, lista.errNombre],
            moneda: [lista.moneda, lista.errMoneda],
            descripcion: [lista.descripcion, lista.errDescripcion],
        };
        const target = map[field];
        if (!target) return;
        target[0]?.classList.add('is-invalid');
        if (target[1]) target[1].textContent = msg;
    };
    const normalizeListaMoneda = () => {
        if (!(lista.moneda instanceof HTMLInputElement)) return;
        lista.moneda.value = lista.moneda.value.toUpperCase().replace(/\s+/g, '').slice(0, 10);
    };
    const resetListaForm = () => {
        if (lista.form instanceof HTMLFormElement) lista.form.reset();
        if (lista.id) lista.id.value = '';
        if (lista.moneda instanceof HTMLInputElement) lista.moneda.value = 'VES';
        if (lista.activo instanceof HTMLInputElement) lista.activo.checked = true;
        if (lista.title) lista.title.textContent = 'Nueva lista de precios';
        clearListaErrors();
    };
    const clearCuentaErrors = () => {
        [
            cuenta.nombre,
            cuenta.institucion,
            cuenta.tipo,
            cuenta.moneda,
            cuenta.titular,
            cuenta.documento,
            cuenta.numero,
            cuenta.telefono,
            cuenta.email,
            cuenta.descripcion,
            cuenta.saldoInicial,
        ].forEach((n) => n?.classList.remove('is-invalid'));
        [
            cuenta.errNombre,
            cuenta.errInstitucion,
            cuenta.errTipo,
            cuenta.errMoneda,
            cuenta.errTitular,
            cuenta.errDocumento,
            cuenta.errNumero,
            cuenta.errTelefono,
            cuenta.errEmail,
            cuenta.errDescripcion,
            cuenta.errSaldoInicial,
            cuenta.errMetodosPago,
        ].forEach((n) => { if (n) n.textContent = ''; });
        setFormErrorSummary(cuenta.form, '');
    };
    const setCuentaError = (field, msg) => {
        const map = {
            nombre: [cuenta.nombre, cuenta.errNombre],
            institucion: [cuenta.institucion, cuenta.errInstitucion],
            tipo_cuenta: [cuenta.tipo, cuenta.errTipo],
            moneda: [cuenta.moneda, cuenta.errMoneda],
            titular: [cuenta.titular, cuenta.errTitular],
            documento_titular: [cuenta.documento, cuenta.errDocumento],
            numero_cuenta: [cuenta.numero, cuenta.errNumero],
            telefono: [cuenta.telefono, cuenta.errTelefono],
            email: [cuenta.email, cuenta.errEmail],
            descripcion: [cuenta.descripcion, cuenta.errDescripcion],
            saldo_inicial: [cuenta.saldoInicial, cuenta.errSaldoInicial],
            metodos_pago: [null, cuenta.errMetodosPago],
        };
        const target = map[field];
        if (!target) return;
        target[0]?.classList.add('is-invalid');
        if (target[1]) target[1].textContent = msg;
    };
    const normalizeCurrencyCode = (value, fallback = 'VES') => {
        const normalized = String(value ?? '')
            .toUpperCase()
            .replace(/\s+/g, '')
            .slice(0, 10);

        return normalized || fallback;
    };
    const readCurrencyControlValue = (control, fallback = 'VES') => {
        if (!(control instanceof HTMLInputElement || control instanceof HTMLSelectElement)) {
            return fallback;
        }

        return normalizeCurrencyCode(control.value, fallback);
    };
    const writeCurrencyControlValue = (control, value = 'VES') => {
        const normalized = normalizeCurrencyCode(value, 'VES');
        if (control instanceof HTMLInputElement || control instanceof HTMLSelectElement) {
            control.value = normalized;
            control.dataset.selectedCurrency = normalized;
        }

        return normalized;
    };
    const normalizeLocaleDecimalString = (value) => {
        const raw = String(value ?? '').trim();
        if (raw === '') return raw;
        if (!/^[+-]?[0-9.,\s]+$/.test(raw)) return raw;

        const compact = raw.replace(/\s+/g, '');
        const hasComma = compact.includes(',');
        const hasDot = compact.includes('.');

        if (hasComma && hasDot) {
            const lastComma = compact.lastIndexOf(',');
            const lastDot = compact.lastIndexOf('.');
            if (lastComma > lastDot) {
                return compact.replaceAll('.', '').replace(',', '.');
            }
            return compact.replaceAll(',', '');
        }

        if (hasComma) {
            return compact.replaceAll(',', '.');
        }

        if (hasDot && compact.indexOf('.') !== compact.lastIndexOf('.')) {
            const lastDot = compact.lastIndexOf('.');
            return `${compact.slice(0, lastDot).replaceAll('.', '')}.${compact.slice(lastDot + 1)}`;
        }

        return compact;
    };
    const isNumericFormControl = (control) => {
        if (!(control instanceof HTMLInputElement || control instanceof HTMLTextAreaElement)) return false;

        const currentType = control instanceof HTMLInputElement
            ? String(control.type || '').trim().toLowerCase()
            : '';
        const originalType = String(control.dataset.appVkTypeOriginal || control.dataset.posVkTypeOriginal || '').trim().toLowerCase();
        const inputMode = String(control.getAttribute('inputmode') || '').trim().toLowerCase();

        return currentType === 'number'
            || originalType === 'number'
            || inputMode === 'decimal';
    };
    const normalizeFormNumericControls = (form, formData) => {
        if (!(form instanceof HTMLFormElement) || !(formData instanceof FormData)) return;

        const normalizedNames = new Set();
        form.querySelectorAll('input[name], textarea[name]').forEach((control) => {
            if (!(control instanceof HTMLInputElement || control instanceof HTMLTextAreaElement)) return;
            if (!isNumericFormControl(control)) return;

            const fieldName = String(control.name || '').trim();
            if (fieldName === '' || normalizedNames.has(fieldName) || !formData.has(fieldName)) return;

            const rawValue = formData.get(fieldName);
            if (typeof rawValue !== 'string') return;

            const normalizedValue = normalizeLocaleDecimalString(rawValue);
            if (normalizedValue !== rawValue) {
                formData.set(fieldName, normalizedValue);
                control.value = normalizedValue;
            }
            normalizedNames.add(fieldName);
        });
    };
    const normalizeFormBooleanControls = (form, formData) => {
        if (!(form instanceof HTMLFormElement) || !(formData instanceof FormData)) return;

        form.querySelectorAll('input[type="checkbox"][name]').forEach((control) => {
            if (!(control instanceof HTMLInputElement)) return;

            const fieldName = String(control.name || '').trim();
            if (fieldName === '' || fieldName.endsWith('[]')) return;

            formData.delete(fieldName);
            formData.append(fieldName, control.checked ? '1' : '0');
        });
    };
    const syncMasterCurrencyFieldForSubmit = (form, formData) => {
        if (!(form instanceof HTMLFormElement) || !(formData instanceof FormData)) return '';

        let control = null;
        if (form === cuenta.form) control = cuenta.moneda;
        if (form === metodo.form) control = metodo.moneda;
        if (!(control instanceof HTMLInputElement || control instanceof HTMLSelectElement)) return '';

        const fallback = String(formData.get('moneda') || control.dataset.selectedCurrency || control.value || 'VES');
        const preferredValue = control instanceof HTMLSelectElement && control.disabled
            ? (control.dataset.lockedValue || control.dataset.selectedCurrency || control.value || fallback)
            : (control.dataset.selectedCurrency || control.value || fallback);
        const currency = normalizeCurrencyCode(preferredValue, 'VES');

        formData.delete('moneda');
        formData.append('moneda', currency);
        control.dataset.selectedCurrency = currency;

        return currency;
    };
    const setFormErrorSummary = (form, message = '') => {
        if (!(form instanceof HTMLFormElement)) return;

        const summary = form.querySelector('[data-form-error-summary]');
        if (!(summary instanceof HTMLElement)) return;

        const text = String(message || '').trim();
        summary.textContent = text;
        summary.classList.toggle('d-none', text === '');
    };
    const sortCurrencyOptionRows = (rows) => rows.sort((left, right) => {
        const leftRank = left.value === 'VES' ? 0 : 1;
        const rightRank = right.value === 'VES' ? 0 : 1;
        if (leftRank !== rightRank) return leftRank - rightRank;
        return String(left.value || '').localeCompare(String(right.value || ''));
    });
    const syncFinancialCurrencyOptions = (payload) => {
        const rows = Array.isArray(payload?.meta?.currencies) ? payload.meta.currencies : [];
        if (!rows.length) return;

        const merged = new Map(financialCurrencyOptions.map((row) => [String(row.value || '').toUpperCase(), row]));
        rows.forEach((row) => {
            const value = normalizeCurrencyCode(row?.value || row?.label || '', '');
            if (value === '') return;
            merged.set(value, {
                value,
                label: String(row?.label || value).trim() || value,
            });
        });

        financialCurrencyOptions = sortCurrencyOptionRows(Array.from(merged.values()));
    };
    const resolveFinancialCurrencyOptions = (selected = 'VES') => {
        const base = (financialCurrencyOptions.length ? financialCurrencyOptions : [{ value: 'VES', label: 'VES' }])
            .map((row) => ({
                value: normalizeCurrencyCode(row.value || row.label || '', ''),
                label: String(row.label || row.value || '').trim(),
                legacy: Boolean(row.legacy),
            }))
            .filter((row) => row.value !== '');

        const normalizedSelected = normalizeCurrencyCode(selected, 'VES');
        if (!base.some((row) => row.value === normalizedSelected)) {
            base.push({
                value: normalizedSelected,
                label: `${normalizedSelected} | Sin tasa activa`,
                legacy: true,
            });
        }

        return sortCurrencyOptionRows(base);
    };
    const renderFinancialCurrencyOptions = (control, noteNode, selected = 'VES', dependentLabel = 'opciones vinculadas') => {
        const normalizedSelected = normalizeCurrencyCode(selected, 'VES');
        const options = resolveFinancialCurrencyOptions(normalizedSelected);
        const selectedOption = options.find((row) => row.value === normalizedSelected) || options[0] || { value: 'VES', label: 'VES', legacy: false };

        if (control instanceof HTMLSelectElement) {
            control.innerHTML = options.map((row) => `
                <option value="${e(row.value)}">${e(row.label || row.value)}</option>
            `).join('');
            control.value = selectedOption.value;
            control.dataset.selectedCurrency = selectedOption.value;
        } else {
            writeCurrencyControlValue(control, selectedOption.value);
        }

        if (noteNode instanceof HTMLElement) {
            const note = selectedOption.legacy
                ? `La moneda actual no tiene una tasa activa registrada. Puedes conservarla para editar este registro, pero las nuevas selecciones dependen de tasas activas.`
                : `Monedas disponibles segun las tasas activas registradas. Se filtran automaticamente las ${dependentLabel} por esta moneda.`;
            noteNode.innerHTML = `<i class="bi bi-info-circle me-1" aria-hidden="true"></i>${e(note)}`;
        }

        return selectedOption.value;
    };
    const normalizeCuentaMoneda = () => {
        return writeCurrencyControlValue(cuenta.moneda);
    };
    const renderCuentaCurrencyOptions = (selected = 'VES') => {
        return renderFinancialCurrencyOptions(cuenta.moneda, cuenta.currencyNote, selected, 'opciones de metodos de pago');
    };
    const getCuentaCurrencyMirror = () => {
        if (!(cuenta.form instanceof HTMLFormElement)) return null;

        let mirror = cuenta.form.querySelector('.js-master-cuenta-moneda-mirror');
        if (mirror instanceof HTMLInputElement) return mirror;

        mirror = document.createElement('input');
        mirror.type = 'hidden';
        mirror.name = 'moneda';
        mirror.className = 'js-master-cuenta-moneda-mirror';
        cuenta.form.appendChild(mirror);
        return mirror;
    };
    const setCuentaCurrencyLockState = (locked = false, currency = 'VES', movementCount = 0) => {
        if (!(cuenta.moneda instanceof HTMLSelectElement)) return;

        const normalizedCurrency = normalizeCurrencyCode(currency, 'VES');
        cuenta.moneda.dataset.currencyLocked = locked ? '1' : '0';
        cuenta.moneda.dataset.lockedValue = normalizedCurrency;
        cuenta.moneda.dataset.movementCount = String(Math.max(0, Number(movementCount || 0)));

        const mirror = getCuentaCurrencyMirror();
        if (locked) {
            cuenta.moneda.disabled = true;
            cuenta.moneda.setAttribute('aria-disabled', 'true');
            if (mirror instanceof HTMLInputElement) {
                mirror.value = normalizedCurrency;
            }
            if (cuenta.currencyNote instanceof HTMLElement) {
                const count = Math.max(0, Number(movementCount || 0));
                const label = count === 1 ? 'movimiento registrado' : 'movimientos registrados';
                cuenta.currencyNote.innerHTML = `<i class="bi bi-lock me-1" aria-hidden="true"></i>${e(`La cuenta ya tiene ${count} ${label}. La moneda queda bloqueada en ${normalizedCurrency}.`)}`;
            }
            return;
        }

        cuenta.moneda.disabled = false;
        cuenta.moneda.removeAttribute('aria-disabled');
        mirror?.remove();
    };
    const updateCuentaBalancePreview = (lockedValue = null) => {
        if (!(cuenta.saldoActualPreview instanceof HTMLElement)) return;
        const currentCurrency = readCurrencyControlValue(cuenta.moneda, 'VES');
        if (typeof lockedValue === 'number') {
            cuenta.saldoActualPreview.textContent = `${lockedValue.toFixed(2).replace('.', ',')} ${currentCurrency}`;
            if (cuenta.saldoActualNote instanceof HTMLElement) {
                cuenta.saldoActualNote.textContent = 'Saldo actual consolidado. Usa notas credito/debito para futuros ajustes.';
            }
            return;
        }
        const raw = cuenta.saldoInicial instanceof HTMLInputElement ? Number.parseFloat(String(cuenta.saldoInicial.value || '0')) : 0;
        const value = Number.isFinite(raw) ? raw : 0;
        cuenta.saldoActualPreview.textContent = `${value.toFixed(2).replace('.', ',')} ${currentCurrency}`;
        if (cuenta.saldoActualNote instanceof HTMLElement) {
            cuenta.saldoActualNote.textContent = 'Al guardar se registrara como saldo inicial y primer movimiento de la cuenta.';
        }
    };
    const ensureMetodoOptions = async (force = false) => {
        if (!force && metodoOptions.length) return true;
        try {
            const response = await fetch(urls.metodos.options, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('No se pudieron cargar los metodos de pago.');
            const payload = await response.json();
            syncFinancialCurrencyOptions(payload);
            metodoOptions = Array.isArray(payload?.rows) ? payload.rows : [];
            return true;
        } catch (err) {
            notify('error', err.message || 'No se pudieron cargar los metodos de pago.');
            return false;
        }
    };
    const ensureCuentaOptions = async (force = false) => {
        if (!force && cuentaOptions.length) return true;
        try {
            const response = await fetch(urls.cuentasFinancieras.options, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('No se pudieron cargar las cuentas financieras.');
            const payload = await response.json();
            syncFinancialCurrencyOptions(payload);
            cuentasFinancierasReady = payload?.meta?.available !== false;
            cuentasFinancierasUnavailableMessage = String(payload?.meta?.message || '').trim();
            cuentaOptions = Array.isArray(payload?.rows) ? payload.rows : [];
            return true;
        } catch (err) {
            notify('error', err.message || 'No se pudieron cargar las cuentas financieras.');
            return false;
        }
    };
    const renderCuentaMetodoOptions = (selectedIds = [], currency = '') => {
        if (!(cuenta.metodosList instanceof HTMLElement)) return;
        const selected = new Set(selectedIds.map((value) => Number(value)));
        const normalizedCurrency = normalizeCurrencyCode(currency, 'VES');
        if (!metodoOptions.length) {
            cuenta.metodosList.innerHTML = '<div class="master-linked-empty">No hay metodos de pago activos disponibles.</div>';
            return;
        }
        const compatibleRows = metodoOptions.filter((row) => normalizeCurrencyCode(row.moneda || '', '') === normalizedCurrency);
        if (!compatibleRows.length) {
            cuenta.metodosList.innerHTML = `<div class="master-linked-empty">No hay metodos activos en ${e(normalizedCurrency)}.</div>`;
            return;
        }
        cuenta.metodosList.innerHTML = compatibleRows.map((row) => {
            const rowCurrency = normalizeCurrencyCode(row.moneda || '', normalizedCurrency);
            return `
                <label class="master-linked-option">
                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="metodos_pago[]" value="${e(String(row.id))}" data-currency="${e(rowCurrency)}" ${selected.has(Number(row.id)) ? 'checked' : ''}>
                    <span class="d-grid gap-1">
                        <strong class="fw-semibold">${e(row.nombre || '-')}</strong>
                        <small>${e(row.label || rowCurrency)}</small>
                    </span>
                </label>
            `;
        }).join('');
    };
    const renderMetodoCuentaOptions = (selectedIds = [], currency = '') => {
        if (!(metodo.cuentasList instanceof HTMLElement)) return;
        const selected = new Set(selectedIds.map((value) => Number(value)));
        const normalizedCurrency = normalizeCurrencyCode(currency, 'VES');
        if (!cuentaOptions.length) {
            metodo.cuentasList.innerHTML = `<div class="master-linked-empty">${e(cuentasFinancierasReady ? 'No hay cuentas financieras activas disponibles.' : (cuentasFinancierasUnavailableMessage || 'Las tablas de cuentas financieras aun no estan disponibles.'))}</div>`;
            return;
        }
        const compatibleRows = cuentaOptions.filter((row) => normalizeCurrencyCode(row.moneda || '', '') === normalizedCurrency);
        if (!compatibleRows.length) {
            metodo.cuentasList.innerHTML = `<div class="master-linked-empty">${e(cuentasFinancierasReady ? `No hay cuentas activas en ${normalizedCurrency}.` : (cuentasFinancierasUnavailableMessage || 'Las tablas de cuentas financieras aun no estan disponibles.'))}</div>`;
            return;
        }
        metodo.cuentasList.innerHTML = compatibleRows.map((row) => {
            const rowCurrency = normalizeCurrencyCode(row.moneda || '', normalizedCurrency);
            return `
                <label class="master-linked-option">
                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="cuentas_financieras[]" value="${e(String(row.id))}" data-currency="${e(rowCurrency)}" ${selected.has(Number(row.id)) ? 'checked' : ''}>
                    <span class="d-grid gap-1">
                        <strong class="fw-semibold">${e(row.nombre || '-')}</strong>
                        <small>${e(row.label || rowCurrency)}</small>
                    </span>
                </label>
            `;
        }).join('');
    };
    const resolveLinkedSelectionCurrency = (form, selector) => {
        if (!(form instanceof HTMLFormElement)) return '';

        const currencies = Array.from(form.querySelectorAll(selector))
            .map((node) => node instanceof HTMLInputElement ? normalizeCurrencyCode(node.dataset.currency || '', '') : '')
            .filter((value) => value !== '');
        const uniqueCurrencies = Array.from(new Set(currencies));

        return uniqueCurrencies.length === 1 ? uniqueCurrencies[0] : '';
    };
    const sanitizeLinkedCurrencySelections = (formData, fieldName, options, currency) => {
        if (!(formData instanceof FormData)) return { changed: false, selected: [] };

        const normalizedCurrency = normalizeCurrencyCode(currency, 'VES');
        const selected = formData.getAll(fieldName)
            .map((value) => String(value || '').trim())
            .filter((value) => value !== '');

        if (!selected.length) {
            return { changed: false, selected: [] };
        }

        const allowedIds = new Set(
            options
                .filter((row) => normalizeCurrencyCode(row?.moneda || '', '') === normalizedCurrency)
                .map((row) => String(row?.id ?? '').trim())
                .filter((value) => value !== '')
        );

        const filtered = selected.filter((value) => allowedIds.has(value));
        if (filtered.length === selected.length) {
            return { changed: false, selected: filtered.map((value) => Number(value)).filter((value) => Number.isInteger(value) && value > 0) };
        }

        formData.delete(fieldName);
        filtered.forEach((value) => formData.append(fieldName, value));

        return {
            changed: true,
            selected: filtered.map((value) => Number(value)).filter((value) => Number.isInteger(value) && value > 0),
        };
    };
    const sanitizeCuentaLinkedSelections = (form, formData) => {
        if (!(form instanceof HTMLFormElement) || form !== cuenta.form) return;

        let currency = normalizeCurrencyCode(String(formData.get('moneda') || cuenta.moneda?.dataset.selectedCurrency || cuenta.moneda?.value || 'VES'), 'VES');
        const selectedMethodCurrency = resolveLinkedSelectionCurrency(form, 'input[name="metodos_pago[]"]:checked');
        if (selectedMethodCurrency !== '' && selectedMethodCurrency !== currency) {
            currency = renderCuentaCurrencyOptions(selectedMethodCurrency);
            if (cuenta.moneda instanceof HTMLSelectElement) {
                cuenta.moneda.value = currency;
                cuenta.moneda.dataset.selectedCurrency = currency;
            }
            formData.delete('moneda');
            formData.append('moneda', currency);
            updateCuentaBalancePreview(cuenta.saldoInicial instanceof HTMLInputElement && cuenta.saldoInicial.disabled ? Number(cuentaRows.get(Number(cuenta.id?.value || 0))?.saldo_actual ?? 0) : null);
        }
        const result = sanitizeLinkedCurrencySelections(formData, 'metodos_pago[]', metodoOptions, currency);
        if (!result.changed) return;

        renderCuentaMetodoOptions(result.selected, currency);
        notify('warning', `Se limpiaron metodos de pago que no coinciden con la moneda ${currency}.`);
    };
    const sanitizeMetodoLinkedSelections = (form, formData) => {
        if (!(form instanceof HTMLFormElement) || form !== metodo.form) return;

        let currency = normalizeCurrencyCode(String(formData.get('moneda') || metodo.moneda?.dataset.selectedCurrency || metodo.moneda?.value || 'VES'), 'VES');
        const selectedAccountCurrency = resolveLinkedSelectionCurrency(form, 'input[name="cuentas_financieras[]"]:checked');
        if (selectedAccountCurrency !== '' && selectedAccountCurrency !== currency) {
            currency = renderMetodoCurrencyOptions(selectedAccountCurrency);
            if (metodo.moneda instanceof HTMLSelectElement) {
                metodo.moneda.value = currency;
                metodo.moneda.dataset.selectedCurrency = currency;
            }
            formData.delete('moneda');
            formData.append('moneda', currency);
        }
        const result = sanitizeLinkedCurrencySelections(formData, 'cuentas_financieras[]', cuentaOptions, currency);
        if (!result.changed) return;

        renderMetodoCuentaOptions(result.selected, currency);
        notify('warning', `Se limpiaron cuentas financieras que no coinciden con la moneda ${currency}.`);
    };
    const resetCuentaForm = async () => {
        if (cuenta.form instanceof HTMLFormElement) cuenta.form.reset();
        if (cuenta.id instanceof HTMLInputElement) cuenta.id.value = '';
        if (cuenta.tipo instanceof HTMLSelectElement) cuenta.tipo.value = 'corriente';
        if (cuenta.saldoInicial instanceof HTMLInputElement) {
            cuenta.saldoInicial.value = '0';
            cuenta.saldoInicial.disabled = false;
        }
        if (cuenta.permiteNegativo instanceof HTMLInputElement) cuenta.permiteNegativo.checked = false;
        if (cuenta.activo instanceof HTMLInputElement) cuenta.activo.checked = true;
        if (cuenta.title instanceof HTMLElement) cuenta.title.textContent = 'Nueva cuenta financiera';
        clearCuentaErrors();
        await ensureMetodoOptions();
        const currency = renderCuentaCurrencyOptions('VES');
        setCuentaCurrencyLockState(false, currency, 0);
        updateCuentaBalancePreview();
        renderCuentaMetodoOptions([], currency);
    };
    const clearMetodoErrors = () => {
        [metodo.nombre, metodo.tipo, metodo.moneda, metodo.icono].forEach((n) => n?.classList.remove('is-invalid'));
        [metodo.errNombre, metodo.errTipo, metodo.errMoneda, metodo.errIcono, metodo.errCuentasFinancieras].forEach((n) => { if (n) n.textContent = ''; });
    };
    const setMetodoError = (field, msg) => {
        const map = {
            nombre: [metodo.nombre, metodo.errNombre],
            tipo: [metodo.tipo, metodo.errTipo],
            moneda: [metodo.moneda, metodo.errMoneda],
            icono: [metodo.icono, metodo.errIcono],
            cuentas_financieras: [null, metodo.errCuentasFinancieras],
        };
        const target = map[field];
        if (!target) return;
        target[0]?.classList.add('is-invalid');
        if (target[1]) target[1].textContent = msg;
    };
    const normalizeMetodoMoneda = () => {
        return writeCurrencyControlValue(metodo.moneda);
    };
    const renderMetodoCurrencyOptions = (selected = 'VES') => {
        return renderFinancialCurrencyOptions(metodo.moneda, metodo.currencyNote, selected, 'cuentas financieras');
    };
    const clearMetodoPreviewObjectUrl = () => {
        if (metodoPreviewObjectUrl) {
            URL.revokeObjectURL(metodoPreviewObjectUrl);
            metodoPreviewObjectUrl = null;
        }
    };
    const assetUrl = (path) => {
        const clean = String(path || '').replace(/^\/+/, '');
        return `${appBaseUrl}/${clean}`;
    };
    const resolveMetodoIconUrl = (value) => {
        const raw = String(value || '').trim();
        if (raw === '') return defaultMetodoIconUrl;
        if (/^https?:\/\//i.test(raw) || raw.startsWith('blob:') || raw.startsWith('data:')) return raw;
        return assetUrl(raw);
    };
    const setMetodoIconPreview = (iconUrl, text) => {
        if (metodo.preview instanceof HTMLImageElement) {
            metodo.preview.src = resolveMetodoIconUrl(iconUrl || defaultMetodoIconPath);
        }
        if (metodo.previewText instanceof HTMLElement) {
            metodo.previewText.innerHTML = `<i class="bi bi-info-circle me-1" aria-hidden="true"></i>${e(text || '')}`;
        }
    };
    const syncMetodoIconDefaultState = () => {
        if (!(metodo.usarIconoDefault instanceof HTMLInputElement) || !(metodo.icono instanceof HTMLInputElement)) return;
        if (metodo.usarIconoDefault.checked) {
            metodo.icono.value = '';
            clearMetodoPreviewObjectUrl();
            setMetodoIconPreview(defaultMetodoIconUrl, 'Se usara el icono por defecto en este metodo de pago.');
        }
    };
    const syncMetodoChangeAvailability = () => {
        if (!(metodo.tipo instanceof HTMLSelectElement) || !(metodo.permiteCambio instanceof HTMLInputElement)) return;
        const blocked = ['tarjeta', 'biopago'].includes(String(metodo.tipo.value || ''));
        metodo.permiteCambio.disabled = blocked;
        if (blocked) {
            metodo.permiteCambio.checked = false;
        }
        if (metodo.abreGaveta instanceof HTMLInputElement) {
            const allowDrawer = String(metodo.tipo.value || '') === 'efectivo';
            if (!allowDrawer) {
                metodo.abreGaveta.checked = false;
            }
            metodo.abreGaveta.disabled = !allowDrawer;
        }
    };
    const syncMetodoCashFlags = () => {
        if (metodo.permiteCambio instanceof HTMLInputElement && metodo.permiteCambio.checked) {
            if (metodo.usaEnCaja instanceof HTMLInputElement) metodo.usaEnCaja.checked = true;
            if (metodo.usaEnAperturaCaja instanceof HTMLInputElement) metodo.usaEnAperturaCaja.checked = true;
            if (metodo.requiereCierreCaja instanceof HTMLInputElement) metodo.requiereCierreCaja.checked = true;
            if (metodo.participaArqueoCaja instanceof HTMLInputElement) metodo.participaArqueoCaja.checked = true;
        }
        if (metodo.usaEnCaja instanceof HTMLInputElement && !metodo.usaEnCaja.checked) {
            if (metodo.usaEnAperturaCaja instanceof HTMLInputElement) metodo.usaEnAperturaCaja.checked = false;
            if (metodo.requiereCierreCaja instanceof HTMLInputElement) metodo.requiereCierreCaja.checked = false;
            if (metodo.participaArqueoCaja instanceof HTMLInputElement) metodo.participaArqueoCaja.checked = false;
            if (metodo.abreGaveta instanceof HTMLInputElement) metodo.abreGaveta.checked = false;
        }
        if (metodo.requiereCierreCaja instanceof HTMLInputElement && !metodo.requiereCierreCaja.checked) {
            if (metodo.participaArqueoCaja instanceof HTMLInputElement) metodo.participaArqueoCaja.checked = false;
        }
    };
    const resetMetodoForm = async () => {
        if (metodo.form instanceof HTMLFormElement) metodo.form.reset();
        if (metodo.id) metodo.id.value = '';
        if (metodo.tipo instanceof HTMLSelectElement) metodo.tipo.value = 'efectivo';
        writeCurrencyControlValue(metodo.moneda, 'VES');
        if (metodo.activo instanceof HTMLInputElement) metodo.activo.checked = true;
        if (metodo.permiteCambio instanceof HTMLInputElement) metodo.permiteCambio.checked = true;
        if (metodo.usaEnCaja instanceof HTMLInputElement) metodo.usaEnCaja.checked = true;
        if (metodo.usaEnAperturaCaja instanceof HTMLInputElement) metodo.usaEnAperturaCaja.checked = true;
        if (metodo.requiereCierreCaja instanceof HTMLInputElement) metodo.requiereCierreCaja.checked = true;
        if (metodo.participaArqueoCaja instanceof HTMLInputElement) metodo.participaArqueoCaja.checked = true;
        if (metodo.abreGaveta instanceof HTMLInputElement) metodo.abreGaveta.checked = true;
        if (metodo.ordenCaja instanceof HTMLInputElement) metodo.ordenCaja.value = '0';
        if (metodo.usarIconoDefault instanceof HTMLInputElement) metodo.usarIconoDefault.checked = false;
        if (metodo.title) metodo.title.textContent = 'Nuevo metodo de pago';
        clearMetodoPreviewObjectUrl();
        setMetodoIconPreview(defaultMetodoIconUrl, 'Sin icono cargado, se usara el icono por defecto.');
        clearMetodoErrors();
        await ensureCuentaOptions();
        const currency = renderMetodoCurrencyOptions('VES');
        renderMetodoCuentaOptions([], currency);
        syncMetodoChangeAvailability();
        syncMetodoCashFlags();
    };
    const clearPosEquipoErrors = () => {
        posEquipo.driver?.classList.remove('is-invalid');
        if (posEquipo.errDriver instanceof HTMLElement) posEquipo.errDriver.textContent = '';
    };
    const setPosEquipoError = (field, msg) => {
        if (field !== 'integracion_driver') return;
        posEquipo.driver?.classList.add('is-invalid');
        if (posEquipo.errDriver instanceof HTMLElement) posEquipo.errDriver.textContent = msg;
    };
    const resetPosEquipoForm = () => {
        if (posEquipo.form instanceof HTMLFormElement) posEquipo.form.reset();
        if (posEquipo.id instanceof HTMLInputElement) posEquipo.id.value = '';
        if (posEquipo.codigo instanceof HTMLInputElement) posEquipo.codigo.value = '';
        if (posEquipo.nombre instanceof HTMLInputElement) posEquipo.nombre.value = '';
        if (posEquipo.usaCaja instanceof HTMLInputElement) posEquipo.usaCaja.checked = true;
        if (posEquipo.aperturaAuto instanceof HTMLInputElement) posEquipo.aperturaAuto.checked = false;
        if (posEquipo.driver instanceof HTMLSelectElement) posEquipo.driver.value = 'ninguno';
        if (posEquipo.title instanceof HTMLElement) posEquipo.title.textContent = 'Configuracion comercial del equipo';
        clearPosEquipoErrors();
    };
    const openEditPosEquipo = (rec) => {
        if (!rec) return;
        resetPosEquipoForm();
        if (posEquipo.id instanceof HTMLInputElement) posEquipo.id.value = String(rec.id ?? '');
        if (posEquipo.codigo instanceof HTMLInputElement) posEquipo.codigo.value = String(rec.codigo ?? '');
        if (posEquipo.nombre instanceof HTMLInputElement) posEquipo.nombre.value = String(rec.nombre ?? '');
        if (posEquipo.usaCaja instanceof HTMLInputElement) posEquipo.usaCaja.checked = Boolean(rec.usa_caja_registradora);
        if (posEquipo.aperturaAuto instanceof HTMLInputElement) posEquipo.aperturaAuto.checked = Boolean(rec.apertura_automatica);
        if (posEquipo.driver instanceof HTMLSelectElement) posEquipo.driver.value = String(rec.integracion_driver ?? 'ninguno');
        if (posEquipo.title instanceof HTMLElement) posEquipo.title.textContent = 'Editar configuracion comercial del equipo';
        clearPosEquipoErrors();
        posEquipoModal?.show();
    };
    const clearBiopagoErrors = () => {
        [
            biopago.nombre,
            biopago.ambito,
            biopago.sucursal,
            biopago.equipo,
            biopago.proveedor,
            biopago.modo,
            biopago.timeout,
            biopago.cierre,
            biopago.afiliacion,
            biopago.terminal,
            biopago.merchant,
            biopago.apiBase,
            biopago.apiUsuario,
            biopago.apiClave,
            biopago.observaciones,
        ].forEach((n) => n?.classList.remove('is-invalid'));
        [
            biopago.errNombre,
            biopago.errAmbito,
            biopago.errSucursal,
            biopago.errEquipo,
            biopago.errProveedor,
            biopago.errModo,
            biopago.errTimeout,
            biopago.errCierre,
            biopago.errAfiliacion,
            biopago.errTerminal,
            biopago.errMerchant,
            biopago.errApiBase,
            biopago.errApiUsuario,
            biopago.errApiClave,
            biopago.errObservaciones,
        ].forEach((n) => {
            if (n) n.textContent = '';
        });
    };
    const setBiopagoError = (field, msg) => {
        const map = {
            nombre: [biopago.nombre, biopago.errNombre],
            ambito: [biopago.ambito, biopago.errAmbito],
            sucursal_id: [biopago.sucursal, biopago.errSucursal],
            equipo_id: [biopago.equipo, biopago.errEquipo],
            proveedor: [biopago.proveedor, biopago.errProveedor],
            modo: [biopago.modo, biopago.errModo],
            timeout_segundos: [biopago.timeout, biopago.errTimeout],
            cierre_operativo_hora: [biopago.cierre, biopago.errCierre],
            afiliacion_codigo: [biopago.afiliacion, biopago.errAfiliacion],
            terminal_codigo: [biopago.terminal, biopago.errTerminal],
            merchant_codigo: [biopago.merchant, biopago.errMerchant],
            api_base_url: [biopago.apiBase, biopago.errApiBase],
            api_usuario: [biopago.apiUsuario, biopago.errApiUsuario],
            api_clave: [biopago.apiClave, biopago.errApiClave],
            observaciones: [biopago.observaciones, biopago.errObservaciones],
        };
        const target = map[field];
        if (!target) return;
        target[0]?.classList.add('is-invalid');
        if (target[1]) target[1].textContent = msg;
    };
    const renderBiopagoTargetOptions = (selectedSucursal = '', selectedEquipo = '') => {
        if (biopago.sucursal instanceof HTMLSelectElement) {
            const s = String(selectedSucursal || '');
            const options = ['<option value="">Seleccione una sucursal...</option>'];
            biopagoOptions.sucursales.forEach((item) => {
                const value = String(item.id);
                const selected = value === s ? ' selected' : '';
                const label = `${item.label || `${item.codigo} | ${item.nombre}`}${item.activo ? '' : ' (Inactiva)'}`;
                options.push(`<option value="${e(value)}"${selected}>${e(label)}</option>`);
            });
            biopago.sucursal.innerHTML = options.join('');
        }
        if (biopago.equipo instanceof HTMLSelectElement) {
            const s = String(selectedEquipo || '');
            const options = ['<option value="">Seleccione un equipo...</option>'];
            biopagoOptions.equipos.forEach((item) => {
                const value = String(item.id);
                const selected = value === s ? ' selected' : '';
                const label = `${item.label || `${item.codigo} | ${item.nombre}`}${item.activo ? '' : ' (Inactivo)'}`;
                options.push(`<option value="${e(value)}"${selected}>${e(label)}</option>`);
            });
            biopago.equipo.innerHTML = options.join('');
        }
    };
    const syncBiopagoScope = () => {
        if (!(biopago.ambito instanceof HTMLSelectElement)) return;
        const scope = String(biopago.ambito.value || 'global');
        const isSucursal = scope === 'sucursal';
        const isEquipo = scope === 'equipo';

        if (biopago.sucursalWrap instanceof HTMLElement) biopago.sucursalWrap.classList.toggle('d-none', !isSucursal);
        if (biopago.equipoWrap instanceof HTMLElement) biopago.equipoWrap.classList.toggle('d-none', !isEquipo);
        if (!isSucursal && biopago.sucursal instanceof HTMLSelectElement) biopago.sucursal.value = '';
        if (!isEquipo && biopago.equipo instanceof HTMLSelectElement) biopago.equipo.value = '';
    };
    const loadBiopagoOptions = async (force = false) => {
        if (!force && biopagoOptions.loaded) return true;
        try {
            const response = await fetch(urls.biopago.options, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('No se pudieron cargar opciones de BioPago.');
            const payload = await response.json();
            biopagoOptions = {
                loaded: true,
                sucursales: Array.isArray(payload.sucursales) ? payload.sucursales : [],
                equipos: Array.isArray(payload.equipos) ? payload.equipos : [],
                defaults: {
                    timeout_segundos: Number(payload?.meta?.default_timeout_segundos || 30),
                    cierre_operativo_hora: String(payload?.meta?.default_cierre_operativo_hora || '23:00'),
                    proveedor: String(payload?.meta?.proveedor || 'BDV'),
                },
            };
            return true;
        } catch (err) {
            notify('error', err.message || 'No se pudieron cargar opciones de BioPago.');
            return false;
        }
    };
    const resetBiopagoForm = (selectedSucursal = '', selectedEquipo = '') => {
        if (biopago.form instanceof HTMLFormElement) biopago.form.reset();
        if (biopago.id instanceof HTMLInputElement) biopago.id.value = '';
        if (biopago.title instanceof HTMLElement) biopago.title.textContent = 'Nueva configuracion BioPago';
        if (biopago.ambito instanceof HTMLSelectElement) biopago.ambito.value = 'global';
        if (biopago.proveedor instanceof HTMLInputElement) biopago.proveedor.value = biopagoOptions.defaults.proveedor || 'BDV';
        if (biopago.modo instanceof HTMLSelectElement) biopago.modo.value = 'produccion';
        if (biopago.timeout instanceof HTMLInputElement) biopago.timeout.value = String(biopagoOptions.defaults.timeout_segundos || 30);
        if (biopago.cierre instanceof HTMLInputElement) biopago.cierre.value = biopagoOptions.defaults.cierre_operativo_hora || '23:00';
        if (biopago.fallback instanceof HTMLInputElement) biopago.fallback.checked = true;
        if (biopago.activo instanceof HTMLInputElement) biopago.activo.checked = false;
        if (biopago.limpiarCredenciales instanceof HTMLInputElement) biopago.limpiarCredenciales.checked = false;
        renderBiopagoTargetOptions(selectedSucursal, selectedEquipo);
        clearBiopagoErrors();
        syncBiopagoScope();
    };
    const openCreateBiopago = async () => {
        if (!(await loadBiopagoOptions())) return;
        resetBiopagoForm();
        biopagoModal?.show();
    };
    const openEditBiopago = async (rec) => {
        if (!rec) return;
        if (!(await loadBiopagoOptions())) return;
        resetBiopagoForm(String(rec.sucursal_id ?? ''), String(rec.equipo_id ?? ''));
        if (biopago.id instanceof HTMLInputElement) biopago.id.value = String(rec.id ?? '');
        if (biopago.nombre instanceof HTMLInputElement) biopago.nombre.value = String(rec.nombre ?? '');
        if (biopago.ambito instanceof HTMLSelectElement) biopago.ambito.value = String(rec.ambito ?? 'global');
        if (biopago.sucursal instanceof HTMLSelectElement) biopago.sucursal.value = String(rec.sucursal_id ?? '');
        if (biopago.equipo instanceof HTMLSelectElement) biopago.equipo.value = String(rec.equipo_id ?? '');
        if (biopago.proveedor instanceof HTMLInputElement) biopago.proveedor.value = String(rec.proveedor ?? 'BDV');
        if (biopago.modo instanceof HTMLSelectElement) biopago.modo.value = String(rec.modo ?? 'produccion');
        if (biopago.timeout instanceof HTMLInputElement) biopago.timeout.value = String(rec.timeout_segundos ?? 30);
        if (biopago.cierre instanceof HTMLInputElement) biopago.cierre.value = String(rec.cierre_operativo_hora ?? '');
        if (biopago.afiliacion instanceof HTMLInputElement) biopago.afiliacion.value = String(rec.afiliacion_codigo ?? '');
        if (biopago.terminal instanceof HTMLInputElement) biopago.terminal.value = String(rec.terminal_codigo ?? '');
        if (biopago.merchant instanceof HTMLInputElement) biopago.merchant.value = String(rec.merchant_codigo ?? '');
        if (biopago.apiBase instanceof HTMLInputElement) biopago.apiBase.value = String(rec.api_base_url ?? '');
        if (biopago.apiUsuario instanceof HTMLInputElement) biopago.apiUsuario.value = '';
        if (biopago.apiClave instanceof HTMLInputElement) biopago.apiClave.value = '';
        if (biopago.observaciones instanceof HTMLTextAreaElement) biopago.observaciones.value = String(rec.observaciones ?? '');
        if (biopago.fallback instanceof HTMLInputElement) biopago.fallback.checked = Boolean(rec.permite_fallback_manual);
        if (biopago.activo instanceof HTMLInputElement) biopago.activo.checked = Boolean(rec.activo);
        if (biopago.limpiarCredenciales instanceof HTMLInputElement) biopago.limpiarCredenciales.checked = false;
        if (biopago.title instanceof HTMLElement) biopago.title.textContent = 'Editar configuracion BioPago';
        clearBiopagoErrors();
        syncBiopagoScope();
        biopagoModal?.show();
    };
    const openCreateTasa = () => {
        resetTasaForm();
        tasaModal?.show();
    };
    const openEditTasa = (rec) => {
        if (!rec) return;
        resetTasaForm();
        if (tasa.id) tasa.id.value = String(rec.id ?? '');
        renderTasaCurrencyOptions(String(rec.moneda_origen ?? ''), String(rec.moneda_destino ?? ''));
        if (tasa.valor) tasa.valor.value = rec.valor ?? '';
        if (tasa.fuente) tasa.fuente.value = rec.fuente ?? 'Manual';
        if (tasa.fecha) tasa.fecha.value = rec.fecha ?? todayIso();
        if (tasa.vigenciaHoras instanceof HTMLInputElement) tasa.vigenciaHoras.value = String(rec.vigencia_horas ?? 24);
        const providerValue = (() => {
            const raw = String(rec.proveedor_auto || '').trim().toLowerCase();
            if (raw) return raw;
            const source = String(rec.fuente || '').toLowerCase();
            if (source.includes('binance')) return 'binance';
            if (source.includes('bcv')) return 'bcv';
            if (source.includes('api') || source.includes('http')) return 'http_json';
            return 'manual';
        })();
        renderTasaProviderOptions(providerValue);
        if (tasa.provider instanceof HTMLSelectElement) tasa.provider.value = providerValue;
        if (tasa.providerConfig instanceof HTMLTextAreaElement) {
            const raw = String(rec.proveedor_config_json ?? '').trim();
            if (raw) {
                try {
                    tasa.providerConfig.value = JSON.stringify(JSON.parse(raw), null, 2);
                } catch {
                    tasa.providerConfig.value = raw;
                }
            } else {
                tasa.providerConfig.value = '';
            }
        }
        if (tasa.aprobado) tasa.aprobado.checked = Boolean(rec.aprobado);
        if (tasa.title) tasa.title.textContent = 'Editar tasa de cambio';
        clearTasaErrors();
        setTasaProviderState();
        setTasaAutoInfo('Editando tasa existente. Puedes sobrescribir el valor con el proveedor configurado.');
        tasaModal?.show();
    };
    const openCreateCat = () => {
        resetCatForm();
        catModal?.show();
    };
    const openEditCat = (rec) => {
        if (!rec) return;
        resetCatForm();
        if (cat.id) cat.id.value = String(rec.id ?? '');
        if (cat.nombre instanceof HTMLInputElement) cat.nombre.value = rec.nombre ?? '';
        if (cat.descripcion instanceof HTMLTextAreaElement) cat.descripcion.value = rec.descripcion ?? '';
        if (cat.activo instanceof HTMLInputElement) cat.activo.checked = Boolean(rec.activo);
        if (cat.title) cat.title.textContent = 'Editar categoria de producto';
        clearCatErrors();
        catModal?.show();
    };
    const openCreateLista = () => {
        resetListaForm();
        listaModal?.show();
    };
    const openEditLista = (rec) => {
        if (!rec) return;
        resetListaForm();
        if (lista.id) lista.id.value = String(rec.id ?? '');
        if (lista.nombre instanceof HTMLInputElement) lista.nombre.value = rec.nombre ?? '';
        if (lista.moneda instanceof HTMLInputElement) lista.moneda.value = String(rec.moneda ?? 'VES').toUpperCase();
        if (lista.descripcion instanceof HTMLTextAreaElement) lista.descripcion.value = rec.descripcion ?? '';
        if (lista.activo instanceof HTMLInputElement) lista.activo.checked = Boolean(rec.activo);
        if (lista.title) lista.title.textContent = 'Editar lista de precios';
        clearListaErrors();
        normalizeListaMoneda();
        listaModal?.show();
    };
    const openCreateCuenta = async () => {
        if (!cuentasFinancierasReady) {
            notify('error', cuentasFinancierasUnavailableMessage || 'Las tablas de cuentas financieras aun no estan disponibles.');
            return;
        }
        await resetCuentaForm();
        cuentaModal?.show();
    };
    const openEditCuenta = async (rec) => {
        if (!rec || !cuentasFinancierasReady) {
            if (!cuentasFinancierasReady) {
                notify('error', cuentasFinancierasUnavailableMessage || 'Las tablas de cuentas financieras aun no estan disponibles.');
            }
            return;
        }
        await resetCuentaForm();
        if (cuenta.id instanceof HTMLInputElement) cuenta.id.value = String(rec.id ?? '');
        if (cuenta.nombre instanceof HTMLInputElement) cuenta.nombre.value = rec.nombre ?? '';
        if (cuenta.institucion instanceof HTMLInputElement) cuenta.institucion.value = rec.institucion ?? '';
        if (cuenta.tipo instanceof HTMLSelectElement) cuenta.tipo.value = rec.tipo_cuenta ?? 'corriente';
        const currency = renderCuentaCurrencyOptions(String(rec.moneda ?? 'VES'));
        setCuentaCurrencyLockState(!Boolean(rec.can_change_currency ?? true), currency, Number(rec.movimientos_count ?? 0));
        if (cuenta.titular instanceof HTMLInputElement) cuenta.titular.value = rec.titular ?? '';
        if (cuenta.documento instanceof HTMLInputElement) cuenta.documento.value = rec.documento_titular ?? '';
        if (cuenta.numero instanceof HTMLInputElement) cuenta.numero.value = rec.numero_cuenta ?? '';
        if (cuenta.telefono instanceof HTMLInputElement) cuenta.telefono.value = rec.telefono ?? '';
        if (cuenta.email instanceof HTMLInputElement) cuenta.email.value = rec.email ?? '';
        if (cuenta.descripcion instanceof HTMLTextAreaElement) cuenta.descripcion.value = rec.descripcion ?? '';
        if (cuenta.saldoInicial instanceof HTMLInputElement) {
            cuenta.saldoInicial.value = String(rec.saldo_inicial ?? 0);
            cuenta.saldoInicial.disabled = true;
        }
        if (cuenta.permiteNegativo instanceof HTMLInputElement) cuenta.permiteNegativo.checked = Boolean(rec.permite_saldo_negativo);
        if (cuenta.activo instanceof HTMLInputElement) cuenta.activo.checked = Boolean(rec.activo);
        if (cuenta.title instanceof HTMLElement) cuenta.title.textContent = 'Editar cuenta financiera';
        clearCuentaErrors();
        renderCuentaMetodoOptions(Array.isArray(rec.metodos_pago_ids) ? rec.metodos_pago_ids : [], currency);
        updateCuentaBalancePreview(Number(rec.saldo_actual ?? 0));
        cuentaModal?.show();
    };
    const openCreateMetodo = async () => {
        await resetMetodoForm();
        metodoModal?.show();
    };
    const openEditMetodo = async (rec) => {
        if (!rec) return;
        await resetMetodoForm();
        if (metodo.id) metodo.id.value = String(rec.id ?? '');
        if (metodo.nombre instanceof HTMLInputElement) metodo.nombre.value = rec.nombre ?? '';
        if (metodo.tipo instanceof HTMLSelectElement) metodo.tipo.value = rec.tipo ?? 'efectivo';
        const currency = renderMetodoCurrencyOptions(String(rec.moneda ?? 'VES'));
        if (metodo.activo instanceof HTMLInputElement) metodo.activo.checked = Boolean(rec.activo);
        if (metodo.permiteCambio instanceof HTMLInputElement) metodo.permiteCambio.checked = Boolean(rec.permite_cambio);
        if (metodo.usaEnCaja instanceof HTMLInputElement) metodo.usaEnCaja.checked = Boolean(rec.usa_en_caja);
        if (metodo.usaEnAperturaCaja instanceof HTMLInputElement) metodo.usaEnAperturaCaja.checked = Boolean(rec.usa_en_apertura_caja);
        if (metodo.requiereCierreCaja instanceof HTMLInputElement) metodo.requiereCierreCaja.checked = Boolean(rec.requiere_declaracion_cierre);
        if (metodo.participaArqueoCaja instanceof HTMLInputElement) metodo.participaArqueoCaja.checked = Boolean(rec.participa_arqueo_caja);
        if (metodo.abreGaveta instanceof HTMLInputElement) metodo.abreGaveta.checked = Boolean(rec.abre_gaveta);
        if (metodo.ordenCaja instanceof HTMLInputElement) metodo.ordenCaja.value = String(rec.orden_caja ?? 0);
        if (metodo.usarIconoDefault instanceof HTMLInputElement) metodo.usarIconoDefault.checked = false;
        if (metodo.title) metodo.title.textContent = 'Editar metodo de pago';
        clearMetodoPreviewObjectUrl();
        const iconoPath = String(rec.icono_path ?? defaultMetodoIconPath);
        const iconoUrl = String(rec.icono_url ?? iconoPath);
        if (iconoPath === defaultMetodoIconPath) {
            setMetodoIconPreview(iconoUrl, 'Este metodo usa el icono por defecto.');
        } else {
            setMetodoIconPreview(iconoUrl, 'Icono personalizado activo. Puedes reemplazarlo o volver al predeterminado.');
        }
        clearMetodoErrors();
        renderMetodoCuentaOptions(Array.isArray(rec.cuentas_financieras_ids) ? rec.cuentas_financieras_ids : [], currency);
        syncMetodoChangeAvailability();
        syncMetodoCashFlags();
        metodoModal?.show();
    };
    const loadAutoTasa = async () => {
        if (!(tasa.provider instanceof HTMLSelectElement)) return;
        const provider = tasa.provider.value;
        if (provider === 'manual') {
            setTasaAutoInfo('Selecciona BCV, Binance o API HTTP/JSON para generar automaticamente.', 'info');
            return;
        }

        const origen = tasa.monedaOrigen instanceof HTMLSelectElement ? tasa.monedaOrigen.value.trim().toUpperCase() : '';
        const destino = tasa.monedaDestino instanceof HTMLSelectElement ? tasa.monedaDestino.value.trim().toUpperCase() : '';
        const fecha = tasa.fecha instanceof HTMLInputElement ? tasa.fecha.value : '';
        const vigenciaHoras = tasa.vigenciaHoras instanceof HTMLInputElement ? String(tasa.vigenciaHoras.value || '').trim() : '';
        const providerConfigRaw = tasa.providerConfig instanceof HTMLTextAreaElement ? String(tasa.providerConfig.value || '').trim() : '';
        if (!origen) return setTasaError('moneda_origen', 'Selecciona moneda origen.');
        if (!destino) return setTasaError('moneda_destino', 'Selecciona moneda destino.');

        if (tasa.autoRun instanceof HTMLButtonElement) tasa.autoRun.disabled = true;
        clearTasaErrors();
        setTasaAutoInfo('Consultando proveedor automatico...');

        const formData = new FormData();
        formData.append('provider', provider);
        formData.append('moneda_origen', origen);
        formData.append('moneda_destino', destino);
        if (fecha) formData.append('fecha', fecha);
        if (vigenciaHoras) formData.append('vigencia_horas', vigenciaHoras);
        if (providerConfigRaw) formData.append('proveedor_config_json', providerConfigRaw);

        try {
            const response = await fetch(urls.tasas.auto, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            if (response.status === 422) {
                const payload = await response.json();
                const errors = payload.errors || {};
                Object.keys(errors).forEach((field) => setTasaError(field, Array.isArray(errors[field]) ? errors[field][0] : String(errors[field])));
                setTasaAutoInfo(payload.message || 'No fue posible generar la tasa automatica.', 'error');
                return;
            }
            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                throw new Error(payload.message || 'No fue posible generar la tasa automatica.');
            }

            const payload = await response.json();
            const data = payload?.data || {};
            if (tasa.valor instanceof HTMLInputElement) tasa.valor.value = String(data.valor ?? '');
            if (tasa.fuente instanceof HTMLInputElement) tasa.fuente.value = String(data.fuente ?? 'Automatico');
            if (tasa.fecha instanceof HTMLInputElement && data.fecha) tasa.fecha.value = String(data.fecha);
            if (tasa.vigenciaHoras instanceof HTMLInputElement && data.vigencia_horas) tasa.vigenciaHoras.value = String(data.vigencia_horas);
            const capturedAt = data?.meta?.captured_at ? ` (${data.meta.captured_at})` : '';
            setTasaAutoInfo(`Tasa cargada desde ${String(data.provider || provider).toUpperCase()}${capturedAt}.`, 'success');
            notify('success', 'Tasa automatica cargada correctamente.');
        } catch (err) {
            const message = err instanceof Error ? err.message : 'No fue posible generar la tasa automatica.';
            setTasaAutoInfo(message, 'error');
            notify('error', message);
        } finally {
            setTasaProviderState();
        }
    };

    const openCreateSuc = () => { resetSucForm(); sucModal?.show(); };
    const openEditSuc = (rec) => {
        if (!rec) return;
        clearSucErrors();
        if (suc.id) suc.id.value = String(rec.id ?? '');
        if (suc.codigo) suc.codigo.value = rec.codigo ?? '';
        if (suc.nombre) suc.nombre.value = rec.nombre ?? '';
        if (suc.direccion) suc.direccion.value = rec.direccion ?? '';
        if (suc.activo) suc.activo.checked = Boolean(rec.activo);
        if (suc.title) suc.title.textContent = 'Editar sucursal';
        sucModal?.show();
    };
    const openCreateAlm = async () => {
        if (!(await loadBranches())) return;
        resetAlmForm();
        almModal?.show();
    };
    const openEditAlm = async (rec) => {
        if (!rec) return;
        if (!(await loadBranches())) return;
        resetAlmForm(String(rec.sucursal_id ?? ''));
        if (alm.id) alm.id.value = String(rec.id ?? '');
        if (alm.sucursal) alm.sucursal.value = String(rec.sucursal_id ?? '');
        if (alm.codigo) alm.codigo.value = rec.codigo ?? '';
        if (alm.nombre) alm.nombre.value = rec.nombre ?? '';
        if (alm.direccion) alm.direccion.value = rec.direccion ?? '';
        if (alm.activo) alm.activo.checked = Boolean(rec.activo);
        if (alm.title) alm.title.textContent = 'Editar almacen';
        almModal?.show();
    };
    const openCreateImp = () => { resetImpForm(); impModal?.show(); };
    const openEditImp = (rec) => {
        if (!rec) return;
        clearImpErrors();
        if (imp.id) imp.id.value = String(rec.id ?? '');
        if (imp.nombre) imp.nombre.value = rec.nombre ?? '';
        if (imp.tipo) imp.tipo.value = rec.tipo ?? 'iva';
        if (imp.porcentaje) imp.porcentaje.value = rec.porcentaje ?? '0.00';
        if (imp.activo) imp.activo.checked = Boolean(rec.activo);
        if (imp.title) imp.title.textContent = 'Editar impuesto';
        syncImpTipo();
        impModal?.show();
    };
    const openCreateIgtf = () => { resetIgtfForm(); igtfModal?.show(); };
    const openEditIgtf = (rec) => {
        if (!rec) return;
        clearIgtfErrors();
        if (igtf.id) igtf.id.value = String(rec.id ?? '');
        if (igtf.nombre) igtf.nombre.value = rec.nombre ?? '';
        if (igtf.porcentaje) igtf.porcentaje.value = rec.porcentaje ?? '0.00';
        if (igtf.moneda) igtf.moneda.value = rec.moneda ?? '';
        if (igtf.vigenciaInicio) igtf.vigenciaInicio.value = rec.vigencia_inicio ?? '';
        if (igtf.vigenciaFin) igtf.vigenciaFin.value = rec.vigencia_fin ?? '';
        if (igtf.descripcion) igtf.descripcion.value = rec.descripcion ?? '';
        if (igtf.activo) igtf.activo.checked = Boolean(rec.activo);
        if (igtf.title) igtf.title.textContent = 'Editar regla IGTF';
        normalizeCurrencyInput();
        igtfModal?.show();
    };
    const openCreateSerie = async () => {
        if (!(await loadSeriesBranches())) return;
        resetSerieForm();
        serieModal?.show();
    };
    const openEditSerie = async (rec) => {
        if (!rec) return;
        if (!(await loadSeriesBranches())) return;
        resetSerieForm(String(rec.sucursal_id ?? ''));
        if (serie.id) serie.id.value = String(rec.id ?? '');
        if (serie.sucursal) serie.sucursal.value = String(rec.sucursal_id ?? '');
        if (serie.terminal) serie.terminal.value = rec.terminal ?? '';
        if (serie.tipo) serie.tipo.value = rec.tipo_documento ?? 'factura';
        if (serie.prefijo) serie.prefijo.value = rec.prefijo ?? '';
        if (serie.correlativo) serie.correlativo.value = String(rec.correlativo_actual ?? 0);
        if (serie.longitud) serie.longitud.value = String(rec.longitud ?? 8);
        if (serie.activo) serie.activo.checked = Boolean(rec.activo);
        if (serie.title) serie.title.textContent = 'Editar serie';
        clearSerieErrors();
        updateSeriePreview();
        serieModal?.show();
    };

    const submitEntity = async (entity, form, submitBtn, endpoints, onError, successMsg) => {
        const formData = new FormData(form);
        normalizeFormNumericControls(form, formData);
        normalizeFormBooleanControls(form, formData);
        syncMasterCurrencyFieldForSubmit(form, formData);
        sanitizeCuentaLinkedSelections(form, formData);
        sanitizeMetodoLinkedSelections(form, formData);
        setFormErrorSummary(form, '');
        const id = formData.get('id');
        const hasId = id !== null && String(id).trim() !== '';
        const endpoint = hasId ? endpoints.update.replace('__id__', encodeURIComponent(String(id))) : endpoints.store;
        if (hasId) formData.append('_method', 'PUT');
        if (submitBtn instanceof HTMLButtonElement) submitBtn.disabled = true;
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            if (response.status === 422) {
                const payload = await response.json();
                const errors = payload.errors || {};
                const fallbackMessage = String(payload?.message || '').trim();
                let firstField = '';
                let firstMessage = '';
                Object.keys(errors).forEach((field) => {
                    const message = Array.isArray(errors[field]) ? errors[field][0] : String(errors[field]);
                    onError(field, message);
                    if (firstMessage === '') {
                        firstField = field;
                        firstMessage = String(message || '').trim();
                    }
                });
                if (firstMessage !== '') {
                    notify('error', firstMessage);
                } else if (fallbackMessage !== '') {
                    notify('error', fallbackMessage);
                }
                setFormErrorSummary(form, firstMessage || fallbackMessage);
                const firstInvalid = form.querySelector('.is-invalid')
                    || (firstField ? form.querySelector(`[name="${CSS.escape(firstField)}"], [name="${CSS.escape(firstField)}[]"]`) : null);
                if (firstInvalid instanceof HTMLElement) {
                    firstInvalid.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
                    if (firstInvalid instanceof HTMLInputElement || firstInvalid instanceof HTMLSelectElement || firstInvalid instanceof HTMLTextAreaElement) {
                        firstInvalid.focus({ preventScroll: true });
                    }
                }
                return false;
            }
            if (!response.ok) {
                let message = `No se pudo guardar ${entity}.`;
                try {
                    const payload = await response.json();
                    const serverMessage = String(payload?.message || '').trim();
                    if (serverMessage !== '') message = serverMessage;
                } catch {
                    // Ignore non-JSON error responses.
                }
                setFormErrorSummary(form, message);
                throw new Error(message);
            }
            notify('success', hasId ? `${successMsg} actualizado correctamente.` : `${successMsg} creado correctamente.`);
            return true;
        } catch (err) {
            notify('error', err.message || `Error guardando ${entity}.`);
            return false;
        } finally {
            if (submitBtn instanceof HTMLButtonElement) submitBtn.disabled = false;
        }
    };

    const deleteEntity = async (id, endpointTpl, title, text, successMsg) => {
        if (!Number.isInteger(id) || id <= 0) return;
        const ok = await confirmAction({ title, text, confirmButtonText: 'Si, eliminar', cancelButtonText: 'Cancelar', icon: 'warning' });
        if (!ok) return;
        const formData = new FormData();
        formData.append('_method', 'DELETE');
        try {
            const response = await fetch(endpointTpl.replace('__id__', encodeURIComponent(String(id))), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                throw new Error(payload.message || 'No se pudo eliminar.');
            }
            notify('success', successMsg);
            await loadCurrent();
        } catch (err) {
            notify('error', err.message || 'No se pudo eliminar.');
        }
    };

    const deleteCuentaFinanciera = async (id) => {
        if (!Number.isInteger(id) || id <= 0) return;
        const record = cuentaRows.get(id) || {};
        const label = String(record?.nombre || `#${id}`).trim();
        const result = await window.BISAlerts.confirm({
            icon: 'warning',
            title: 'Eliminar cuenta financiera',
            html: `
                <div class="text-start">
                    <p class="mb-2">Se eliminara la cuenta <strong>${e(label)}</strong>.</p>
                    <p class="mb-0 text-muted">Los movimientos, notas y demas registros historicos se conservaran sin cambios. Escribe <strong>CONFIRMAR</strong> para continuar.</p>
                </div>
            `,
            input: 'text',
            inputLabel: 'Confirmacion obligatoria',
            inputPlaceholder: 'CONFIRMAR',
            inputAttributes: {
                autocapitalize: 'characters',
                autocomplete: 'off',
                spellcheck: 'false',
            },
            showCancelButton: true,
            confirmButtonText: 'Eliminar cuenta',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#b42318',
            cancelButtonColor: '#6b7280',
            focusConfirm: false,
            preConfirm: (value) => {
                if (String(value || '').trim().toUpperCase() !== 'CONFIRMAR') {
                    window.BISAlerts?.showValidationMessage?.('Debes escribir CONFIRMAR exactamente para eliminar la cuenta.');
                    return false;
                }
                return 'CONFIRMAR';
            },
        });

        if (!result?.isConfirmed) return;

        const formData = new FormData();
        formData.append('_method', 'DELETE');
        formData.append('force_delete', '1');
        formData.append('force_confirmation', 'CONFIRMAR');

        try {
            const response = await fetch(urls.cuentasFinancieras.destroy.replace('__id__', encodeURIComponent(String(id))), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(payload.message || 'No se pudo eliminar la cuenta financiera.');
            }
            notify('success', String(payload.message || 'Cuenta financiera eliminada correctamente.'));
            await loadCurrent();
        } catch (err) {
            notify('error', err.message || 'No se pudo eliminar la cuenta financiera.');
        }
    };

    const initTabsTrackInteractions = () => {
        if (!(ui.tabsTrack instanceof HTMLElement)) return;
        let dragState = null;
        let suppressClickUntil = 0;
        const ownerWindow = ui.tabsTrack.ownerDocument?.defaultView || window;

        const stopDrag = () => {
            ui.tabsTrack.classList.remove('is-dragging');
            ownerWindow.removeEventListener('pointermove', handlePointerMove, true);
            ownerWindow.removeEventListener('pointerup', handlePointerUp, true);
            ownerWindow.removeEventListener('pointercancel', handlePointerCancel, true);
            dragState = null;
        };

        const handlePointerMove = (event) => {
            if (!dragState || event.pointerId !== dragState.pointerId) return;
            const deltaX = Number(event.clientX || 0) - dragState.startX;
            if (Math.abs(deltaX) > 6 && !dragState.moved) {
                dragState.moved = true;
                ui.tabsTrack.classList.add('is-dragging');
            }
            if (!dragState.moved) return;
            ui.tabsTrack.scrollLeft = dragState.startScrollLeft - deltaX;
            event.preventDefault();
        };

        const handlePointerUp = (event) => {
            if (!dragState || event.pointerId !== dragState.pointerId) return;
            if (dragState.moved) {
                suppressClickUntil = Date.now() + 220;
            }
            stopDrag();
        };

        const handlePointerCancel = (event) => {
            if (!dragState || event.pointerId !== dragState.pointerId) return;
            stopDrag();
        };

        ui.tabsTrack.addEventListener('wheel', (event) => {
            if (Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;
            event.preventDefault();
            ui.tabsTrack.scrollLeft += event.deltaY;
        }, { passive: false });

        ui.tabsTrack.addEventListener('pointerdown', (event) => {
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            dragState = {
                pointerId: event.pointerId,
                startX: Number(event.clientX || 0),
                startScrollLeft: ui.tabsTrack.scrollLeft,
                moved: false,
            };
            ownerWindow.addEventListener('pointermove', handlePointerMove, true);
            ownerWindow.addEventListener('pointerup', handlePointerUp, true);
            ownerWindow.addEventListener('pointercancel', handlePointerCancel, true);
        });

        ui.tabsTrack.addEventListener('click', (event) => {
            if (Date.now() >= suppressClickUntil) return;
            event.preventDefault();
            event.stopPropagation();
        }, true);
    };

    ui.tableButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.key;
            if (!key || key === currentKey) return;
            currentKey = key;
            currentPage = 1;
            activateButton(currentKey);
            syncTableSelect(currentKey);
            scrollActiveTableIntoView(currentKey);
            setCreateButton(currentKey);
            setStatsVisible(currentKey === 'sucursales');
            loadCurrent();
        });
    });

    if (ui.tableSelect instanceof HTMLSelectElement) {
        ui.tableSelect.addEventListener('change', () => {
            const key = ui.tableSelect.value;
            if (!key || key === currentKey) return;
            currentKey = key;
            currentPage = 1;
            activateButton(currentKey);
            scrollActiveTableIntoView(currentKey);
            setCreateButton(currentKey);
            setStatsVisible(currentKey === 'sucursales');
            loadCurrent();
        });
    }

    if (ui.pagination) {
        ui.pagination.addEventListener('click', (event) => {
            const t = event.target;
            if (!(t instanceof HTMLElement)) return;
            const p = t.dataset.page;
            if (!p) return;
            const page = Number(p);
            if (!Number.isInteger(page) || page < 1 || page === currentPage) return;
            currentPage = page;
            loadCurrent();
        });
    }

    if (ui.search) {
        ui.search.addEventListener('input', () => {
            const val = ui.search.value.trim();
            if (searchTimeout) clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentSearch = val;
                currentPage = 1;
                loadCurrent();
            }, 280);
        });
    }

    if (ui.refresh) {
        ui.refresh.addEventListener('click', () => {
            if (currentKey === 'almacenes') almBranches = [];
            if (currentKey === 'series_correlativos') serieBranches = [];
            if (currentKey === 'tasas_cambio') {
                tasaCurrencies = [];
                financialCurrencyOptions = [];
                metodoOptions = [];
                cuentaOptions = [];
            }
            if (currentKey === 'cuentas_financieras') {
                financialCurrencyOptions = [];
                metodoOptions = [];
            }
            if (currentKey === 'metodos_pago') {
                financialCurrencyOptions = [];
                cuentaOptions = [];
            }
            if (currentKey === 'biopago_configuraciones') biopagoOptions.loaded = false;
            loadCurrent();
        });
    }

    if (ui.create instanceof HTMLButtonElement) {
        ui.create.addEventListener('click', () => {
            if (currentKey === 'sucursales') return openCreateSuc();
            if (currentKey === 'almacenes') return openCreateAlm();
            if (currentKey === 'impuestos') return openCreateImp();
            if (currentKey === 'igtf_reglas') return openCreateIgtf();
            if (currentKey === 'series_correlativos') return openCreateSerie();
            if (currentKey === 'tasas_cambio') return openCreateTasa();
            if (currentKey === 'producto_categorias') return openCreateCat();
            if (currentKey === 'listas_precios') return openCreateLista();
            if (currentKey === 'cuentas_financieras') return openCreateCuenta();
            if (currentKey === 'metodos_pago') return openCreateMetodo();
            if (currentKey === 'biopago_configuraciones') return openCreateBiopago();
        });
    }

    const handleCrudActions = (event) => {
        const t = event.target;
        if (!(t instanceof HTMLElement)) return;

        if (currentKey === 'sucursales') {
            const edit = t.closest('.js-master-sucursal-edit');
            if (edit instanceof HTMLElement) return openEditSuc(sucRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-sucursal-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.sucursales.destroy, 'Eliminar sucursal', 'Esta accion eliminara la sucursal seleccionada. Deseas continuar?', 'Sucursal eliminada correctamente.');
            return;
        }

        if (currentKey === 'almacenes') {
            const edit = t.closest('.js-master-almacen-edit');
            if (edit instanceof HTMLElement) return openEditAlm(almRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-almacen-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.almacenes.destroy, 'Eliminar almacen', 'Esta accion eliminara el almacen seleccionado. Deseas continuar?', 'Almacen eliminado correctamente.');
            return;
        }

        if (currentKey === 'impuestos') {
            const edit = t.closest('.js-master-impuesto-edit');
            if (edit instanceof HTMLElement) return openEditImp(impRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-impuesto-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.impuestos.destroy, 'Eliminar impuesto', 'Esta accion eliminara el impuesto seleccionado. Deseas continuar?', 'Impuesto eliminado correctamente.');
            return;
        }

        if (currentKey === 'igtf_reglas') {
            const edit = t.closest('.js-master-igtf-edit');
            if (edit instanceof HTMLElement) return openEditIgtf(igtfRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-igtf-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.igtfReglas.destroy, 'Eliminar regla IGTF', 'Esta accion eliminara la regla IGTF seleccionada. Deseas continuar?', 'Regla IGTF eliminada correctamente.');
            return;
        }

        if (currentKey === 'series_correlativos') {
            const edit = t.closest('.js-master-serie-edit');
            if (edit instanceof HTMLElement) return openEditSerie(serieRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-serie-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.series.destroy, 'Eliminar serie', 'Esta accion eliminara la serie seleccionada. Deseas continuar?', 'Serie eliminada correctamente.');
            return;
        }

        if (currentKey === 'tasas_cambio') {
            const edit = t.closest('.js-master-tasa-edit');
            if (edit instanceof HTMLElement) return openEditTasa(tasaRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-tasa-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.tasas.destroy, 'Eliminar tasa', 'Esta accion eliminara la tasa seleccionada. Deseas continuar?', 'Tasa eliminada correctamente.');
            return;
        }

        if (currentKey === 'producto_categorias') {
            const edit = t.closest('.js-master-categoria-edit');
            if (edit instanceof HTMLElement) return openEditCat(catRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-categoria-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.categorias.destroy, 'Eliminar categoria', 'Esta accion eliminara la categoria seleccionada. Deseas continuar?', 'Categoria eliminada correctamente.');
            return;
        }

        if (currentKey === 'listas_precios') {
            const edit = t.closest('.js-master-lista-edit');
            if (edit instanceof HTMLElement) return openEditLista(listaRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-lista-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.listas.destroy, 'Eliminar lista de precios', 'Esta accion eliminara la lista de precios seleccionada y sus productos asociados. Deseas continuar?', 'Lista de precios eliminada correctamente.');
            return;
        }

        if (currentKey === 'cuentas_financieras') {
            const edit = t.closest('.js-master-cuenta-edit');
            if (edit instanceof HTMLElement) return openEditCuenta(cuentaRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-cuenta-delete');
            if (del instanceof HTMLElement) return deleteCuentaFinanciera(Number(del.dataset.id));
            return;
        }

        if (currentKey === 'metodos_pago') {
            const edit = t.closest('.js-master-metodo-edit');
            if (edit instanceof HTMLElement) return openEditMetodo(metodoRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-metodo-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.metodos.destroy, 'Eliminar metodo de pago', 'Esta accion eliminara el metodo de pago seleccionado. Deseas continuar?', 'Metodo de pago eliminado correctamente.');
            return;
        }

        if (currentKey === 'pos_equipos_comercial') {
            const edit = t.closest('.js-master-pos-equipo-edit');
            if (edit instanceof HTMLElement) return openEditPosEquipo(posEquipoRows.get(Number(edit.dataset.id)));
            return;
        }

        if (currentKey === 'biopago_configuraciones') {
            const edit = t.closest('.js-master-biopago-edit');
            if (edit instanceof HTMLElement) return openEditBiopago(biopagoRows.get(Number(edit.dataset.id)));
            const del = t.closest('.js-master-biopago-delete');
            if (del instanceof HTMLElement) return deleteEntity(Number(del.dataset.id), urls.biopago.destroy, 'Eliminar configuracion BioPago', 'Esta accion eliminara la configuracion BioPago seleccionada. Deseas continuar?', 'Configuracion BioPago eliminada correctamente.');
        }
    };
    if (ui.tbody) {
        ui.tbody.addEventListener('click', handleCrudActions);
    }
    if (ui.mobileCards) {
        ui.mobileCards.addEventListener('click', handleCrudActions);
    }

    if (suc.form) {
        suc.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(suc.form instanceof HTMLFormElement)) return;
            clearSucErrors();
            const ok = await submitEntity('la sucursal', suc.form, suc.submit, { store: urls.sucursales.store, update: urls.sucursales.update }, setSucError, 'Sucursal');
            if (!ok) return;
            sucModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }

    if (alm.form) {
        alm.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(alm.form instanceof HTMLFormElement)) return;
            clearAlmErrors();
            const ok = await submitEntity('el almacen', alm.form, alm.submit, { store: urls.almacenes.store, update: urls.almacenes.update }, setAlmError, 'Almacen');
            if (!ok) return;
            almModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (imp.form) {
        imp.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(imp.form instanceof HTMLFormElement)) return;
            clearImpErrors();
            const ok = await submitEntity('el impuesto', imp.form, imp.submit, { store: urls.impuestos.store, update: urls.impuestos.update }, setImpError, 'Impuesto');
            if (!ok) return;
            impModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (igtf.form) {
        igtf.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(igtf.form instanceof HTMLFormElement)) return;
            normalizeCurrencyInput();
            clearIgtfErrors();
            const ok = await submitEntity('la regla IGTF', igtf.form, igtf.submit, { store: urls.igtfReglas.store, update: urls.igtfReglas.update }, setIgtfError, 'Regla IGTF');
            if (!ok) return;
            igtfModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (serie.form) {
        serie.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(serie.form instanceof HTMLFormElement)) return;
            clearSerieErrors();
            const ok = await submitEntity('la serie', serie.form, serie.submit, { store: urls.series.store, update: urls.series.update }, setSerieError, 'Serie');
            if (!ok) return;
            serieModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (tasa.form) {
        tasa.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(tasa.form instanceof HTMLFormElement)) return;
            clearTasaErrors();
            const ok = await submitEntity('la tasa', tasa.form, tasa.submit, { store: urls.tasas.store, update: urls.tasas.update }, setTasaError, 'Tasa');
            if (!ok) return;
            tasaModal?.hide();
            financialCurrencyOptions = [];
            metodoOptions = [];
            cuentaOptions = [];
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (cat.form) {
        cat.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(cat.form instanceof HTMLFormElement)) return;
            clearCatErrors();
            const ok = await submitEntity('la categoria', cat.form, cat.submit, { store: urls.categorias.store, update: urls.categorias.update }, setCatError, 'Categoria');
            if (!ok) return;
            catModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (lista.form) {
        lista.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(lista.form instanceof HTMLFormElement)) return;
            normalizeListaMoneda();
            clearListaErrors();
            const ok = await submitEntity('la lista de precios', lista.form, lista.submit, { store: urls.listas.store, update: urls.listas.update }, setListaError, 'Lista de precios');
            if (!ok) return;
            listaModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (cuenta.form) {
        cuenta.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(cuenta.form instanceof HTMLFormElement)) return;
            normalizeCuentaMoneda();
            clearCuentaErrors();
            const ok = await submitEntity('la cuenta financiera', cuenta.form, cuenta.submit, { store: urls.cuentasFinancieras.store, update: urls.cuentasFinancieras.update }, setCuentaError, 'Cuenta financiera');
            if (!ok) return;
            cuentaModal?.hide();
            currentPage = 1;
            await loadCurrent();
            cuentaOptions = [];
        });
    }
    if (metodo.form) {
        metodo.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(metodo.form instanceof HTMLFormElement)) return;
            normalizeMetodoMoneda();
            clearMetodoErrors();
            const ok = await submitEntity('el metodo de pago', metodo.form, metodo.submit, { store: urls.metodos.store, update: urls.metodos.update }, setMetodoError, 'Metodo de pago');
            if (!ok) return;
            metodoModal?.hide();
            currentPage = 1;
            await loadCurrent();
            metodoOptions = [];
            cuentaOptions = [];
        });
    }
    if (posEquipo.form) {
        posEquipo.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(posEquipo.form instanceof HTMLFormElement)) return;
            clearPosEquipoErrors();
            const ok = await submitEntity('la configuracion comercial del equipo', posEquipo.form, posEquipo.submit, { store: '', update: urls.posEquipos.update }, setPosEquipoError, 'Configuracion comercial del equipo');
            if (!ok) return;
            posEquipoModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (biopago.form) {
        biopago.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!(biopago.form instanceof HTMLFormElement)) return;
            clearBiopagoErrors();
            const ok = await submitEntity('la configuracion BioPago', biopago.form, biopago.submit, { store: urls.biopago.store, update: urls.biopago.update }, setBiopagoError, 'Configuracion BioPago');
            if (!ok) return;
            biopagoModal?.hide();
            currentPage = 1;
            await loadCurrent();
        });
    }
    if (imp.tipo instanceof HTMLSelectElement) {
        imp.tipo.addEventListener('change', syncImpTipo);
    }
    if (igtf.moneda instanceof HTMLInputElement) {
        igtf.moneda.addEventListener('input', normalizeCurrencyInput);
        igtf.moneda.addEventListener('blur', normalizeCurrencyInput);
    }
    if (igtf.vigenciaInicio instanceof HTMLInputElement && igtf.vigenciaFin instanceof HTMLInputElement) {
        igtf.vigenciaInicio.addEventListener('change', () => {
            const start = igtf.vigenciaInicio instanceof HTMLInputElement ? igtf.vigenciaInicio.value : '';
            if (start) igtf.vigenciaFin.min = start;
            else igtf.vigenciaFin.removeAttribute('min');
        });
    }
    if (serie.prefijo instanceof HTMLInputElement) {
        serie.prefijo.addEventListener('input', updateSeriePreview);
    }
    if (serie.correlativo instanceof HTMLInputElement) {
        serie.correlativo.addEventListener('input', updateSeriePreview);
    }
    if (serie.longitud instanceof HTMLInputElement) {
        serie.longitud.addEventListener('input', updateSeriePreview);
    }
    if (tasa.provider instanceof HTMLSelectElement) {
        tasa.provider.addEventListener('change', setTasaProviderState);
    }
    if (tasa.autoRun instanceof HTMLButtonElement) {
        tasa.autoRun.addEventListener('click', () => {
            loadAutoTasa();
        });
    }
    if (lista.moneda instanceof HTMLInputElement) {
        lista.moneda.addEventListener('input', normalizeListaMoneda);
        lista.moneda.addEventListener('blur', normalizeListaMoneda);
    }
    if (cuenta.moneda instanceof HTMLSelectElement) {
        cuenta.moneda.addEventListener('change', () => {
            const currentCurrency = renderCuentaCurrencyOptions(cuenta.moneda.value);
            renderCuentaMetodoOptions(
                Array.from(cuenta.form?.querySelectorAll('input[name=\"metodos_pago[]\"]:checked') || []).map((node) => Number(node.value)),
                currentCurrency
            );
            updateCuentaBalancePreview(cuenta.saldoInicial instanceof HTMLInputElement && cuenta.saldoInicial.disabled ? Number(cuentaRows.get(Number(cuenta.id?.value || 0))?.saldo_actual ?? 0) : null);
        });
    }
    if (cuenta.saldoInicial instanceof HTMLInputElement) {
        cuenta.saldoInicial.addEventListener('input', () => updateCuentaBalancePreview());
    }
    if (metodo.moneda instanceof HTMLSelectElement) {
        metodo.moneda.addEventListener('change', () => {
            const currentCurrency = renderMetodoCurrencyOptions(metodo.moneda.value);
            renderMetodoCuentaOptions(
                Array.from(metodo.form?.querySelectorAll('input[name=\"cuentas_financieras[]\"]:checked') || []).map((node) => Number(node.value)),
                currentCurrency
            );
        });
    }
    if (metodo.tipo instanceof HTMLSelectElement) {
        metodo.tipo.addEventListener('change', () => {
            syncMetodoChangeAvailability();
            syncMetodoCashFlags();
        });
    }
    [
        metodo.permiteCambio,
        metodo.usaEnCaja,
        metodo.usaEnAperturaCaja,
        metodo.requiereCierreCaja,
        metodo.participaArqueoCaja,
        metodo.abreGaveta,
    ].forEach((node) => {
        if (!(node instanceof HTMLInputElement)) return;
        node.addEventListener('change', syncMetodoCashFlags);
    });
    if (metodo.icono instanceof HTMLInputElement) {
        metodo.icono.addEventListener('change', () => {
            if (!(metodo.icono instanceof HTMLInputElement)) return;
            const file = metodo.icono.files && metodo.icono.files.length ? metodo.icono.files[0] : null;
            if (!file) return;
            clearMetodoPreviewObjectUrl();
            metodoPreviewObjectUrl = URL.createObjectURL(file);
            if (metodo.usarIconoDefault instanceof HTMLInputElement) metodo.usarIconoDefault.checked = false;
            setMetodoIconPreview(metodoPreviewObjectUrl, `Icono seleccionado: ${file.name}`);
            metodo.icono.classList.remove('is-invalid');
            if (metodo.errIcono instanceof HTMLElement) metodo.errIcono.textContent = '';
        });
    }
    if (metodo.usarIconoDefault instanceof HTMLInputElement) {
        metodo.usarIconoDefault.addEventListener('change', syncMetodoIconDefaultState);
    }
    if (biopago.ambito instanceof HTMLSelectElement) {
        biopago.ambito.addEventListener('change', syncBiopagoScope);
    }
    if (biopago.limpiarCredenciales instanceof HTMLInputElement) {
        biopago.limpiarCredenciales.addEventListener('change', () => {
            if (!(biopago.limpiarCredenciales instanceof HTMLInputElement)) return;
            if (!biopago.limpiarCredenciales.checked) return;
            if (biopago.apiUsuario instanceof HTMLInputElement) biopago.apiUsuario.value = '';
            if (biopago.apiClave instanceof HTMLInputElement) biopago.apiClave.value = '';
        });
    }
    if (metodoModalEl) {
        metodoModalEl.addEventListener('hidden.bs.modal', () => {
            clearMetodoPreviewObjectUrl();
        });
    }

    activateButton(currentKey);
    syncTableSelect(currentKey);
    scrollActiveTableIntoView(currentKey);
    setCreateButton(currentKey);
    setStatsVisible(currentKey === 'sucursales');
    initTabsTrackInteractions();
    initTooltips();
    loadCurrent();
}

};

initConfiguracionMaestrasModule(document);
window.addEventListener('bis:app-content-mounted', (event) => {
    const scope = event?.detail?.root instanceof HTMLElement ? event.detail?.root : document;
    initConfiguracionMaestrasModule(scope);
});
