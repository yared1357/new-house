<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

// Company mode only manages company-owned listings.
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ? AND user_id IS NULL");
    $stmt->execute([$id]);
    header("Location: manage_properties.php?msg=deleted");
    exit();
}

// Handle status toggle (Admin can toggle any property)
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE properties SET is_active = NOT is_active WHERE id = ? AND user_id IS NULL");
    $stmt->execute([$id]);
    header("Location: manage_properties.php?msg=updated");
    exit();
}

$properties = $pdo->query("SELECT * FROM properties WHERE user_id IS NULL ORDER BY created_at DESC")->fetchAll();

// Fetch Statistics for Header
$unread_messages_count = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
$recent_messages = $pdo->query("SELECT * FROM contact_messages WHERE is_read = 0 ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Properties | LuxeEstate Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 10px;
        }
    </style>
</head>

<body class="bg-[#f8fafc] flex h-screen overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300 pt-16 md:pt-0">
        <!-- Header -->
        <header
            class="bg-white/80 backdrop-blur border-b border-gray-100 p-4 md:px-8 h-20 sticky top-16 md:top-0 z-20 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Company Property Inventory</h1>
                <p class="text-xs text-gray-400">Manage <?= count($properties) ?> LuxeEstate listings</p>
            </div>

            <div class="flex items-center gap-4">
                <!-- Notifications -->
                <div class="relative group cursor-pointer">
                    <div
                        class="w-10 h-10 rounded-xl bg-gray-50 flex items-center justify-center text-gray-500 hover:bg-brand-50 hover:text-brand-600 transition-all">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <?php if ($unread_messages_count > 0): ?>
                            <span id="bell-count"
                                class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 rounded-full border-2 border-white flex items-center justify-center text-[10px] text-white font-bold">
                                <?= $unread_messages_count > 9 ? '9+' : $unread_messages_count ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <!-- Dropdown -->
                    <div
                        class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-xl border border-gray-100 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50 p-4">
                        <div class="flex items-center justify-between mb-4 px-2">
                            <h3 class="font-bold text-gray-900">New Messages</h3>
                            <span id="dropdown-count"
                                class="text-[10px] font-bold text-brand-600 bg-brand-50 px-2 py-0.5 rounded-full uppercase"><?= $unread_messages_count ?>
                                New</span>
                        </div>
                        <div class="space-y-3">
                            <?php if (count($recent_messages) > 0): ?>
                                <?php foreach ($recent_messages as $m): ?>
                                    <a href="contacts.php" class="block p-3 hover:bg-gray-50 rounded-xl transition-all">
                                        <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($m['name']) ?></p>
                                        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($m['message']) ?></p>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-center py-4 text-xs text-gray-400">No new messages</p>
                            <?php endif; ?>
                        </div>
                        <a href="contacts.php"
                            class="block text-center text-xs font-bold text-brand-600 mt-4 py-2 hover:underline border-t border-gray-50">View
                            All Messages</a>
                    </div>
                </div>

                <a href="add_property.php"
                    class="bg-blue-600 text-white px-5 py-2.5 rounded-xl font-bold text-sm shadow-lg shadow-blue-500/30 hover:bg-blue-700 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    New Property
                </a>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex flex-1 flex-col overflow-y-auto p-4 md:p-8 custom-scrollbar pt-4">
            <div class="max-w-7xl mx-auto space-y-8">
                <div class="bg-white px-5 py-4 rounded-2xl border border-gray-100 shadow-sm text-sm text-gray-600">
                    This inventory contains properties managed by LuxeEstate.
                </div>

                <?php if (isset($_GET['msg'])): ?>
                    <div id="successMessage"
                        class="bg-green-50 text-green-600 p-4 rounded-2xl mb-8 border border-green-100 flex items-center gap-3 animate-fade-in transition-opacity duration-500">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd" />
                        </svg>
                        Action completed successfully.
                    </div>
                    <script>
                        setTimeout(function () {
                            const msg = document.getElementById('successMessage');
                            if (msg) {
                                msg.style.opacity = '0';
                                setTimeout(() => msg.remove(), 500);
                            }
                            // Clean URL
                            const url = new URL(window.location);
                            url.searchParams.delete('msg');
                            window.history.replaceState({}, '', url);
                        }, 4000);
                    </script>
                <?php endif; ?>

                <!-- Mobile Card View -->
                <div class="lg:hidden space-y-4">
                    <div class="flex justify-between items-center px-1 mb-2">
                        <h3 class="text-lg font-bold text-gray-900">Company Property Inventory</h3>
                        <a href="add_property.php"
                            class="bg-brand-50 text-brand-600 px-4 py-2 rounded-xl text-xs font-bold hover:bg-brand-100 transition-all">Add
                            New</a>
                    </div>

                    <?php foreach ($properties as $property): ?>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                            <div class="relative">
                                <div class="aspect-[16/10] bg-gray-100 overflow-hidden">
                                    <img src="../<?= htmlspecialchars($property['image']) ?>"
                                        class="w-full h-full object-contain bg-gray-100">
                                </div>
                                <?php
                                $b_color = 'bg-gray-100 text-gray-600';
                                switch (strtolower($property['status'])) {
                                    case 'sold':
                                        $b_color = 'bg-rose-100 text-rose-700';
                                        break;
                                    case 'leased':
                                        $b_color = 'bg-amber-100 text-amber-700';
                                        break;
                                    case 'for sale':
                                        $b_color = 'bg-emerald-100 text-emerald-700';
                                        break;
                                    case 'for rent':
                                        $b_color = 'bg-blue-100 text-blue-700';
                                        break;
                                }
                                ?>
                                <div class="absolute top-2 left-2">
                                    <span
                                        class="px-2 py-1 <?= $b_color ?> rounded-full text-[9px] font-bold uppercase shadow-sm">
                                        <?= $property['status'] ?>
                                    </span>
                                </div>
                                <div class="absolute top-2 right-2">
                                    <span
                                        class="px-2 py-1 <?= $property['is_active'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-500' ?> rounded-full text-[9px] font-bold uppercase shadow-sm">
                                        <?= $property['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </div>
                            </div>
                            <div class="p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <h4 class="font-bold text-gray-900 text-base mb-1">
                                            <?= htmlspecialchars(mb_strlen($property['title']) > 25 ? mb_substr($property['title'], 0, 25) . '...' : $property['title']) ?>
                                        </h4>
                                        <div class="flex items-center gap-1">
                                            <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span
                                                class="text-xs text-gray-400"><?= htmlspecialchars($property['location']) ?></span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-lg font-bold text-brand-600 block">
                                            <span
                                                class="text-[10px] text-gray-400 font-normal mr-0.5">ETB</span><?= htmlspecialchars(number_format($property['price'])) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 mb-4 bg-gray-50 p-2 rounded-lg">
                                    <div class="w-8 h-8 rounded-full bg-brand-100 flex items-center justify-center text-brand-600 font-bold text-xs">L</div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-bold text-gray-900 truncate">LuxeEstate</p>
                                        <p class="text-[10px] text-gray-500">Company Listing</p>
                                    </div>
                                </div>

                                <div class="flex gap-2 pt-2 border-t border-gray-100">
                                    <a href="../property_details.php?id=<?= $property['id'] ?>" target="_blank"
                                        class="flex-1 flex items-center justify-center gap-1 px-3 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-600 transition-all text-sm font-bold">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                        View
                                    </a>
                                    <a href="?toggle=<?= $property['id'] ?>"
                                        data-confirm-message="Change this property's activation status?"
                                        class="flex-1 flex items-center justify-center gap-1 px-3 py-2.5 rounded-xl <?= $property['is_active'] ? 'bg-green-50 hover:bg-green-100 text-green-600' : 'bg-gray-50 hover:bg-gray-100 text-gray-500' ?> transition-all text-sm font-bold">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <?= $property['is_active'] ? 'Active' : 'Hidden' ?>
                                    </a>
                                </div>
                                <div class="flex gap-2 mt-2">
                                    <?php if ($property['user_id'] === null): ?>
                                        <a href="edit_property.php?id=<?= $property['id'] ?>"
                                            class="flex-1 flex items-center justify-center gap-1 px-3 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-600 transition-all text-sm font-bold">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </a>
                                    <?php else: ?>
                                        <button disabled
                                            class="flex-1 flex items-center justify-center gap-1 px-3 py-2.5 rounded-xl bg-gray-50 text-gray-300 cursor-not-allowed text-sm font-bold">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </button>
                                    <?php endif; ?>

                                    <a href="?delete=<?= $property['id'] ?>"
                                        data-confirm-message="Permanently delete this company property? This action cannot be undone."
                                        class="flex-1 flex items-center justify-center gap-1 px-3 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 transition-all text-sm font-bold">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div
                    class="hidden lg:flex bg-white rounded-[2.5rem] shadow-sm border border-gray-100 overflow-hidden flex-col">
                    <div class="p-8 border-b border-gray-50 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-900">Company Property Inventory</h3>
                        <a href="add_property.php"
                            class="bg-brand-50 text-brand-600 px-4 py-2 rounded-xl text-xs font-bold hover:bg-brand-100 transition-all">Add
                            New Property</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/50">
                                <th
                                    class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">
                                    Info</th>
                                <th
                                    class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">
                                    Company</th>
                                <th
                                    class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">
                                    Price</th>
                                <th
                                    class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">
                                    Type</th>
                                <th
                                    class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">
                                    Status</th>
                                <th
                                    class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-right whitespace-nowrap">
                                    Action</th>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php foreach ($properties as $property): ?>
                                    <tr class="hover:bg-gray-50/50 transition-colors">
                                        <td class="px-8 py-5 whitespace-nowrap">
                                            <div class="flex items-center gap-4">
                                                <img src="../<?= htmlspecialchars($property['image']) ?>"
                                                    class="w-12 h-12 rounded-xl object-contain bg-gray-100 border border-gray-100 shadow-sm">
                                                <div>
                                                    <p class="font-bold text-gray-900 text-sm">
                                                        <?php
                                                        $t = $property['title'];
                                                        echo htmlspecialchars(mb_strlen($t) > 15 ? mb_substr($t, 0, 15) . '...' : $t);
                                                        ?>
                                                    </p>
                                                    <p class="text-[10px] text-gray-400">
                                                        <?= htmlspecialchars($property['location']) ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5 whitespace-nowrap">
                                            <span class="text-xs font-bold text-gray-900">LuxeEstate</span>
                                        </td>
                                        <td class="px-8 py-5 whitespace-nowrap">
                                            <span class="font-bold text-brand-600 text-sm"><span
                                                    class="text-xs text-gray-400 font-normal mr-1">ETB</span><?= htmlspecialchars($property['price']) ?></span>
                                        </td>
                                        <td class="px-8 py-5 whitespace-nowrap">
                                            <span
                                                class="text-xs text-gray-500 font-medium"><?= $property['property_type'] ?></span>
                                        </td>
                                        <td class="px-8 py-5 whitespace-nowrap">
                                            <?php
                                            $b_color = 'bg-gray-100 text-gray-600';
                                            switch (strtolower($property['status'])) {
                                                case 'sold':
                                                    $b_color = 'bg-rose-100 text-rose-700';
                                                    break;
                                                case 'leased':
                                                    $b_color = 'bg-amber-100 text-amber-700';
                                                    break;
                                                case 'for sale':
                                                    $b_color = 'bg-emerald-100 text-emerald-700';
                                                    break;
                                                case 'for rent':
                                                    $b_color = 'bg-blue-100 text-blue-700';
                                                    break;
                                            }
                                            ?>
                                            <span
                                                class="px-3 py-1 <?= $b_color ?> rounded-full text-[10px] font-bold uppercase shadow-sm">
                                                <?= $property['status'] ?>
                                            </span>
                                        </td>
                                        <td class="px-8 py-5 text-right">
                                            <div class="flex justify-end gap-2">
                                                <a href="../property_details.php?id=<?= $property['id'] ?>" target="_blank"
                                                    class="p-2 text-emerald-600 bg-emerald-50 rounded-lg hover:bg-emerald-100 transition-all"
                                                    title="Public View">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                    </svg>
                                                </a>

                                                <a href="?toggle=<?= $property['id'] ?>"
                                                    data-confirm-message="Change this property's activation status?"
                                                    class="p-2 <?= $property['is_active'] ? 'text-green-600 bg-green-50' : 'text-gray-400 bg-gray-50' ?> rounded-lg hover:bg-opacity-80 transition-all"
                                                    title="<?= $property['is_active'] ? 'Deactivate' : 'Activate' ?>">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <?php if ($property['is_active']): ?>
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                        <?php else: ?>
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                                        <?php endif; ?>
                                                    </svg>
                                                </a>

                                                <?php if ($property['user_id'] === null): ?>
                                                    <a href="edit_property.php?id=<?= $property['id'] ?>"
                                                        class="p-2 text-blue-600 bg-blue-50 rounded-lg hover:bg-blue-100 transition-all"
                                                        title="Edit Property">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                    </a>
                                                <?php else: ?>
                                                    <button disabled title="Editing user listings is prohibited"
                                                        class="p-2 text-gray-300 bg-gray-50 rounded-lg cursor-not-allowed opacity-50">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                    </button>
                                                <?php endif; ?>

                                                <a href="?delete=<?= $property['id'] ?>"
                                                    data-confirm-message="Delete this user listing permanently? This action cannot be undone."
                                                    class="p-2 text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-all"
                                                    title="Delete Listing">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php include 'includes/footer.php'; ?>
        </main>

    </div>
</body>

</html>