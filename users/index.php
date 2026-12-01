<?php
require_once 'includes/company_mode.php';
session_start();
require_once '../admin/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle Deletion (User can only delete their own properties)
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    header("Location: index.php?msg=deleted");
    exit();
}

// Handle Status Toggle? (Maybe users can deactivate their own listings)
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE properties SET is_active = NOT is_active WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    header("Location: index.php?msg=updated");
    exit();
}

// Fetch User Properties
$stmt = $pdo->prepare("SELECT * FROM properties WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$properties = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | LuxeEstate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300">
        <!-- New Dashboard Header -->
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 p-4 md:p-6 sticky top-0 z-20">
            <div class="max-w-7xl mx-auto w-full flex items-center justify-between">
                <div>
                    <h1 class="text-xl md:text-2xl font-bold text-gray-900">My Dashboard</h1>
                    <p class="text-xs text-gray-400">Manage your property portfolio</p>
                </div>
                <a href="add_property.php"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl font-bold text-sm shadow-lg shadow-blue-500/30 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Post Property
                </a>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 md:p-8 custom-scrollbar pt-20 md:pt-8">
            <div class="max-w-7xl mx-auto pb-20">

                <?php if (empty($properties)): ?>
                    <div class="text-center py-20 bg-white rounded-[2.5rem] border border-dashed border-gray-200">
                        <div
                            class="w-16 h-16 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900">No properties yet</h3>
                        <p class="text-gray-400 mb-6">Start building your portfolio today.</p>
                        <a href="add_property.php" class="text-blue-600 font-bold hover:underline">Post your first property
                            &rarr;</a>
                    </div>
                <?php else: ?>
                    <!-- Mobile Card View (visible on mobile only) -->
                    <div class="md:hidden space-y-4 mb-10">
                        <?php foreach ($properties as $prop): ?>
                            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                                <!-- Property Image & Title -->
                                <div class="relative">
                                    <div class="aspect-[16/10] bg-slate-100 overflow-hidden">
                                        <img src="../<?= htmlspecialchars($prop['image']) ?>" class="w-full h-full object-contain bg-gray-100" alt="<?= htmlspecialchars($prop['title']) ?>" loading="lazy" decoding="async">
                                    </div>
                                    <div class="absolute top-3 left-3">
                                        <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase <?= $prop['is_active'] ? 'bg-green-100 text-green-700' : 'bg-red-50 text-red-500' ?>">
                                            <?= $prop['is_active'] ? 'Visible' : 'Hidden' ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Property Details -->
                                <div class="p-4">
                                    <h3 class="font-bold text-gray-900 text-lg mb-1">
                                        <?= htmlspecialchars($prop['title']) ?>
                                    </h3>
                                    <div class="flex items-center gap-2 mb-3">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span class="text-sm text-gray-400"><?= htmlspecialchars($prop['location']) ?></span>
                                    </div>
                                    
                                    <!-- Price -->
                                    <div class="mb-4">
                                        <span class="text-2xl font-bold text-blue-600">
                                            <span class="text-sm text-gray-400 font-normal">ETB</span>
                                            <?= htmlspecialchars(number_format($prop['price'])) ?>
                                        </span>
                                        <span class="text-xs font-bold text-gray-400 uppercase tracking-tight ml-1">
                                            <?= htmlspecialchars($prop['price_suffix']) ?>
                                        </span>
                                    </div>
                                    
                                    <!-- Action Buttons -->
                                    <div class="flex flex-wrap gap-2 pt-3 border-t border-gray-100">
                                        <a href="?toggle=<?= $prop['id'] ?>" 
                                           class="flex-1 flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 transition-all text-sm font-medium">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            Toggle
                                        </a>
                                        <a href="../property_details.php?id=<?= $prop['id'] ?>" target="_blank"
                                           class="flex-1 flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-600 transition-all text-sm font-medium">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                            View
                                        </a>
                                        <a href="edit_property.php?id=<?= $prop['id'] ?>"
                                           class="flex items-center justify-center px-3 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-600 transition-all text-sm font-medium">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                        <a href="?delete=<?= $prop['id'] ?>" 
                                           onclick="return confirm('Permanently delete this property? This action cannot be undone.')"
                                           class="flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-500 transition-all text-sm font-medium">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Desktop Table View (hidden on mobile) -->
                    <div class="hidden md:block bg-white rounded-[2.5rem] shadow-sm border border-gray-100 overflow-hidden mb-10">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead class="bg-gray-50/50 border-b border-gray-100">
                                    <tr>
                                        <th class="px-8 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                            Listing Details</th>
                                        <th
                                            class="px-8 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">
                                            Price</th>
                                        <th
                                            class="px-8 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">
                                            Visibility</th>
                                        <th
                                            class="px-8 py-5 text-right text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                            Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    <?php foreach ($properties as $prop): ?>
                                        <tr class="hover:bg-gray-50/50 transition-colors group">
                                            <td class="px-8 py-6">
                                                <div class="flex items-center gap-5">
                                                    <div
                                                        class="w-16 h-16 rounded-2xl bg-gray-100 overflow-hidden flex-shrink-0 border border-gray-100 shadow-sm">
                                                        <img src="../<?= htmlspecialchars($prop['image']) ?>"
                                                            class="w-full h-full object-contain bg-gray-100" alt="<?= htmlspecialchars($prop['title']) ?>" loading="lazy" decoding="async">
                                                    </div>
                                                    <div>
                                                        <h3
                                                            class="font-bold text-gray-900 group-hover:text-blue-600 transition-colors">
                                                            <?php
                                                            $t = $prop['title'];
                                                            echo htmlspecialchars(mb_strlen($t) > 15 ? mb_substr($t, 0, 15) . '...' : $t);
                                                            ?>
                                                        </h3>
                                                        <div class="flex items-center gap-2 mt-1">
                                                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none"
                                                                stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            </svg>
                                                            <span
                                                                class="text-xs text-gray-400"><?= htmlspecialchars($prop['location']) ?></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-8 py-6 text-center">
                                                <div class="flex flex-col items-center">
                                                    <span class="text-lg font-bold text-blue-600"><span
                                                            class="text-sm text-gray-400 font-normal mr-1">ETB</span><?= htmlspecialchars(number_format($prop['price'])) ?></span>
                                                    <span
                                                        class="text-[10px] font-bold text-gray-400 uppercase tracking-tight"><?= htmlspecialchars($prop['price_suffix']) ?></span>
                                                </div>
                                            </td>
                                            <td class="px-8 py-6 text-center">
                                                <span
                                                    class="px-3 py-1 rounded-full text-[10px] font-bold uppercase <?= $prop['is_active'] ? 'bg-green-100 text-green-700' : 'bg-red-50 text-red-500' ?>">
                                                    <?= $prop['is_active'] ? 'Visible' : 'Hidden' ?>
                                                </span>
                                            </td>
                                            <td class="px-8 py-6 text-right">
                                                <div
                                                    class="flex justify-end gap-3 opacity-30 group-hover:opacity-100 transition-all transform translate-x-2 group-hover:translate-x-0">
                                                    <a href="?toggle=<?= $prop['id'] ?>"
                                                        class="p-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-500 transition-all"
                                                        title="Toggle Visibility">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                        </svg>
                                                    </a>
                                                    <a href="../property_details.php?id=<?= $prop['id'] ?>" target="_blank"
                                                        class="p-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-600 transition-all"
                                                        title="Public View">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                        </svg>
                                                    </a>
                                                    <a href="edit_property.php?id=<?= $prop['id'] ?>"
                                                        class="p-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-600 transition-all"
                                                        title="Edit Listing">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                    </a>
                                                    <a href="?delete=<?= $prop['id'] ?>"
                                                        onclick="return confirm('Permanently delete this property? This action cannot be undone.')"
                                                        class="p-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-500 transition-all"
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
                <?php endif; ?>
            </div>
        </main>
    </div>

    <style>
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
</body>

</html>