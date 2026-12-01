<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

// Handle property deletion (Admin can delete any property)
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ? AND user_id IS NULL");
    $stmt->execute([$id]);
    header("Location: index.php?msg=deleted");
    exit();
}

// Handle status toggle (Admin can toggle any property)
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE properties SET is_active = NOT is_active WHERE id = ? AND user_id IS NULL");
    $stmt->execute([$id]);
    header("Location: index.php?msg=updated");
    exit();
}

// Fetch Statistics
$total_properties = $pdo->query("SELECT COUNT(*) FROM properties WHERE user_id IS NULL")->fetchColumn();
$active_properties = $pdo->query("SELECT COUNT(*) FROM properties WHERE user_id IS NULL AND is_active = 1")->fetchColumn();
$inactive_properties = $pdo->query("SELECT COUNT(*) FROM properties WHERE user_id IS NULL AND is_active = 0")->fetchColumn();
$total_messages = $pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
$unread_messages_count = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
$total_slides = $pdo->query("SELECT COUNT(*) FROM sliders")->fetchColumn();
$total_subscribers = $pdo->query("SELECT COUNT(*) FROM subscribers")->fetchColumn();

// Fetch Recent Data
$recent_properties_dash = $pdo->query("SELECT * FROM properties WHERE user_id IS NULL ORDER BY created_at DESC LIMIT 3")->fetchAll();
$recent_messages = $pdo->query("SELECT * FROM contact_messages WHERE is_read = 0 ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Data for Chart (Properties by Status)
$status_counts = $pdo->query("SELECT status, COUNT(*) as count FROM properties WHERE user_id IS NULL GROUP BY status")->fetchAll();
$chart_labels = [];
$chart_data = [];
foreach ($status_counts as $sc) {
    $chart_labels[] = $sc['status'];
    $chart_data[] = $sc['count'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | LuxeEstate Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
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

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300">
        <!-- Dashboard Header -->
        <header
            class="bg-white/80 backdrop-blur border-b border-gray-100 p-4 md:px-8 h-20 sticky top-0 z-20 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Company Overview</h1>
                <p class="text-xs text-gray-400">Manage LuxeEstate listings and inquiries</p>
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
                            <span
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
                            <span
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

        <!-- Main Dashboard Content -->
        <main class="flex flex-1 flex-col overflow-y-auto p-4 md:p-8 custom-scrollbar pt-4">
            <div class="max-w-7xl mx-auto space-y-8">
                <?php if (isset($_GET['msg'])): ?>
                    <div id="successMessage"
                        class="bg-green-50 text-green-600 p-4 rounded-2xl border border-green-100 flex items-center gap-3 animate-fade-in transition-opacity duration-500">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>
                            <?php
                            switch ($_GET['msg']) {
                                case 'deleted':
                                    echo 'Property successfully deleted.';
                                    break;
                                case 'updated':
                                    echo 'Property status updated successfully.';
                                    break;
                                default:
                                    echo 'Action completed successfully.';
                            }
                            ?>
                        </span>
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

                <!-- Stats Grid -->
                <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 md:gap-6">
                    <!-- Properties Card -->
                    <a href="manage_properties.php"
                        class="group bg-white p-3 md:p-6 rounded-xl md:rounded-[2rem] shadow-sm border border-gray-100 hover:shadow-xl hover:shadow-brand-500/5 transition-all duration-500">
                        <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-4">
                            <div
                                class="w-10 h-10 md:w-14 md:h-14 bg-brand-50 text-brand-600 rounded-xl md:rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5 md:w-7 md:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[9px] md:text-xs font-bold text-gray-400 uppercase tracking-widest">Properties</p>
                                <h4 class="text-xl md:text-3xl font-bold text-gray-900"><?= $total_properties ?></h4>
                                <div class="mt-1 md:mt-2 flex gap-2 md:gap-3 text-[8px] md:text-[10px] font-bold uppercase tracking-wider">
                                    <span class="text-green-600"><?= $active_properties ?> Active</span>
                                    <span class="text-red-400"><?= $inactive_properties ?> Inactive</span>
                                </div>
                            </div>
                        </div>
                    </a>

                    <!-- Messages Card -->
                    <a href="contacts.php"
                        class="group bg-white p-3 md:p-6 rounded-xl md:rounded-[2rem] shadow-sm border border-gray-100 hover:shadow-xl hover:shadow-green-500/5 transition-all duration-500">
                        <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-4">
                            <div
                                class="w-10 h-10 md:w-14 md:h-14 bg-green-50 text-green-600 rounded-xl md:rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5 md:w-7 md:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[9px] md:text-xs font-bold text-gray-400 uppercase tracking-widest">Messages</p>
                                <h4 class="text-xl md:text-3xl font-bold text-gray-900"><?= $total_messages ?></h4>
                            </div>
                        </div>
                    </a>

                    <!-- Subscribers Card -->
                    <a href="subscribers.php"
                        class="group bg-white p-3 md:p-6 rounded-xl md:rounded-[2rem] shadow-sm border border-gray-100 hover:shadow-xl hover:shadow-purple-500/5 transition-all duration-500">
                        <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-4">
                            <div
                                class="w-10 h-10 md:w-14 md:h-14 bg-purple-50 text-purple-600 rounded-xl md:rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5 md:w-7 md:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[9px] md:text-xs font-bold text-gray-400 uppercase tracking-widest">Subscribers</p>
                                <h4 class="text-xl md:text-3xl font-bold text-gray-900"><?= $total_subscribers ?></h4>
                            </div>
                        </div>
                    </a>

                    <!-- Security Settings Card -->
                    <a href="change_password.php"
                        class="group bg-white p-3 md:p-6 rounded-xl md:rounded-[2rem] shadow-sm border border-gray-100 hover:shadow-xl hover:shadow-orange-500/5 transition-all duration-500">
                        <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-4">
                            <div
                                class="w-10 h-10 md:w-14 md:h-14 bg-orange-50 text-orange-600 rounded-xl md:rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5 md:w-7 md:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09a10.116 10.116 0 001.283-3.562V11A7.002 7.002 0 0112 4.053V4.5M12 11c0 3.517 1.009 6.799 2.753 9.571m3.44-2.04l-.054-.09a10.116 10.116 0 01-1.283-3.562V11A7.002 7.002 0 0012 4.053V4.5M12 18.75a.75.75 0 110-1.5.75.75 0 010 1.5z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[9px] md:text-xs font-bold text-gray-400 uppercase tracking-widest">Security</p>
                                <h4 class="text-xl md:text-2xl font-bold text-gray-900">Account settings</h4>
                            </div>
                        </div>
                    </a>

                </div>

                <!-- Charts and Tables -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-8">
                    <!-- Chart Section -->
                    <div
                        class="lg:col-span-1 bg-white p-4 md:p-8 rounded-xl md:rounded-[2.5rem] shadow-sm border border-gray-100 flex flex-col justify-center">
                        <h3 class="text-sm md:text-lg font-bold text-gray-900 mb-4 md:mb-6">Property Distribution</h3>
                        <canvas id="statusChart" class="max-h-40 md:max-h-64"></canvas>
                        <div class="mt-4 md:mt-8 grid grid-cols-2 gap-2 md:gap-3">
                            <?php foreach ($status_counts as $sc):
                                $status_color = 'gray-500';
                                $accent_id = 'gray';

                                switch (strtolower($sc['status'])) {
                                    case 'sold':
                                        $status_color = 'rose-500';
                                        $accent_id = 'rose';
                                        break;
                                    case 'leased':
                                        $status_color = 'amber-500';
                                        $accent_id = 'amber';
                                        break;
                                    case 'for sale':
                                        $status_color = 'emerald-500';
                                        $accent_id = 'emerald';
                                        break;
                                    case 'for rent':
                                        $status_color = 'blue-500';
                                        $accent_id = 'blue';
                                        break;
                                }
                                ?>
                                <div
                                    class="flex justify-between items-center p-2 md:p-3 rounded-xl md:rounded-2xl bg-<?= $accent_id ?>-500/5 border border-transparent hover:border-<?= $accent_id ?>-500/20 transition-all group">
                                    <span
                                        class="capitalize text-[10px] md:text-xs font-bold text-<?= $accent_id ?>-600 transition-colors"><?= $sc['status'] ?></span>
                                    <span
                                        class="w-6 h-6 md:w-8 md:h-8 flex items-center justify-center rounded-lg md:rounded-xl bg-white text-<?= $accent_id ?>-600 font-bold text-xs md:text-sm shadow-sm border border-<?= $accent_id ?>-100 group-hover:scale-110 transition-transform"><?= $sc['count'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Recent Properties - Mobile Card View -->
                    <div class="lg:hidden lg:col-span-2 space-y-3">
                        <div class="flex justify-between items-center">
                            <h3 class="text-sm font-bold text-gray-900">Recent Properties</h3>
                            <a href="add_property.php" class="text-[10px] font-bold text-brand-600 hover:underline">Add New</a>
                        </div>
                        <?php foreach ($recent_properties_dash as $property): ?>
                            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                                <div class="relative">
                                    <div class="h-32 bg-gray-100 overflow-hidden">
                                        <img src="../<?= htmlspecialchars($property['image']) ?>" class="w-full h-full object-contain bg-gray-100">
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
                                        <span class="px-2 py-1 <?= $b_color ?> rounded-full text-[9px] font-bold uppercase">
                                            <?= $property['status'] ?>
                                        </span>
                                    </div>
                                    <div class="absolute top-2 right-2">
                                        <span class="px-2 py-1 <?= $property['is_active'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-500' ?> rounded-full text-[9px] font-bold uppercase">
                                            <?= $property['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="p-3">
                                    <h4 class="font-bold text-gray-900 text-sm mb-1">
                                        <?= htmlspecialchars(mb_strlen($property['title']) > 20 ? mb_substr($property['title'], 0, 20) . '...' : $property['title']) ?>
                                    </h4>
                                    <div class="flex items-center gap-1 mb-2">
                                        <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span class="text-[10px] text-gray-400"><?= htmlspecialchars($property['location']) ?></span>
                                    </div>
                                    <div class="mb-3">
                                        <span class="text-lg font-bold text-brand-600">
                                            <span class="text-[10px] text-gray-400 font-normal">ETB</span>
                                            <?= htmlspecialchars(number_format($property['price'])) ?>
                                        </span>
                                    </div>
                                    <div class="flex gap-2 pt-2 border-t border-gray-100">
                                        <a href="../property_details.php?id=<?= $property['id'] ?>" target="_blank"
                                           class="flex-1 flex items-center justify-center gap-1 px-2 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-600 transition-all text-[10px] font-medium">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                            View
                                        </a>
                                        <a href="?toggle=<?= $property['id'] ?>"
                                           data-confirm-message="Change this property's activation status?"
                                           class="flex-1 flex items-center justify-center gap-1 px-2 py-2 rounded-lg <?= $property['is_active'] ? 'bg-green-50 hover:bg-green-100 text-green-600' : 'bg-gray-50 hover:bg-gray-100 text-gray-500' ?> transition-all text-[10px] font-medium">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            Toggle
                                        </a>
                                        <?php if ($property['user_id'] === null): ?>
                                            <a href="edit_property.php?id=<?= $property['id'] ?>"
                                               class="flex items-center justify-center px-2 py-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 transition-all">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </a>
                                        <?php else: ?>
                                            <button disabled class="flex items-center justify-center px-2 py-2 rounded-lg bg-gray-50 text-gray-300 cursor-not-allowed">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                        <?php endif; ?>
                                        <a href="?delete=<?= $property['id'] ?>"
                                           data-confirm-message="Delete this user listing permanently? This action cannot be undone."
                                           class="flex items-center justify-center px-2 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-500 transition-all">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <a href="manage_properties.php"
                            class="block w-full text-center px-4 py-3 bg-gray-900 text-white text-xs font-bold rounded-xl hover:bg-brand-600 transition-colors">
                            View All Properties
                        </a>
                    </div>

                    <!-- Recent Properties Table - Desktop View -->
                    <div
                        class="hidden lg:flex lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-gray-100 overflow-hidden flex-col">
                        <div class="p-8 border-b border-gray-50 flex justify-between items-center">
                            <h3 class="text-lg font-bold text-gray-900">Recent Properties</h3>
                            <a href="add_property.php" class="text-xs font-bold text-brand-600 hover:underline">Add
                                New</a>
                        </div>
                        <div class="overflow-x-auto flex-1">
                            <table class="w-full text-left">
                                <thead class="bg-gray-50/50">
                                    <th
                                        class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">
                                        Info</th>
                                    <th
                                        class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">
                                        Price</th>
                                    <th
                                        class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest whitespace-nowrap">
                                        Status</th>
                                    <th
                                        class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-right whitespace-nowrap">
                                        Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    <?php foreach ($recent_properties_dash as $property): ?>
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
                                                <span class="font-bold text-brand-600 text-sm"><span
                                                        class="text-xs text-gray-400 font-normal mr-1">ETB</span><?= htmlspecialchars($property['price']) ?></span>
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
                                                    class="px-3 py-1 <?= $b_color ?> rounded-full text-[10px] font-bold uppercase transition-all shadow-sm">
                                                    <?= $property['status'] ?>
                                                </span>
                                            </td>
                                            <td class="px-8 py-5 text-right">
                                                <div class="flex justify-end gap-2">
                                                    <a href="../property_details.php?id=<?= $property['id'] ?>"
                                                        target="_blank"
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
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <?php if ($property['is_active']): ?>
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                            <?php else: ?>
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                                            <?php endif; ?>
                                                        </svg>
                                                    </a>

                                                    <?php if ($property['user_id'] === null): ?>
                                                        <a href="edit_property.php?id=<?= $property['id'] ?>"
                                                            class="p-2 text-blue-600 bg-blue-50 rounded-lg hover:bg-blue-100 transition-all" title="Edit Property">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                            </svg>
                                                        </a>
                                                    <?php else: ?>
                                                        <button disabled title="Editing user listings is prohibited"
                                                            class="p-2 text-gray-300 bg-gray-50 rounded-lg cursor-not-allowed opacity-50">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                            </svg>
                                                        </button>
                                                    <?php endif; ?>

                                                    <a href="?delete=<?= $property['id'] ?>"
                                                        data-confirm-message="Delete this user listing permanently? This action cannot be undone."
                                                        class="p-2 text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-all" title="Delete Listing">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div class="p-6 text-center border-t border-gray-50">
                                <a href="manage_properties.php"
                                    class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-sm font-bold rounded-xl text-white bg-gray-900 hover:bg-brand-600 transition-colors">
                                    View All Properties
                                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <?php include 'includes/footer.php'; ?>
        </main>

    </div>

    <script>
        // Graphical Chart Setup
        const ctx = document.getElementById('statusChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    data: <?= json_encode($chart_data) ?>,
                    backgroundColor: ['#0ea5e9', '#10b981', '#f59e0b', '#6366f1', '#ec4899', '#f43f5e'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                cutout: '75%',
                plugins: {
                    legend: { display: false }
                }
            }
        });
    </script>
</body>

</html>