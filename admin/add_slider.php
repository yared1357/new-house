<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
    $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';

    $image_path = 'assets/images/hero-1.png';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $upload_dir = '../assets/images/';
        $filename = time() . '_' . basename($_FILES['image']['name']);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
            $image_path = 'assets/images/' . $filename;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO sliders (title, description, image) VALUES (?, ?, ?)");
    $stmt->execute([$title, $description, $image_path]);
    header("Location: sliders.php?msg=added");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Slider | LuxeEstate Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f8fafc;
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
</head>

<body class="bg-gray-50 flex h-screen overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300 pt-16 md:pt-0">
        <header
            class="bg-white/80 backdrop-blur border-b border-gray-100 p-4 sticky top-16 md:top-0 z-30 flex items-center justify-between h-16">
            <div class="flex items-center gap-3">
                <a href="sliders.php" class="p-2 hover:bg-gray-100 rounded-xl md:hidden">
                    <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                <h1 class="text-lg font-bold text-gray-900">Add Slider</h1>
            </div>
            <button form="sliderForm" type="submit"
                class="bg-blue-600 text-white px-5 py-2 rounded-xl font-bold text-sm shadow-lg shadow-blue-500/20 hover:bg-blue-700 active:scale-95 transition-all">
                Save
            </button>
        </header>

        <main class="flex flex-1 flex-col overflow-y-auto p-3 md:p-8 custom-scrollbar pt-2">
            <div class="mx-auto w-full max-w-4xl py-2">
                <form id="sliderForm" method="POST" enctype="multipart/form-data"
                    class="space-y-4 pb-20 animate-fade-in">
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 space-y-6">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest ml-1">Slider
                                Title <span class="font-medium normal-case tracking-normal text-gray-400">(Optional)</span></label>
                            <input type="text" name="title" maxlength="255" placeholder="Catchy headline (optional)"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3.5 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm font-medium">
                        </div>

                        <div class="space-y-1">
                            <label
                                class="text-[10px] font-bold text-gray-500 uppercase tracking-widest ml-1">Description <span class="font-medium normal-case tracking-normal text-gray-400">(Optional)</span></label>
                            <textarea name="description" rows="4" placeholder="Supporting text (optional)"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3.5 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm font-medium resize-none"></textarea>
                        </div>

                        <div class="space-y-2">
                            <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest ml-1">Background
                                Image</label>
                            <div id="coverPreview"
                                class="relative group h-64 bg-gray-50 rounded-2xl border-2 border-dashed border-gray-100 flex items-center justify-center overflow-hidden cursor-pointer hover:bg-gray-100 hover:border-blue-400 transition-all">
                                <div id="coverPlaceholder" class="text-center">
                                    <svg class="w-10 h-10 text-gray-300 mx-auto" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase mt-2">Tap to Select Image
                                    </p>
                                </div>
                                <img id="preview" class="hidden absolute inset-0 w-full h-full object-cover">
                                <input type="file" id="imageInput" name="image" required accept="image/*"
                                    class="absolute inset-0 opacity-0 cursor-pointer">
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <a href="sliders.php"
                            class="flex-1 bg-red-600 text-white font-bold py-4 rounded-2xl hover:bg-red-700 transition-all text-center flex items-center justify-center text-sm shadow-lg shadow-red-500/20 active:scale-95">
                            Cancel
                        </a>
                        <button type="submit"
                            class="flex-[2.5] bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-xl shadow-blue-500/30 hover:bg-blue-700 transition-all active:scale-95 text-sm">
                            Publish Slider
                        </button>
                    </div>
                </form>
            </div>
            <?php include 'includes/footer.php'; ?>
        </main>

    </div>

    <script>
        document.getElementById('imageInput').onchange = function (evt) {
            const [file] = this.files;
            if (file) {
                const preview = document.getElementById('preview');
                const placeholder = document.getElementById('coverPlaceholder');
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
                placeholder.classList.add('hidden');
            }
        }
    </script>
</body>

</html>