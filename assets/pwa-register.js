const pwaScriptUrl = document.currentScript?.src;
const appBasePath = pwaScriptUrl ? new URL('../', pwaScriptUrl).pathname : '/';

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register(`${appBasePath}sw.js`, { scope: appBasePath }).catch((error) => {
            console.error('PWA service worker registration failed:', error);
        });
    });
}

const refreshButton = document.createElement('button');
refreshButton.id = 'pwa-refresh-button';
refreshButton.type = 'button';
refreshButton.setAttribute('aria-label', 'Refresh the page');
refreshButton.title = 'Refresh';
refreshButton.className = 'site-header-phone inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border shadow-sm transition focus:outline-none focus:ring-4 focus:ring-current/20';
refreshButton.innerHTML = '<svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 11a8.1 8.1 0 0 0-15.5-2M4 4v5h5m-5 4a8.1 8.1 0 0 0 15.5 2M20 20v-5h-5"/></svg>';

const refreshPage = (button) => {
    button.disabled = true;
    button.classList.add('animate-spin');
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistration(appBasePath)
            .then((registration) => registration?.update())
            .finally(() => window.location.reload());
    } else {
        window.location.reload();
    }
};

refreshButton.addEventListener('click', () => refreshPage(refreshButton));

const insertRefreshButton = () => {
    const headerActions = document.querySelector('[data-pwa-header-actions]');
    if (document.getElementById(refreshButton.id)) return;

    const isAdminPage = Boolean(document.querySelector('script[data-pwa-admin]'))
        || /\/admin\//.test(window.location.pathname);
    if (headerActions && !isAdminPage) {
        headerActions.prepend(refreshButton);
        return;
    }

    if (isAdminPage) {
        const mobileMenuToggle = document.getElementById('sidebarToggle');
        if (mobileMenuToggle) {
            refreshButton.className = 'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white transition hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-600 disabled:cursor-wait';
            const menuActions = document.createElement('div');
            menuActions.className = 'flex items-center gap-1';
            mobileMenuToggle.replaceWith(menuActions);
            menuActions.append(refreshButton, mobileMenuToggle);
        }

        const adminHeader = document.querySelector('header');
        if (!adminHeader) return;
        adminHeader.classList.add('flex', 'items-center', 'justify-between', 'gap-3');

        const desktopRefreshButton = refreshButton.cloneNode(true);
        desktopRefreshButton.id = 'pwa-refresh-desktop-button';
        desktopRefreshButton.className = 'hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-blue-600 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-wait md:inline-flex';
        desktopRefreshButton.addEventListener('click', () => refreshPage(desktopRefreshButton));
        const desktopViewport = window.matchMedia('(min-width: 768px)');
        const updateDesktopRefreshVisibility = () => {
            desktopRefreshButton.style.display = desktopViewport.matches ? 'inline-flex' : 'none';
        };
        updateDesktopRefreshVisibility();
        desktopViewport.addEventListener('change', updateDesktopRefreshVisibility);

        const titleActions = adminHeader.querySelector('[data-admin-title-actions]');
        if (titleActions) {
            titleActions.prepend(desktopRefreshButton);
            return;
        }

        const actionContainer = [...adminHeader.children].slice(1).reverse().find((child) =>
            child.matches('button, a') || child.querySelector(':scope > button, :scope > a')
        );
        if (actionContainer instanceof HTMLElement && actionContainer.parentElement === adminHeader) {
            actionContainer.classList.add('ml-auto');
            if (actionContainer.matches('button, a')) {
                const wrapper = document.createElement('div');
                wrapper.className = 'ml-auto flex items-center gap-2';
                actionContainer.replaceWith(wrapper);
                wrapper.append(desktopRefreshButton, actionContainer);
            } else {
                actionContainer.classList.add('flex', 'items-center', 'gap-2');
                actionContainer.prepend(desktopRefreshButton);
            }
        } else {
            adminHeader.classList.add('relative');
            desktopRefreshButton.classList.add('md:absolute', 'md:right-8');
            adminHeader.appendChild(desktopRefreshButton);
        }
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', insertRefreshButton);
} else {
    insertRefreshButton();
}

let installPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;

    if (document.getElementById('pwa-install-button')) return;

    const button = document.createElement('button');
    button.id = 'pwa-install-button';
    button.type = 'button';
    button.textContent = 'Install App';
    button.setAttribute('aria-label', 'Install this website as an app');
    button.className = 'fixed bottom-20 left-5 z-[120] inline-flex items-center gap-2 rounded-full border border-white/30 bg-slate-950 px-5 py-3 text-sm font-bold text-white shadow-2xl transition hover:-translate-y-0.5 hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-sky-200';
    button.innerHTML = '<svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v12m0 0 5-5m-5 5-5-5M5 21h14"/></svg><span>Install App</span>';
    document.body.appendChild(button);

    button.addEventListener('click', async () => {
        if (!installPrompt) return;
        installPrompt.prompt();
        await installPrompt.userChoice;
        installPrompt = null;
        button.remove();
    });
});

window.addEventListener('appinstalled', () => {
    installPrompt = null;
    document.getElementById('pwa-install-button')?.remove();
});
