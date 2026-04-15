const body = document.body;

if (
    body instanceof HTMLBodyElement
    && body.classList.contains('app-body')
    && !body.classList.contains('app-body-embed')
) {
    const content = document.querySelector('.app-content');
    const pageRoot = content instanceof HTMLElement
        ? content.querySelector('.js-app-shell-page')
        : null;
    const mobileSidebar = document.getElementById('mobileSidebar');
    const navScopeSelector = '.app-sidebar, .app-sidebar-offcanvas, .sidebar-actions';
    const navLinkSelector = navScopeSelector
        .split(',')
        .map((selector) => `${selector.trim()} a[href]`)
        .join(', ');
    const activeNavStorageKey = 'bis_app_active_nav_path_v1';

    const currentNavLinks = () => Array.from(document.querySelectorAll(navLinkSelector));

    const isDynamicShellLink = (link) => {
        if (!(link instanceof HTMLAnchorElement)) return false;
        if (link.dataset.shellDynamicNav === '0') return false;
        if (!link.closest(navScopeSelector)) return false;
        const href = String(link.getAttribute('href') || '').trim();
        if (href === '' || href === '#') return false;
        return true;
    };

    if (content instanceof HTMLElement && pageRoot instanceof HTMLElement) {
        content.style.position = 'relative';

        const isSameOriginUrl = (href) => {
            try {
                const url = new URL(href, window.location.href);
                return url.origin === window.location.origin;
            } catch {
                return false;
            }
        };

        const resolveComparableUrl = (href) => {
            try {
                const url = new URL(href, window.location.href);
                url.searchParams.delete('embed');
                return url;
            } catch {
                return null;
            }
        };

        const normalizePathForCompare = (href) => {
            const url = resolveComparableUrl(href);
            return url ? `${url.pathname}${url.search}` : '';
        };

        const normalizePath = (href) => normalizePathForCompare(href);

        const readStoredActiveNav = () => {
            try {
                return String(window.sessionStorage.getItem(activeNavStorageKey) || '').trim();
            } catch {
                return '';
            }
        };

        const writeStoredActiveNav = (href) => {
            const normalized = normalizePathForCompare(href);
            if (normalized === '') return;
            try {
                window.sessionStorage.setItem(activeNavStorageKey, normalized);
            } catch {
                // Ignore browsers that block sessionStorage in this context.
            }
        };

        const buildEmbedUrl = (href) => {
            const url = new URL(href, window.location.href);
            if (url.origin !== window.location.origin) return null;
            url.searchParams.set('embed', '1');
            return url.toString();
        };

        const state = {
            activePath: normalizePath(window.location.href),
            pendingRequest: 0,
            initialized: false,
        };

        const ensureLoader = () => {
            let loader = content.querySelector('.js-app-shell-loader');
            if (loader instanceof HTMLElement) {
                return loader;
            }

            loader = document.createElement('div');
            loader.className = 'app-shell-dynamic-loader js-app-shell-loader';
            loader.hidden = true;
            loader.innerHTML = `
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                <span>Cargando vista...</span>
            `;
            content.appendChild(loader);
            return loader;
        };

        const showLoader = () => {
            ensureLoader().hidden = false;
        };

        const hideLoader = () => {
            const loader = content.querySelector('.js-app-shell-loader');
            if (loader instanceof HTMLElement) {
                loader.hidden = true;
            }
        };

        const closeMobileSidebar = () => {
            if (!(mobileSidebar instanceof HTMLElement)) return;
            if (!mobileSidebar.classList.contains('show')) return;
            const bootstrap = window.bootstrap;
            if (!bootstrap?.Offcanvas?.getOrCreateInstance) return;
            bootstrap.Offcanvas.getOrCreateInstance(mobileSidebar).hide();
        };

        const scoreNavLinkMatch = (targetHref, candidateHref) => {
            const targetUrl = resolveComparableUrl(targetHref);
            const candidateUrl = resolveComparableUrl(candidateHref);
            if (!(targetUrl instanceof URL) || !(candidateUrl instanceof URL)) {
                return -1;
            }

            const targetPath = targetUrl.pathname.replace(/\/+$/, '') || '/';
            const candidatePath = candidateUrl.pathname.replace(/\/+$/, '') || '/';
            const targetFull = `${targetPath}${targetUrl.search}`;
            const candidateFull = `${candidatePath}${candidateUrl.search}`;

            if (targetFull === candidateFull) {
                return 400;
            }

            if (targetPath === candidatePath) {
                return 300;
            }

            if (
                targetPath !== '/'
                && candidatePath !== '/'
                && (
                    targetPath.startsWith(`${candidatePath}/`)
                    || candidatePath.startsWith(`${targetPath}/`)
                )
            ) {
                return 200;
            }

            const targetRoot = targetPath.split('/').filter(Boolean)[0] || '';
            const candidateRoot = candidatePath.split('/').filter(Boolean)[0] || '';
            if (targetRoot !== '' && targetRoot === candidateRoot) {
                return 100;
            }

            return -1;
        };

        const findLinksByExactHref = (href) => {
            const target = normalizePathForCompare(href);
            if (target === '') {
                return [];
            }

            return currentNavLinks().filter((link) => (
                link instanceof HTMLAnchorElement
                && normalizePathForCompare(link.href) === target
            ));
        };

        const findMatchingNavLinks = (href) => {
            let bestScore = -1;
            const matches = [];

            currentNavLinks().forEach((link) => {
                if (!(link instanceof HTMLAnchorElement)) return;
                if (!isDynamicShellLink(link)) return;
                if (!isSameOriginUrl(link.href)) return;

                const score = scoreNavLinkMatch(href, link.href);
                if (score < 0) {
                    return;
                }

                if (score > bestScore) {
                    matches.length = 0;
                    matches.push(link);
                    bestScore = score;
                    return;
                }

                if (score === bestScore) {
                    matches.push(link);
                }
            });

            return matches;
        };

        const applyActiveLinks = (activeLinks) => {
            const allLinks = Array.from(document.querySelectorAll('.nav-link-item, .nav-submenu-link, .btn-config-icon'));
            allLinks.forEach((link) => {
                if (!(link instanceof HTMLElement)) return;
                link.classList.remove('is-active');
                if (link instanceof HTMLAnchorElement) {
                    link.removeAttribute('aria-current');
                }
            });

            activeLinks.forEach((active) => {
                if (!(active instanceof HTMLElement)) return;

                active.classList.add('is-active');
                if (active instanceof HTMLAnchorElement) {
                    active.setAttribute('aria-current', 'page');
                }

                const subWrap = active.closest('.nav-submenu-wrap');
                if (!(subWrap instanceof HTMLElement)) return;
                const groupTrigger = subWrap.previousElementSibling;
                if (groupTrigger instanceof HTMLElement && groupTrigger.classList.contains('nav-link-group')) {
                    groupTrigger.classList.add('is-active');
                }
            });
        };

        const syncActiveLinks = (href, options = {}) => {
            const {
                exactOnly = false,
                preserveOnMiss = true,
                useStoredFallback = true,
            } = options;

            let activeLinks = exactOnly
                ? findLinksByExactHref(href)
                : findMatchingNavLinks(href);

            if (activeLinks.length === 0 && !exactOnly) {
                activeLinks = findLinksByExactHref(href);
            }

            if (activeLinks.length === 0 && useStoredFallback) {
                const storedHref = readStoredActiveNav();
                if (storedHref !== '') {
                    activeLinks = findLinksByExactHref(storedHref);
                }
            }

            if (activeLinks.length === 0) {
                if (!preserveOnMiss) {
                    applyActiveLinks([]);
                }
                return false;
            }

            applyActiveLinks(activeLinks);
            writeStoredActiveNav(activeLinks[0]?.href || href);
            return true;
        };

        const mountEmbeddedContent = (html, nextPath, pushState) => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(String(html || ''), 'text/html');
            const embeddedContent = doc.querySelector('.app-content-embed');
            const embeddedShellPage = doc.querySelector('.js-app-shell-page');

            if (!(embeddedShellPage instanceof HTMLElement) && !(embeddedContent instanceof HTMLElement)) {
                return false;
            }

            const nextTitle = String(doc.title || '').trim();
            if (nextTitle !== '') {
                document.title = nextTitle;
            }

            const nextHtml = embeddedShellPage instanceof HTMLElement
                ? embeddedShellPage.innerHTML
                : embeddedContent instanceof HTMLElement
                    ? embeddedContent.innerHTML
                    : '';

            pageRoot.innerHTML = nextHtml;
            pageRoot.classList.remove('d-none');
            pageRoot.style.minHeight = `${Math.max(560, content.clientHeight || 0)}px`;

            window.dispatchEvent(new CustomEvent('bis:app-content-mounted', {
                detail: {
                    root: pageRoot,
                    url: nextPath,
                },
            }));
            document.dispatchEvent(new CustomEvent('inventario:tab-mounted', {
                detail: {
                    container: pageRoot,
                    tab: String(new URL(nextPath, window.location.href).searchParams.get('tab') || '').trim().toLowerCase(),
                },
            }));

            if (pushState) {
                window.history.pushState({ shellDynamic: 1, path: nextPath }, '', nextPath);
            }

            state.activePath = nextPath;
            syncActiveLinks(nextPath);
            hideLoader();
            return true;
        };

        const navigateInShell = async (href, { pushState = true } = {}) => {
            if (!isSameOriginUrl(href)) {
                window.location.assign(href);
                return;
            }

            const embedUrl = buildEmbedUrl(href);
            if (embedUrl === null) {
                window.location.assign(href);
                return;
            }

            const nextPath = normalizePath(href);
            if (state.activePath === nextPath) {
                syncActiveLinks(href);
                closeMobileSidebar();
                return;
            }

            state.pendingRequest += 1;
            const requestToken = state.pendingRequest;

            syncActiveLinks(href, {
                exactOnly: true,
                preserveOnMiss: false,
                useStoredFallback: false,
            });
            closeMobileSidebar();
            showLoader();

            try {
                const response = await fetch(embedUrl, {
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (requestToken !== state.pendingRequest) {
                    return;
                }

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const html = await response.text();
                if (requestToken !== state.pendingRequest) {
                    return;
                }

                const mounted = mountEmbeddedContent(html, nextPath, pushState);
                if (!mounted) {
                    hideLoader();
                }
            } catch {
                if (requestToken !== state.pendingRequest) {
                    return;
                }
                hideLoader();
            }
        };

        document.addEventListener('click', (event) => {
            const target = event.target instanceof Element
                ? event.target.closest('a[href]')
                : null;
            if (!(target instanceof HTMLAnchorElement)) return;
            if (event.defaultPrevented) return;
            if (!isDynamicShellLink(target)) return;
            if (target.getAttribute('target') === '_blank') return;
            if (target.hasAttribute('download')) return;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            syncActiveLinks(target.href, {
                exactOnly: true,
                preserveOnMiss: false,
                useStoredFallback: false,
            });

            if (!isSameOriginUrl(target.href)) return;

            event.preventDefault();
            event.stopPropagation();
            void navigateInShell(target.href, { pushState: true });
        }, true);

        window.addEventListener('popstate', () => {
            if (!state.initialized) return;
            void navigateInShell(window.location.href, { pushState: false });
        });

        window.addEventListener('resize', () => {
            const baseHeight = Math.max(560, content.clientHeight || 0);
            pageRoot.style.minHeight = `${baseHeight}px`;
        });

        syncActiveLinks(state.activePath, {
            preserveOnMiss: false,
            useStoredFallback: true,
        });
        state.initialized = true;
    }
}
