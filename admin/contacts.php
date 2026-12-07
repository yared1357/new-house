<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

// Handle Message Deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: contacts.php?msg=deleted");
    exit();
}

$stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
$messages = $stmt->fetchAll();

// Fetch Statistics for Header
$unread_messages_count = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
$recent_messages = $pdo->query("SELECT * FROM contact_messages WHERE is_read = 0 ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages | LuxeEstate Admin</title>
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

    <div class="flex min-h-0 min-w-0 flex-1 flex-col pt-16 transition-all duration-300 md:ml-64 md:pt-0">
        <!-- Header -->
        <header
            class="sticky top-0 z-20 grid min-h-20 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-2 gap-y-3 border-b border-gray-100 bg-white/80 p-3 backdrop-blur sm:p-4 md:flex md:h-20 md:justify-between md:px-8">
            <div class="min-w-0">
                <h1 class="text-xl font-bold text-gray-900">Inquiry Inbox</h1>
                <p class="text-xs text-gray-400">Manage your contact messages</p>
            </div>

            <div class="contents md:flex md:items-center md:gap-4">
                <!-- Notifications -->
                <div class="relative group col-start-1 row-start-2 md:col-auto md:row-auto">
                    <button type="button" aria-label="Notifications, <?= (int) $unread_messages_count ?> unread messages"
                        aria-haspopup="true"
                        class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-gray-50 text-gray-500 transition-all hover:bg-brand-50 hover:text-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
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
                    </button>
                    <!-- Dropdown -->
                    <div
                        class="absolute left-0 right-auto z-50 mt-2 w-[min(20rem,calc(100vw-2rem))] rounded-2xl border border-gray-100 bg-white p-4 opacity-0 invisible shadow-xl transition-all group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 md:left-auto md:right-0">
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
                    class="col-start-2 row-start-1 flex items-center gap-2 rounded-xl bg-blue-600 px-3 py-2.5 text-sm font-bold text-white shadow-lg shadow-blue-500/30 transition-all hover:bg-blue-700 md:col-auto md:row-auto md:px-5">
                    <svg class="hidden h-4 w-4 md:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span class="md:hidden">+ New</span>
                    <span class="hidden md:inline">New Property</span>
                </a>
            </div>
        </header>

        <!-- Scrollable Content -->
        <main class="min-h-0 flex flex-1 flex-col overflow-y-auto p-4 pt-4 custom-scrollbar md:p-8">
            <div class="mx-auto w-full max-w-6xl">
                <?php if (isset($_GET['msg'])): ?>
                    <div id="successMessage"
                        class="bg-green-50 text-green-600 p-4 rounded-2xl mb-8 border border-green-100 flex items-center gap-3 animate-fade-in transition-opacity duration-500">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd" />
                        </svg>
                        Message successfully deleted.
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
                        <table class="w-full min-w-[48rem] border-collapse text-left">
                            <thead>
                                <tr class="bg-gray-50/50">
                                    <th class="px-6 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        Sender Info</th>
                                    <th class="px-6 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        Message</th>
                                    <th
                                        class="px-6 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">
                                        Date</th>
                                    <th
                                        class="px-6 py-5 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-right">
                                        Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php if (empty($messages)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-20 text-center text-gray-400">
                                            <div class="text-4xl mb-4">📩</div>
                                            <p>No messages found yet.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($messages as $msg): ?>
                                    <tr class="hover:bg-gray-50/50 transition-colors group">
                                        <td class="px-6 py-6">
                                            <div class="flex flex-col gap-1">
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        class="font-bold text-gray-900"><?php echo htmlspecialchars($msg['name']); ?></span>
                                                    <?php if (!$msg['is_read']): ?>
                                                        <span id="badge-<?php echo $msg['id']; ?>"
                                                            class="bg-red-500 text-white text-[10px] px-2 py-0.5 rounded-full font-bold animate-pulse">NEW</span>
                                                    <?php endif; ?>
                                                </div>
                                                <span
                                                    class="text-xs text-blue-600 font-medium"><?php echo htmlspecialchars($msg['phone']); ?></span>
                                                <?php if ($msg['email']): ?>
                                                    <span
                                                        class="text-xs text-gray-400"><?php echo htmlspecialchars($msg['email']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-6 max-w-md">
                                            <p class="text-sm text-gray-600 line-clamp-2 leading-relaxed">
                                                <?php echo htmlspecialchars($msg['message']); ?>
                                            </p>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-6 text-center">
                                            <span class="whitespace-nowrap text-xs font-bold text-gray-400 uppercase">
                                                <?php echo date('M j, Y', strtotime($msg['created_at'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-6 text-right">
                                            <div class="flex justify-end gap-2">
                                                <button
                                                    onclick="viewMessage(<?php echo htmlspecialchars(json_encode($msg)); ?>)"
                                                    class="p-2 text-blue-600 bg-blue-50 rounded-xl hover:bg-blue-100 transition-all">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                </button>
                                                <a href="?delete=<?php echo $msg['id']; ?>"
                                                    data-confirm-message="Delete this message permanently? This action cannot be undone."
                                                    class="p-2 text-red-600 bg-red-50 rounded-xl hover:bg-red-100 transition-all">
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

        <!-- Modal for viewing full message -->
        <div id="messageModal"
            class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm transition-all">
            <div class="bg-white rounded-[2.5rem] max-w-2xl w-full p-8 md:p-12 shadow-2xl animate-fade-in">
                <div class="flex justify-between items-start mb-8">
                    <div>
                        <h2 id="modalName" class="text-3xl font-bold text-gray-900 mb-1"></h2>
                        <p id="modalInfo" class="text-blue-600 font-medium"></p>
                    </div>
                    <button onclick="closeModal()" class="p-2 hover:bg-gray-100 rounded-full transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="bg-gray-50 rounded-3xl p-6 mb-8 border border-gray-100">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Message Content</p>
                    <p id="modalContent" class="text-gray-600 leading-relaxed text-lg whitespace-pre-wrap"></p>
                </div>
                <div class="flex justify-end">
                    <button onclick="closeModal()"
                        class="bg-gray-900 text-white px-8 py-3 rounded-xl font-bold hover:bg-brand-600 transition-all">Close
                        Viewer</button>
                </div>
            </div>
        </div>

    </div>

    <script>
        function viewMessage(msg) {
            document.getElementById('modalName').innerText = msg.name;
            document.getElementById('modalInfo').innerText = msg.phone + (msg.email ? ' | ' + msg.email : '');
            document.getElementById('modalContent').innerText = msg.message;
            document.getElementById('messageModal').classList.remove('hidden');

            // Mark as read via AJAX
            if (msg.is_read == 0) {
                const formData = new FormData();
                formData.append('id', msg.id);
                fetch('mark_as_read.php', {
                    method: 'POST',
                    body: formData
                }).then(response => {
                    if (response.ok) {
                        const badge = document.getElementById('badge-' + msg.id);
                        if (badge) badge.remove();

                        // Decrease bell count
                        const bellCount = document.getElementById('bell-count');
                        const dropdownCount = document.getElementById('dropdown-count');

                        if (bellCount) {
                            let count = parseInt(bellCount.innerText.replace('+', ''));
                            if (count > 0) {
                                count--;
                                bellCount.innerText = count > 9 ? '9+' : count;
                                if (count === 0) bellCount.remove();
                            }
                        }

                        if (dropdownCount) {
                            let dCount = parseInt(dropdownCount.innerText);
                            if (dCount > 0) {
                                dCount--;
                                dropdownCount.innerText = dCount + ' New';
                            }
                        }

                        msg.is_read = 1; // Update local state
                    }
                });
            }
        }

        function closeModal() {
            document.getElementById('messageModal').classList.add('hidden');
        }
    </script>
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
                transform: scale(0.95);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.3s ease-out forwards;
        }
    </style>
</body>

</html>