<?php
require_once 'includes/company_mode.php';
session_start();
require_once '../admin/includes/db.php';
require_once 'includes/property_image_upload.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=add_property.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $error = 'The uploaded form is too large for the server. Reduce the image size and try again.';
    }

    $title = trim($_POST['title'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $price_suffix = $_POST['price_suffix'] ?? '';
    $status = $_POST['status'] ?? '';
    $category = $_POST['category'] ?? '';
    $property_type = $_POST['property_type'] ?? '';
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $beds = !empty($_POST['beds']) ? $_POST['beds'] : null;
    $baths = !empty($_POST['baths']) ? $_POST['baths'] : null;
    $sqft = trim($_POST['sqft'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $user_id = $_SESSION['user_id']; // Current logged in user

    $uploadedImages = [];
    if ($error === '') {
        try {
            $image_path = save_property_image($_FILES['image'] ?? [], 'cover');
            $uploadedImages[] = $image_path;

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO properties (user_id, title, location, price, price_suffix, status, category, property_type, is_new, beds, baths, sqft, description, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $title, $location, $price, $price_suffix, $status, $category, $property_type, $is_new, $beds, $baths, $sqft, $description, $image_path]);
            $property_id = $pdo->lastInsertId();

            if (isset($_FILES['gallery'])) {
                foreach ($_FILES['gallery']['name'] as $key => $name) {
                    if ($_FILES['gallery']['error'][$key] === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }

                    $galleryFile = [
                        'name' => $name,
                        'tmp_name' => $_FILES['gallery']['tmp_name'][$key],
                        'error' => $_FILES['gallery']['error'][$key],
                        'size' => $_FILES['gallery']['size'][$key],
                    ];
                    $galleryPath = save_property_image($galleryFile, 'gallery');
                    $uploadedImages[] = $galleryPath;
                    $stmt = $pdo->prepare('INSERT INTO property_images (property_id, image_path) VALUES (?, ?)');
                    $stmt->execute([$property_id, $galleryPath]);
                }
            }

            $pdo->commit();
            header("Location: index.php?msg=success");
            exit();
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            remove_property_image_uploads($uploadedImages);
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            remove_property_image_uploads($uploadedImages);
            error_log('Property creation database error: ' . $e->getMessage());
            $error = 'The property could not be saved. Please try again.';
        }
    }

}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Property | LuxeEstate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
        @media (max-width: 768px) {
            .mobile-label {
                font-size: 10px !important;
            }
            .mobile-input {
                font-size: 14px !important;
                padding: 12px !important;
            }
            .mobile-title {
                font-size: 18px !important;
            }
            .mobile-subtitle {
                font-size: 10px !important;
            }
        }
    </style>
</head>

<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300">
        <!-- New Dashboard Header -->
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 p-3 md:p-6 sticky top-0 z-20">
            <div class="max-w-7xl mx-auto w-full">
                <h1 class="mobile-title text-xl md:text-2xl font-bold text-gray-900">Add New Listing</h1>
                <p class="mobile-subtitle text-xs text-gray-400">Share your property with the world</p>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-3 md:p-8 custom-scrollbar pt-16 md:pt-8">
            <div class="max-w-4xl mx-auto pb-20">

                <?php if ($error): ?>
                    <div class="bg-red-50 text-red-600 p-3 rounded-xl mb-4 border border-red-100 text-xs font-medium">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data"
                    class="bg-white rounded-2xl md:rounded-[2.5rem] shadow-sm p-4 md:p-12 border border-gray-100 mb-10 md:mb-20 animate-in fade-in slide-in-from-bottom-4 duration-700">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-8">

                        <!-- Main Info -->
                        <div class="md:col-span-2">
                            <label class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Property
                                Title</label>
                            <input type="text" name="title" required placeholder="Luxury Apartment in Center"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                        </div>

                        <div>
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Category</label>
                            <select name="category"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer text-gray-700">
                                <option value="Living">Living / Residential</option>
                                <option value="Office">Office Space</option>
                                <option value="Working">Working</option>
                                <option value="Guest House">Guest House</option>
                            </select>
                        </div>

                        <div>
                            <label class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Style /
                                Type</label>
                            <select name="property_type"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer text-gray-700">
                                <option value="Luxury">Luxury</option>
                                <option value="Modern">Modern</option>
                                <option value="New">New</option>
                                <option value="Old">Old</option>
                            </select>
                        </div>

                        <div>
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Status</label>
                            <select name="status"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer text-gray-700">
                                <option value="For Sale">For Sale</option>
                                <option value="For Rent">For Rent</option>
                            </select>
                        </div>

                        <div class="flex items-center gap-3 bg-gray-50 border border-gray-100 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4">
                            <input type="checkbox" name="is_new" id="is_new" class="w-4 h-4 md:w-5 md:h-5 text-blue-600 rounded focus:ring-blue-500 border-gray-300">
                            <label for="is_new" class="text-xs md:text-sm font-bold text-gray-500 cursor-pointer">Mark as "New" Listing</label>
                        </div>

                        <div class="grid grid-cols-2 gap-3 md:gap-4">
                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Price</label>
                                <input type="text" name="price" required placeholder="25,000"
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                            </div>
                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Suffix</label>
                                <select name="price_suffix"
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer text-gray-700">
                                    <option value="">None (For Sale)</option>
                                    <option value="/month">Per Month</option>
                                    <option value="/year">Per Year</option>
                                    <option value="/day">Per Day</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Location</label>
                            <input type="text" name="location" required placeholder="City, Area"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                        </div>

                        <!-- Stats -->
                        <div class="col-span-1 grid grid-cols-3 gap-2 md:gap-3">
                            <div>
                                <label
                                    class="mobile-label block text-[9px] md:text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Beds</label>
                                <input type="number" name="beds" placeholder="Opt"
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-3 md:px-4 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                            <div>
                                <label
                                    class="mobile-label block text-[9px] md:text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Baths</label>
                                <input type="number" name="baths" placeholder="Opt"
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-3 md:px-4 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                            <div>
                                <label
                                    class="mobile-label block text-[9px] md:text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Area
                                    [m<sup>2</sup>]</label>
                                <input type="text" name="sqft" required placeholder="2,500"
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-3 md:px-4 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="md:col-span-2">
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Description</label>
                            <textarea name="description" rows="4" placeholder="Detailed property description..."
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none transition-all"></textarea>
                        </div>

                        <!-- Images -->
                        <div class="space-y-4 md:space-y-6">
                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3 text-blue-600">Main
                                    Cover Image</label>
                                <div
                                    class="relative group h-32 md:h-48 bg-blue-50/50 border-2 border-dashed border-blue-200 rounded-2xl md:rounded-3xl overflow-hidden hover:bg-blue-50 transition-all">
                                    <input type="file" name="image" required accept="image/*"
                                        onchange="previewMain(this)"
                                        class="absolute inset-0 opacity-0 cursor-pointer z-10">
                                    <div id="mainPreviewContainer"
                                        class="absolute inset-0 flex items-center justify-center pointer-events-none">
                                        <div class="text-center">
                                            <svg class="w-8 h-8 md:w-10 md:h-10 text-blue-400 mx-auto mb-2" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                            </svg>
                                            <p class="text-[9px] md:text-[10px] font-bold text-blue-500 uppercase">Upload Cover</p>
                                        </div>
                                    </div>
                                    <img id="mainPreview" class="hidden w-full h-full object-contain bg-gray-100">
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4 md:space-y-6 text-center">
                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Gallery
                                    Images</label>
                                <div
                                    class="relative group h-32 md:h-48 bg-gray-50 border-2 border-dashed border-gray-200 rounded-2xl md:rounded-3xl flex items-center justify-center hover:border-blue-400 transition-all">
                                    <input type="file" name="gallery[]" multiple accept="image/*"
                                        class="absolute inset-0 opacity-0 cursor-pointer z-10">
                                    <div class="text-center pointer-events-none">
                                        <svg class="w-8 h-8 md:w-10 md:h-10 text-gray-300 mx-auto mb-2" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <p class="text-[9px] md:text-[10px] font-bold text-gray-400 uppercase">Multiple Selection</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="mt-6 md:mt-12 pt-4 md:pt-10 border-t border-gray-50 flex flex-row justify-end gap-3 md:gap-4">
                        <a href="index.php"
                            class="flex-1 md:flex-none px-6 md:px-10 py-3 md:py-5 rounded-xl md:rounded-2xl bg-red-500 text-white font-bold hover:bg-red-600 transition-all inline-block text-center text-sm">Cancel</a>
                        <button type="submit"
                            class="flex-1 md:flex-none px-6 md:px-10 py-3 md:py-5 rounded-xl md:rounded-2xl bg-blue-600 text-white font-bold shadow-lg md:shadow-xl shadow-blue-500/30 hover:bg-blue-700 transition-all text-center text-sm">
                            Publish
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function previewMain(input) {
            const preview = document.getElementById('mainPreview');
            const container = document.getElementById('mainPreviewContainer');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                    container.classList.add('hidden');
                }
                reader.readAsDataURL(input.files[0]);
            }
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
    </style>
</body>

</html>