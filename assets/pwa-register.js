if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/house/sw.js', { scope: '/house/' }).catch((error) => {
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

refreshButton.addEventListener('click', () => {
    refreshButton.disabled = true;
    refreshButton.classList.add('animate-spin');
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistration('/house/')
            .then((registration) => registration?.update())
            .finally(() => window.location.reload());
    } else {
        window.location.reload();
    }
});

const insertRefreshButton = () => {
    const headerActions = document.querySelector('[data-pwa-header-actions]');
    if (document.getElementById(refreshButton.id)) return;

    if (headerActions) {
        headerActions.prepend(refreshButton);
        return;
    }

    if (window.location.pathname.startsWith('/house/admin/')) {
        const mobileMenuToggle = document.getElementById('sidebarToggle');
        if (!mobileMenuToggle) return;

        refreshButton.className = 'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white transition hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-600 disabled:cursor-wait';
        const menuActions = document.createElement('div');
        menuActions.className = 'flex items-center gap-1';
        mobileMenuToggle.replaceWith(menuActions);
        menuActions.append(refreshButton, mobileMenuToggle);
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
