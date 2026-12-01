<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

// Handle status toggle
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE sliders SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: sliders.php?msg=updated");
    exit();
}

// Handle deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM sliders WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: sliders.php?msg=deleted");
    exit();
}

$stmt = $pdo->query("SELECT * FROM sliders ORDER BY created_at DESC");
$sliders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sliders | LuxeEstate Admin</title>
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

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300 pt-16 md:pt-0">
        <!-- Fixed Header -->
        <header
            class="bg-white/80 backdrop-blur border-b border-gray-100 p-4 md:px-8 h-20 sticky top-16 md:top-0 z-30 flex items-center justify-between">
            <div class="hidden md:block">
                <h1 class="text-xl font-bold text-gray-900">Homepage Sliders</h1>
                <p class="text-xs text-gray-500">Manage your website hero section</p>
            </div>

            <a href="add_slider.php"
                class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-xl font-bold shadow-lg shadow-blue-500/20 transition-all flex items-center gap-2 text-sm ml-auto md:ml-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Add Slider</span>
            </a>
        </header>

        <!-- Scrollable Content -->
        <main class="flex flex-1 flex-col overflow-y-auto p-4 md:p-8 custom-scrollbar">
            <div class="max-w-7xl mx-auto">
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
                            const url = new URL(window.location);
                            url.searchParams.delete('msg');
                            window.history.replaceState({}, '', url);
                        }, 4000);
                    </script>
                <?php endif; ?>

                <!-- Grid of cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 gap-6 mb-10">
                    <?php if (empty($sliders)): ?>
                        <div
                            class="col-span-full py-20 text-center bg-white rounded-3xl border-2 border-dashed border-gray-100">
                            <p class="text-gray-400 font-medium">No sliders found. <a href="add_slider.php"
                                    class="text-blue-600 font-bold hover:underline">Add one?</a></p>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($sliders as $slider): ?>
                        <div
                            class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden group hover:shadow-xl transition-all duration-300">
                            <div class="relative h-48 sm:h-56 overflow-hidden">
                                <img src="../<?php echo htmlspecialchars($slider['image']); ?>"
                                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700"
                                    alt="">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent">
                                </div>

                                <!-- ID Badge -->
                                <div class="absolute top-4 left-4 flex gap-2">
                                    <span
                                        class="px-3 py-1 bg-black/50 backdrop-blur rounded-lg text-[10px] font-bold text-white border border-white/10">
                                        ID: #<?php echo $slider['id']; ?>
                                    </span>
                                </div>

                                <div class="absolute bottom-4 left-4 right-4">
                                    <h3 class="text-white font-bold text-lg md:text-xl leading-tight">
                                        <?php echo htmlspecialchars($slider['title']); ?>
                                    </h3>
                                </div>
                                <div class="absolute top-4 right-4">
                                    <a href="?toggle=<?php echo $slider['id']; ?>"
                                        data-confirm-message="Change this slider's activation status?"
                                        class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border transition-all <?= $slider['is_active'] ? 'bg-green-500/20 text-green-400 border-green-500/30' : 'bg-red-500/20 text-red-400 border-red-500/30' ?> hover:scale-105 backdrop-blur-sm">
                                        <?php echo $slider['is_active'] ? '● Active' : '○ Inactive'; ?>
                                    </a>
                                </div>
                            </div>
                            <div class="p-5 flex justify-between items-center bg-white border-t border-gray-50">
                                <p class="text-gray-400 text-xs line-clamp-2 flex-1 mr-4">
                                    <?php echo htmlspecialchars($slider['description'] ?: 'No description provided'); ?>
                                </p>
                                <div class="flex gap-2 shrink-0">
                                    <a href="edit_slider.php?id=<?php echo $slider['id']; ?>"
                                        class="p-3 text-blue-600 bg-blue-50 rounded-xl hover:bg-blue-600 hover:text-white transition-all transform active:scale-90">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </a>
                                    <a href="?delete=<?php echo $slider['id']; ?>"
                                        data-confirm-message="Delete this slider?"
                                        class="p-3 text-red-600 bg-red-50 rounded-xl hover:bg-red-600 hover:text-white transition-all transform active:scale-90">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
    </style>
</body>

</html>