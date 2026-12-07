<?php
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/../../includes/site_branding.php';
$currentAdmin = require_admin($pdo);
$adminBranding = get_site_branding($pdo);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Mobile Header (Fixed) -->
<div class="md:hidden bg-slate-900 text-white p-3 sm:p-4 flex justify-between items-center gap-2 fixed top-0 left-0 right-0 z-50">
    <div class="flex min-w-0 flex-1 items-center gap-2">
        <?php if (!empty($adminBranding['logo_path'])): ?>
            <?php render_site_brand($adminBranding, 'h-8 max-w-24', 'font-bold', '../'); ?>
        <?php else: ?>
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600 font-bold text-white"><?= htmlspecialchars(strtoupper(substr($adminBranding['site_name'], 0, 1))) ?></span>
        <?php endif; ?>
        <span class="max-w-40 truncate font-bold"><?= htmlspecialchars($adminBranding['site_name']) ?></span>
    </div>
    <a href="logout.php" data-confirm-message="Are you sure you want to log out?"
        class="flex shrink-0 items-center justify-center rounded-lg p-2 text-red-300 transition-colors hover:bg-slate-800 hover:text-red-200"
        aria-label="Log out" title="Log out">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
        </svg>
    </a>
    <button id="sidebarToggle" class="shrink-0 rounded-lg p-2 transition-colors hover:bg-slate-800" aria-label="Open menu">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    </button>
</div>

<!-- Sidebar Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden transition-opacity"></div>

<!-- Sidebar (Fixed) -->
<aside id="sidebar"
    class="custom-scrollbar fixed inset-y-0 left-0 z-50 flex h-screen h-[100dvh] w-64 flex-shrink-0 flex-col overflow-y-auto overscroll-y-contain bg-slate-900 text-white transform -translate-x-full transition-transform duration-300 ease-in-out md:translate-x-0 md:overflow-hidden">
    <div class="p-6 border-b border-slate-800 hidden md:flex items-center gap-3">
        <?php if (!empty($adminBranding['logo_path'])): ?>
            <?php render_site_brand($adminBranding, 'h-9 max-w-24', 'font-bold', '../'); ?>
        <?php else: ?>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-xl font-bold text-white"><?= htmlspecialchars(strtoupper(substr($adminBranding['site_name'], 0, 1))) ?></span>
        <?php endif; ?>
        <span class="min-w-0 truncate text-lg font-bold tracking-tight"><?= htmlspecialchars($adminBranding['site_name']) ?></span>
    </div>

    <div class="md:hidden p-6 border-b border-slate-800 flex justify-between items-center">
        <span class="font-bold uppercase tracking-widest text-xs text-slate-500">Menu</span>
        <button id="sidebarClose" class="p-1 hover:bg-slate-800 rounded-lg text-slate-400">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="flex-none p-4 space-y-1 overflow-visible custom-scrollbar md:min-h-0 md:flex-1 md:overflow-y-auto">
        <a href="index.php"
            class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'index.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            Dashboard
        </a>
        <a href="manage_properties.php"
            class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'manage_properties.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
            Manage Properties
        </a>
        <a href="add_property.php"
            class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'add_property.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Add Property
        </a>

        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-[0.2em] px-4 mb-2 mt-8">Extras</div>
        <a href="sliders.php"
            class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo in_array($current_page, ['sliders.php', 'add_slider.php', 'edit_slider.php']) ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            Manage Sliders
        </a>
        <a href="contacts.php"
            class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'contacts.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            Contact Messages
        </a>
        <a href="subscribers.php"
            class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'subscribers.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.206" />
            </svg>
            Subscribers
        </a>
        <?php if ($currentAdmin['role'] === 'super_admin'): ?>
            <a href="office_addresses.php"
                class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'office_addresses.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                    <circle cx="12" cy="10" r="2.5" stroke-width="2" />
                </svg>
                Office Addresses
            </a>
            <a href="phone_numbers.php"
                class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'phone_numbers.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 0 1 2-2h3.3a1 1 0 0 1 .95.68l1.5 4.5a1 1 0 0 1-.5 1.21l-2.26 1.13a11.04 11.04 0 0 0 5.52 5.52l1.13-2.26a1 1 0 0 1 1.21-.5l4.5 1.5a1 1 0 0 1 .68.95V19a2 2 0 0 1-2 2h-1C9.72 21 3 14.28 3 6V5z" />
                </svg>
                Footer Phones
            </a>
            <a href="social_links.php"
                class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'social_links.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 13a5 5 0 007.07 0l3-3a5 5 0 00-7.07-7.07l-1.72 1.72M14 11a5 5 0 00-7.07 0l-3 3a5 5 0 007.07 7.07l1.72-1.72" />
                </svg>
                Social Media
            </a>
            <a href="website_branding.php"
                class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'website_branding.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2m0 14v2M5.64 5.64l1.42 1.42m9.88 9.88 1.42 1.42M3 12h2m14 0h2M5.64 18.36l1.42-1.42m9.88-9.88 1.42-1.42M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                Website Branding
            </a>
            <a href="about.php"
                class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'about.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8h.01M11 12h1v4h1m8-4a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                About Section
            </a>
            <a href="manage_admins.php"
                class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'manage_admins.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8zm10 0v6m3-3h-6" />
                </svg>
                Manage Admins
            </a>
        <?php endif; ?>
        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-[0.2em] px-4 mb-2 mt-8">Account</div>
        <a href="profile.php"
            class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'profile.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            My Profile
        </a>
        <a href="change_password.php"
            class="flex items-center gap-3 px-4 py-3 rounded-xl font-medium transition-all <?php echo $current_page == 'change_password.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
            </svg>
            Security Settings
        </a>
    </nav>

    <div class="hidden shrink-0 border-t border-slate-800 p-6 md:block">
        <a href="logout.php" data-confirm-message="Are you sure you want to log out?"
            class="flex items-center gap-3 text-slate-400 hover:text-red-400 transition-colors font-medium group">
            <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            Logout
        </a>
    </div>
</aside>

<style>
    .custom-scrollbar::-webkit-scrollbar {
        width: 4px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #1e293b;
        border-radius: 10px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #334155;
    }
</style>

<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        sidebar.classList.toggle('-translate-x-full');
        sidebarOverlay.classList.toggle('hidden');
        document.body.classList.toggle('overflow-hidden');
    }

    sidebarToggle?.addEventListener('click', toggleSidebar);
    sidebarClose?.addEventListener('click', toggleSidebar);
    sidebarOverlay?.addEventListener('click', toggleSidebar);
</script>