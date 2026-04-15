const hubRoot = document.getElementById('inventario-hub-app');

if (hubRoot && hubRoot.dataset.moduleHub !== '1') {
    const tabsWrap = hubRoot.querySelector('.inventario-hub-tabs');
    const contentWrap = hubRoot.querySelector('.inventario-hub-content-wrap');
    const activeTabFromDataset = String(hubRoot.dataset.activeTab || 'productos').trim().toLowerCase();
    const indexUrl = String(hubRoot.dataset.indexUrl || window.location.pathname);
    const tabContentUrlTemplate = String(hubRoot.dataset.tabContentUrlTemplate || '');

    if (!(tabsWrap instanceof HTMLElement) || !(contentWrap instanceof HTMLElement)) {
        throw new Error('Inventario Hub mal configurado: faltan contenedores principales.');
    }

    const tabButtons = Array.from(tabsWrap.querySelectorAll('.inventario-hub-tab[data-tab]'));
    const knownTabs = new Set(
        tabButtons
            .map((button) => String(button.dataset.tab || '').trim().toLowerCase())
            .filter((tab) => tab !== '')
    );

    const state = {
        activeTab: activeTabFromDataset,
        loadingTab: '',
    };

    const normalizeTab = (value) => {
        const tab = String(value || '').trim().toLowerCase();
        return knownTabs.has(tab) ? tab : activeTabFromDataset;
    };

    const buildIndexUrl = (tab) => {
        const url = new URL(indexUrl, window.location.origin);
        url.searchParams.set('tab', tab);
        return `${url.pathname}${url.search}`;
    };

    const buildContentUrl = (tab) => {
        if (tabContentUrlTemplate.includes('__tab__')) {
            return tabContentUrlTemplate.replace('__tab__', encodeURIComponent(tab));
        }
        return `${buildIndexUrl(tab)}&partial=1`;
    };

    const setTabVisualState = (tab) => {
        tabButtons.forEach((button) => {
            const isActive = String(button.dataset.tab || '').trim().toLowerCase() === tab;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
    };

    const getTabPanel = (tab) => contentWrap.querySelector(`.inventario-hub-tab-content[data-tab-content="${tab}"]`);

    const showTabPanel = (tab) => {
        contentWrap.querySelectorAll('.inventario-hub-tab-content').forEach((panel) => {
            panel.classList.toggle('d-none', String(panel.dataset.tabContent || '').trim().toLowerCase() !== tab);
        });
    };

    const dispatchTabMounted = (tab, panel) => {
        document.dispatchEvent(new CustomEvent('inventario:tab-mounted', {
            detail: {
                tab,
                container: panel,
            },
        }));
    };

    const parsePanelFromHtml = (html) => {
        const template = document.createElement('template');
        template.innerHTML = String(html || '').trim();
        return template.content.querySelector('.inventario-hub-tab-content');
    };

    const fetchTabPanel = async (tab) => {
        const response = await fetch(buildContentUrl(tab), {
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error(`No se pudo cargar la pestana (${response.status}).`);
        }

        const html = await response.text();
        const panel = parsePanelFromHtml(html);
        if (!(panel instanceof HTMLElement)) {
            throw new Error('La respuesta de la pestana no tiene un panel valido.');
        }
        panel.dataset.tabContent = tab;
        panel.classList.add('d-none');
        contentWrap.appendChild(panel);

        dispatchTabMounted(tab, panel);
        return panel;
    };

    const showLoading = (tab) => {
        state.loadingTab = tab;
        hubRoot.classList.add('is-loading');
    };

    const hideLoading = () => {
        state.loadingTab = '';
        hubRoot.classList.remove('is-loading');
    };

    const activateTab = async (nextTab, options = {}) => {
        const tab = normalizeTab(nextTab);
        if (!tab || (tab === state.activeTab && !options.force)) {
            return;
        }

        if (state.loadingTab && state.loadingTab !== tab) {
            return;
        }

        setTabVisualState(tab);
        let panel = getTabPanel(tab);

        if (!(panel instanceof HTMLElement)) {
            try {
                showLoading(tab);
                panel = await fetchTabPanel(tab);
            } catch (error) {
                const message = error instanceof Error ? error.message : 'No se pudo cargar la pestana.';
                if (window.BISAlerts?.toast) {
                    window.BISAlerts.toast('error', message);
                } else {
                    // eslint-disable-next-line no-alert
                    alert(message);
                }
                setTabVisualState(state.activeTab);
                hideLoading();
                return;
            }
            hideLoading();
        }

        showTabPanel(tab);
        state.activeTab = tab;

        if (options.pushState !== false) {
            window.history.pushState({ inventarioTab: tab }, '', buildIndexUrl(tab));
        }
    };

    const bootInitialPanel = () => {
        const initialPanel = getTabPanel(activeTabFromDataset);
        if (initialPanel instanceof HTMLElement) {
            dispatchTabMounted(activeTabFromDataset, initialPanel);
        }
        setTabVisualState(activeTabFromDataset);
        showTabPanel(activeTabFromDataset);
    };

    tabsWrap.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('.inventario-hub-tab[data-tab]')
            : null;
        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        event.preventDefault();
        const tab = String(trigger.dataset.tab || '').trim().toLowerCase();
        if (!tab) {
            return;
        }

        activateTab(tab).catch(() => {});
    });

    tabsWrap.addEventListener('wheel', (event) => {
        if (!(tabsWrap instanceof HTMLElement)) return;
        if (Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;
        event.preventDefault();
        tabsWrap.scrollLeft += event.deltaY;
    }, { passive: false });

    window.addEventListener('popstate', () => {
        const tab = normalizeTab(new URL(window.location.href).searchParams.get('tab'));
        activateTab(tab, { pushState: false, force: true }).catch(() => {});
    });

    bootInitialPanel();
}
