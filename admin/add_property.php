<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $location = $_POST['location'];
    $price = $_POST['price'];
    $price_suffix = $_POST['price_suffix'];
    $status = $_POST['status'];
    $category = $_POST['category'];
    $property_type = $_POST['property_type'];
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $beds = !empty($_POST['beds']) ? $_POST['beds'] : NULL;
    $baths = !empty($_POST['baths']) ? $_POST['baths'] : NULL;
    $sqft = $_POST['sqft'];
    $description = $_POST['description'];

    $image_path = '';
    $mainImage = $_FILES['image'] ?? null;

    if (!$mainImage || $mainImage['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'The image exceeds the server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'The image exceeds the 10 MB limit.',
            UPLOAD_ERR_PARTIAL => 'The image upload was incomplete. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Please select a main cover image.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server upload directory is missing.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded image.',
            UPLOAD_ERR_EXTENSION => 'The server stopped the image upload.',
        ];
        $error = $uploadErrors[$mainImage['error'] ?? UPLOAD_ERR_NO_FILE] ?? 'The image could not be uploaded.';
    } elseif ($mainImage['size'] > 10 * 1024 * 1024) {
        $error = 'Choose a main cover image smaller than 10 MB.';
    } else {
        $imageInfo = getimagesize($mainImage['tmp_name']);
        $imageExtensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        $imageMime = $imageInfo['mime'] ?? '';

        if ($imageInfo === false || !isset($imageExtensions[$imageMime])) {
            $error = 'Choose a valid JPG, PNG, GIF, or WebP image.';
        }
    }

    if ($error === '') {
        $upload_dir = __DIR__ . '/../assets/images/';
        if (!is_dir($upload_dir) && !mkdir($upload_dir, 0775, true) && !is_dir($upload_dir)) {
            $error = 'The property image directory could not be created.';
        } elseif (!is_writable($upload_dir)) {
            $error = 'The property image directory is not writable by the web server.';
        } else {
            $filename = bin2hex(random_bytes(16)) . '.' . $imageExtensions[$imageMime];
            if (!move_uploaded_file($mainImage['tmp_name'], $upload_dir . $filename)) {
                $error = 'The server could not save the uploaded image. Check the image directory permissions and try again.';
            } else {
                $image_path = 'assets/images/' . $filename;
            }
        }
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO properties (title, location, price, price_suffix, status, category, property_type, is_new, beds, baths, sqft, description, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $location, $price, $price_suffix, $status, $category, $property_type, $is_new, $beds, $baths, $sqft, $description, $image_path]);
            $property_id = $pdo->lastInsertId();

            // Multi-image handling
            if (isset($_FILES['gallery']) && !empty($_FILES['gallery']['name'][0])) {
                $gallery_upload_dir = '../assets/images/gallery/';
                if (!is_dir($gallery_upload_dir))
                    mkdir($gallery_upload_dir, 0777, true);

                foreach ($_FILES['gallery']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['gallery']['error'][$key] === 0) {
                        $g_filename = time() . '_g_' . basename($_FILES['gallery']['name'][$key]);
                        if (move_uploaded_file($tmp_name, $gallery_upload_dir . $g_filename)) {
                            $g_path = 'assets/images/gallery/' . $g_filename;
                            $stmt_g = $pdo->prepare("INSERT INTO property_images (property_id, image_path) VALUES (?, ?)");
                            $stmt_g->execute([$property_id, $g_path]);
                        }
                    }
                }
            }

            $pdo->commit();
            header("Location: add_property.php?msg=success");
            exit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (isset($filename) && file_exists($upload_dir . $filename)) {
                unlink($upload_dir . $filename);
            }
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Property | LuxeEstate Admin</title>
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
                <a href="manage_properties.php" class="p-2 hover:bg-gray-100 rounded-xl md:hidden">
                    <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                <h1 class="text-lg font-bold text-gray-900">Add Property</h1>
            </div>
            <button form="propertyForm" type="submit"
                class="bg-blue-600 text-white px-5 py-2 rounded-xl font-bold text-sm shadow-lg shadow-blue-500/20 hover:bg-blue-700 active:scale-95 transition-all">
                Publish
            </button>
        </header>

        <main class="flex flex-1 flex-col overflow-y-auto bg-gradient-to-br from-slate-50 via-white to-blue-50/40 p-3 md:p-8 custom-scrollbar">
            <div class="mx-auto w-full max-w-5xl py-3 md:py-6">
                <div class="mb-6 hidden md:block">
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Create a new listing</h2>
                    </div>
                <?php if ($error): ?>
                    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700 shadow-sm" role="alert">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h16.9a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" /></svg>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['msg']) && $_GET['msg'] === 'success'): ?>
                    <div id="successMessage"
                        class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-700 shadow-sm transition-opacity duration-500" role="status">
                        Property added successfully!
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

                <form id="propertyForm" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 gap-5 pb-20 lg:grid-cols-2 lg:gap-6">
                    <!-- General Details -->
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5 transition-shadow hover:shadow-md md:p-7 space-y-5">
                        <h2
                            class="flex items-center gap-3 text-sm font-bold tracking-tight text-slate-900">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6" /></svg>
                            </span>
                            <span><span class="block">Basic information</span><span class="mt-0.5 block text-xs font-normal text-slate-500">Name and location</span></span>
                        </h2>

                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Property
                                Title</label>
                            <input type="text" name="title" required placeholder="Luxury Apartment"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-blue-500/20 outline-none transition-all text-sm font-medium">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Category</label>
                                <select name="category"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm font-medium appearance-none cursor-pointer">
                                    <option value="Living">Living</option>
                                    <option value="Office">Office</option>
                                    <option value="Working">Working</option>
                                    <option value="Guest House">Guest House</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Type</label>
                                <select name="property_type"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm font-medium appearance-none cursor-pointer">
                                    <option value="Luxury">Luxury</option>
                                    <option value="Modern">Modern</option>
                                    <option value="New">New</option>
                                    <option value="Old">Old</option>
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label
                                class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Location</label>
                            <input type="text" name="location" required placeholder="Addis Ababa"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-blue-500/20 outline-none transition-all text-sm font-medium">
                        </div>
                    </div>

                    <!-- Pricing & Stats -->
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5 transition-shadow hover:shadow-md md:p-7 space-y-5">
                        <h2
                            class="flex items-center gap-3 text-sm font-bold tracking-tight text-slate-900">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-2.2 0-4 .9-4 2s1.8 2 4 2 4 .9 4 2-1.8 2-4 2m0-10V5m0 14v-3m9-4a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                            </span>
                            <span><span class="block">Pricing & details</span><span class="mt-0.5 block text-xs font-normal text-slate-500">Status, area, and features</span></span>
                        </h2>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Status</label>
                                <select name="status"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none text-sm font-medium appearance-none cursor-pointer">
                                    <option value="For Sale">For Sale</option>
                                    <option value="For Rent">For Rent</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Area
                                    (M²)</label>
                                <input type="text" name="sqft" required placeholder="250"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all text-sm font-medium">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Price</label>
                                <input type="text" name="price" required placeholder="50,000"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all text-sm font-medium">
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Suffix</label>
                                <select name="price_suffix"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none text-sm font-medium appearance-none cursor-pointer">
                                    <option value="">Full Payment</option>
                                    <option value="/month">/Month</option>
                                    <option value="/year">/Year</option>
                                    <option value="/day">/Day</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Beds</label>
                                <input type="number" name="beds" placeholder="-"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all text-sm font-medium text-center">
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Baths</label>
                                <input type="number" name="baths" placeholder="-"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all text-sm font-medium text-center">
                            </div>
                        </div>
                    </div>

                    <!-- Media Section -->
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5 transition-shadow hover:shadow-md md:p-7 space-y-5">
                        <h2
                            class="flex items-center gap-3 text-sm font-bold tracking-tight text-slate-900">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm0 12 5-5 4 4 3-3 6 6M8.5 9.5h.01" /></svg>
                            </span>
                            <span><span class="block">Photos & gallery</span><span class="mt-0.5 block text-xs font-normal text-slate-500">Choose a cover and extra images</span></span>
                        </h2>

                        <div class="space-y-4">
                            <div class="space-y-2">
                                <label class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Main
                                    Cover</label>
                                <div id="coverPreview"
                                    class="relative group h-40 bg-gray-50 rounded-2xl border-2 border-dashed border-gray-100 flex items-center justify-center overflow-hidden transition-all hover:bg-gray-100 hover:border-blue-400 cursor-pointer">
                                    <div id="coverPlaceholder" class="text-center">
                                        <svg class="w-8 h-8 text-gray-300 mx-auto" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 4v16m8-8H4" />
                                        </svg>
                                        <p class="text-[8px] font-bold text-gray-400 uppercase mt-1">Tap to add cover
                                        </p>
                                    </div>
                                    <img id="coverImg" class="hidden absolute inset-0 w-full h-full object-contain bg-gray-100">
                                    <input type="file" id="mainImageInput" name="image" required
                                        accept="image/jpeg,image/png,image/gif,image/webp"
                                        class="absolute inset-0 opacity-0 cursor-pointer">
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Gallery</label>
                                <div id="galleryContainer" class="grid grid-cols-4 sm:grid-cols-5 gap-2">
                                    <div id="addGalleryBtn"
                                        class="relative aspect-square bg-gray-50 rounded-xl border-2 border-dashed border-gray-100 flex items-center justify-center cursor-pointer hover:bg-indigo-50 hover:border-indigo-400 transition-all">
                                        <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 4v16m8-8H4" />
                                        </svg>
                                        <input type="file" id="galleryInput" multiple accept="image/*"
                                            class="absolute inset-0 opacity-0 cursor-pointer">
                                    </div>
                                </div>
                                <p class="text-[9px] text-gray-400 italic px-1">Selected images will appear here. Tap to
                                    remove.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5 transition-shadow hover:shadow-md md:p-7 space-y-5">
                        <h2
                            class="flex items-center gap-3 text-sm font-bold tracking-tight text-slate-900">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 16v.01M12 12a2 2 0 1 0-2-2m2 10a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z" /></svg>
                            </span>
                            <span><span class="block">Description</span><span class="mt-0.5 block text-xs font-normal text-slate-500">Help visitors understand the property</span></span>
                        </h2>
                        <textarea name="description" rows="5" placeholder="Write a catchy description..."
                            class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-amber-500/20 outline-none resize-none text-sm font-medium"></textarea>
                    </div>

                    <!-- Form Buttons -->
                    <div class="flex gap-3 pt-1 lg:col-span-2 lg:justify-end">
                        <a href="manage_properties.php"
                            class="flex-1 rounded-2xl border border-slate-200 bg-white px-6 py-3.5 text-center text-sm font-bold text-slate-600 shadow-sm transition hover:bg-slate-50 active:scale-[0.98] lg:flex-none">
                            Cancel
                        </a>
                        <button type="submit"
                            class="flex-[2] rounded-2xl bg-gradient-to-r from-blue-700 to-indigo-600 px-8 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:shadow-xl active:scale-[0.98] lg:flex-none">
                            Publish property
                        </button>
                    </div>
                </form>
            </div>
            <?php include 'includes/footer.php'; ?>
        </main>

    </div>

    <script>
        // Main Cover Image Preview
        const mainInput = document.getElementById('mainImageInput');
        const coverImg = document.getElementById('coverImg');
        const coverPlaceholder = document.getElementById('coverPlaceholder');

        mainInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    coverImg.src = event.target.result;
                    coverImg.classList.remove('hidden');
                    coverPlaceholder.classList.add('hidden');
                }
                reader.readAsDataURL(file);
            }
        });

        // Telegram-Style Multiple Image Selection
        const galleryInput = document.getElementById('galleryInput');
        const galleryContainer = document.getElementById('galleryContainer');
        const propertyForm = document.getElementById('propertyForm');
        let selectedFiles = [];

        galleryInput.addEventListener('change', function (e) {
            const files = Array.from(e.target.files);
            files.forEach(file => {
                // Avoid duplicates
                if (!selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                    selectedFiles.push(file);
                    addFilePreview(file);
                }
            });
            updateFinalFiles();
            galleryInput.value = ''; // Reset input
        });

        function addFilePreview(file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const div = document.createElement('div');
                div.className = 'relative aspect-square rounded-xl overflow-hidden group cursor-pointer border border-gray-50 shadow-sm animate-fade-in';
                div.innerHTML = `
                    <img src="${e.target.result}" class="w-full h-full object-contain bg-gray-100">
                    <div class="absolute inset-0 bg-red-600/60 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </div>
                `;
                div.onclick = () => {
                    selectedFiles = selectedFiles.filter(f => f !== file);
                    div.remove();
                    updateFinalFiles();
                };
                galleryContainer.appendChild(div);
            };
            reader.readAsDataURL(file);
        }

        function updateFinalFiles() {
            const dt = new DataTransfer();
            selectedFiles.forEach(file => dt.items.add(file));

            let finalInput = document.getElementById('finalGalleryInput');
            if (!finalInput) {
                finalInput = document.createElement('input');
                finalInput.type = 'file';
                finalInput.id = 'finalGalleryInput';
                finalInput.name = 'gallery[]';
                finalInput.multiple = true;
                finalInput.classList.add('hidden');
                propertyForm.appendChild(finalInput);
            }
            finalInput.files = dt.files;
        }
    </script>
</body>

</html>