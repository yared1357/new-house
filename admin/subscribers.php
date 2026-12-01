<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

// Handle Subscriber Deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM subscribers WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: subscribers.php?msg=deleted");
    exit();
}

$stmt = $pdo->query("SELECT * FROM subscribers ORDER BY created_at DESC");
$subscribers = $stmt->fetchAll();

// Fetch Statistics for Header
$unread_messages_count = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
$recent_messages = $pdo->query("SELECT * FROM contact_messages WHERE is_read = 0 ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribers | LuxeEstate Admin</title>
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
        <!-- Header -->
        <header
            class="bg-white/80 backdrop-blur border-b border-gray-100 p-4 md:px-8 h-20 sticky top-0 z-20 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Mailing List</h1>
                <p class="text-xs text-gray-400">Manage your <?= count($subscribers) ?> subscribers</p>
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

        <!-- Scrollable Content -->
        <main class="flex flex-1 flex-col overflow-y-auto p-4 md:p-8 custom-scrollbar pt-20 md:pt-8">
            <div class="mx-auto w-full max-w-6xl">
                <?php if (isset($_GET['msg'])): ?>
                    <div id="successMessage"
                        class="bg-green-50 text-green-600 p-4 rounded-2xl mb-8 border border-green-100 flex items-center gap-3 animate-fade-in transition-opacity duration-500">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd" />
                        </svg>
                        Subscriber successfully removed.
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

                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50">
                                    <th class="px-6 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        ID</th>
                                    <th class="px-6 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        Email Address</th>
                                    <th
                                        class="px-6 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">
                                        Subscription Date</th>
                                    <th
                                        class="px-6 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-right">
                                        Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php if (empty($subscribers)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-20 text-center text-gray-400">
                                            <div class="text-4xl mb-4">📧</div>
                                            <p>No subscribers found yet.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($subscribers as $sub): ?>
                                    <tr class="hover:bg-gray-50/50 transition-colors group">
                                        <td class="px-6 py-6">
                                            <span
                                                class="text-sm font-medium text-gray-400">#<?php echo $sub['id']; ?></span>
                                        </td>
                                        <td class="px-6 py-6">
                                            <div class="flex items-center gap-3">
                                                <div
                                                    class="w-10 h-10 bg-brand-50 text-brand-600 rounded-full flex items-center justify-center font-bold text-sm">
                                                    <?php echo strtoupper(substr($sub['email'], 0, 1)); ?>
                                                </div>
                                                <span
                                                    class="font-bold text-gray-900"><?php echo htmlspecialchars($sub['email']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-6 text-center">
                                            <span class="text-xs font-bold text-gray-400 uppercase">
                                                <?php echo date('M j, Y - H:i', strtotime($sub['created_at'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-6 text-right">
                                            <div class="flex justify-end gap-2">
                                                <a href="?delete=<?php echo $sub['id']; ?>"
                                                    data-confirm-message="Remove this subscriber from the list?"
                                                    class="p-2 text-red-600 bg-red-50 rounded-xl hover:bg-red-100 transition-all"
                                                    title="Delete Subscriber">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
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

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.3s ease-out forwards;
        }
    </style>
</body>

</html>