<?php
require_once 'includes/company_mode.php';
session_start();
require_once '../admin/includes/db.php';
require_once 'includes/property_image_upload.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$prop_id = $_GET['id'] ?? null;

if (!$prop_id) {
    header("Location: index.php");
    exit();
}

// Fetch property and verify ownership
$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND user_id = ?");
$stmt->execute([$prop_id, $user_id]);
$property = $stmt->fetch();

if (!$property) {
    die("Property not found or access denied.");
}

$error = '';
$success = '';

// Handle Gallery Image Deletion
if (isset($_GET['delete_image'])) {
    $img_id = $_GET['delete_image'];
    $stmt = $pdo->prepare("SELECT image_path FROM property_images WHERE id = ? AND property_id = ?");
    $stmt->execute([$img_id, $prop_id]);
    $img = $stmt->fetch();

    if ($img) {
        $file_path = '../' . $img['image_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $stmt = $pdo->prepare("DELETE FROM property_images WHERE id = ?");
        $stmt->execute([$img_id]);
        header("Location: edit_property.php?id=$prop_id&msg=img_deleted");
        exit();
    }
}

// Fetch Gallery Images
$stmt_g = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ?");
$stmt_g->execute([$prop_id]);
$gallery = $stmt_g->fetchAll();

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

    $image_path = $property['image'];
    $uploadedImages = [];
    try {
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $image_path = save_property_image($_FILES['image'], 'cover');
            $uploadedImages[] = $image_path;
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE properties SET title=?, location=?, price=?, price_suffix=?, status=?, category=?, property_type=?, is_new=?, beds=?, baths=?, sqft=?, description=?, image=? WHERE id=? AND user_id=?");
        $stmt->execute([$title, $location, $price, $price_suffix, $status, $category, $property_type, $is_new, $beds, $baths, $sqft, $description, $image_path, $prop_id, $user_id]);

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
                $stmt_g = $pdo->prepare("INSERT INTO property_images (property_id, image_path) VALUES (?, ?)");
                $stmt_g->execute([$prop_id, $galleryPath]);
            }
        }

        $pdo->commit();
        header("Location: index.php?msg=updated");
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
        error_log('Property update database error: ' . $e->getMessage());
        $error = 'The property could not be updated. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Property | LuxeEstate Member</title>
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
            <div class="max-w-7xl mx-auto w-full flex items-center justify-between">
                <div>
                    <h1 class="mobile-title text-xl md:text-2xl font-bold text-gray-900">Edit Property</h1>
                    <p class="mobile-subtitle text-xs text-gray-400">Update your listing details</p>
                </div>
                <a href="index.php"
                    class="text-xs md:text-sm font-bold text-gray-500 hover:text-blue-600 transition-colors flex items-center gap-1 md:gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span class="hidden sm:inline">Dashboard</span>
                </a>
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
                    class="bg-white rounded-2xl md:rounded-[2.5rem] shadow-sm p-4 md:p-12 border border-gray-100 mb-10 md:mb-20">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-8">

                        <div class="md:col-span-2">
                            <label class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Property
                                Title</label>
                            <input type="text" name="title" value="<?= htmlspecialchars($property['title']) ?>" required
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                        </div>

                        <div>
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Category</label>
                            <select name="category"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer text-gray-700">
                                <option value="Living" <?= $property['category'] === 'Living' ? 'selected' : ''; ?>>Living
                                    / Residential</option>
                                <option value="Office" <?= $property['category'] === 'Office' ? 'selected' : ''; ?>>Office
                                    Space</option>
                                <option value="Working" <?= $property['category'] === 'Working' ? 'selected' : ''; ?>>
                                    Working</option>
                                <option value="Guest House" <?= $property['category'] === 'Guest House' ? 'selected' : ''; ?>>Guest House</option>
                            </select>
                        </div>

                        <div>
                            <label class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Style /
                                Type</label>
                            <select name="property_type"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer text-gray-700">
                                <option value="Luxury" <?= $property['property_type'] === 'Luxury' ? 'selected' : ''; ?>>
                                    Luxury</option>
                                <option value="Modern" <?= $property['property_type'] === 'Modern' ? 'selected' : ''; ?>>
                                    Modern</option>
                                <option value="New" <?= $property['property_type'] === 'New' ? 'selected' : ''; ?>>New
                                </option>
                                <option value="Old" <?= $property['property_type'] === 'Old' ? 'selected' : ''; ?>>Old
                                </option>
                            </select>
                        </div>

                        <div>
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Status</label>
                            <select name="status"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer text-gray-700">
                                <option value="For Sale" <?= $property['status'] === 'For Sale' ? 'selected' : ''; ?>>For
                                    Sale</option>
                                <option value="For Rent" <?= $property['status'] === 'For Rent' ? 'selected' : ''; ?>>For
                                    Rent</option>
                            </select>
                        </div>

                        <div class="flex items-center gap-3 bg-gray-50 border border-gray-100 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4">
                            <input type="checkbox" name="is_new" id="is_new" <?= $property['is_new'] ? 'checked' : ''; ?>
                                class="w-4 h-4 md:w-5 md:h-5 text-blue-600 rounded focus:ring-blue-500 border-gray-300">
                            <label for="is_new" class="text-xs md:text-sm font-bold text-gray-500 cursor-pointer">Mark as "New"
                                Listing</label>
                        </div>

                        <div class="grid grid-cols-2 gap-3 md:gap-4">
                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Price</label>
                                <input type="text" name="price" value="<?= htmlspecialchars($property['price']) ?>"
                                    required
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                            </div>
                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Suffix</label>
                                <select name="price_suffix"
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer text-gray-700">
                                    <option value="" <?= $property['price_suffix'] === '' ? 'selected' : ''; ?>>None (For
                                        Sale)</option>
                                    <option value="/month" <?= $property['price_suffix'] === '/month' ? 'selected' : ''; ?>>Per
                                        Month</option>
                                    <option value="/year" <?= $property['price_suffix'] === '/year' ? 'selected' : ''; ?>>
                                        Per
                                        Year</option>
                                    <option value="/day" <?= $property['price_suffix'] === '/day' ? 'selected' : ''; ?>>Per
                                        Day</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Location</label>
                            <input type="text" name="location" value="<?= htmlspecialchars($property['location']) ?>"
                                required
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                        </div>

                        <div class="grid grid-cols-3 gap-2 md:gap-3">
                            <div>
                                <label
                                    class="mobile-label block text-[9px] md:text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Beds</label>
                                <input type="number" name="beds" value="<?= $property['beds'] ?>" placeholder="Opt"
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-3 md:px-4 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                            <div>
                                <label
                                    class="mobile-label block text-[9px] md:text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Baths</label>
                                <input type="number" name="baths" value="<?= $property['baths'] ?>"
                                    placeholder="Opt"
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-3 md:px-4 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                            <div>
                                <label
                                    class="mobile-label block text-[9px] md:text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Area
                                    [m<sup>2</sup>]</label>
                                <input type="text" name="sqft" value="<?= htmlspecialchars($property['sqft']) ?>"
                                    required
                                    class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-3 md:px-4 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-all">
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3">Description</label>
                            <textarea name="description" rows="4"
                                class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none transition-all"><?= htmlspecialchars($property['description']) ?></textarea>
                        </div>

                        <!-- Cover Image -->
                        <div class="md:col-span-2">
                            <label
                                class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3 text-blue-600">Property
                                Cover Image</label>
                            <div
                                class="relative group h-40 md:h-64 rounded-xl md:rounded-[2rem] overflow-hidden border-2 border-dashed border-blue-100 hover:border-blue-500 transition-all shadow-inner bg-gray-50">
                                <input type="file" name="image" id="coverInput" accept="image/*"
                                    class="absolute inset-0 opacity-0 cursor-pointer z-10">
                                <img id="coverPreview" src="../<?= htmlspecialchars($property['image']) ?>"
                                    class="w-full h-full object-contain bg-gray-100">
                                <div
                                    class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                    <div class="text-center">
                                        <svg class="w-6 h-6 md:w-8 md:h-8 text-white mx-auto mb-2" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                        </svg>
                                        <span class="text-white font-bold text-xs md:text-sm">Replace Cover Image</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Gallery Section -->
                        <div class="md:col-span-2 mt-2 md:mt-4">
                            <label class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 md:mb-6">Gallery
                                Collection</label>

                            <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 md:gap-4 mb-4 md:mb-8">
                                <?php foreach ($gallery as $img): ?>
                                    <div
                                        class="relative group h-20 md:h-32 rounded-xl md:rounded-2xl overflow-hidden border border-gray-100 shadow-sm animate-in zoom-in duration-300">
                                        <img src="../<?= htmlspecialchars($img['image_path']) ?>"
                                            class="w-full h-full object-contain bg-gray-100">
                                        <div
                                            class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center backdrop-blur-[2px]">
                                            <a href="?id=<?= $prop_id ?>&delete_image=<?= $img['id'] ?>"
                                                onclick="return confirm('Permanently remove this image?')"
                                                class="p-2 md:p-2.5 bg-red-500 text-white rounded-lg md:rounded-xl hover:bg-red-600 transition-all transform hover:scale-110">
                                                <svg class="w-3 h-3 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div
                                class="bg-blue-50/30 border-2 border-dashed border-blue-200 rounded-xl md:rounded-[2rem] p-6 md:p-10 text-center hover:bg-blue-50 hover:border-blue-400 transition-all relative group cursor-pointer">
                                <input type="file" name="gallery[]" multiple accept="image/*"
                                    class="absolute inset-0 opacity-0 cursor-pointer">
                                <div class="text-blue-500">
                                    <div
                                        class="w-10 h-10 md:w-12 md:h-12 bg-white rounded-xl md:rounded-2xl flex items-center justify-center mx-auto mb-3 md:mb-4 shadow-sm group-hover:scale-110 transition-transform">
                                        <svg class="w-5 h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 4v16m8-8H4" />
                                        </svg>
                                    </div>
                                    <p class="font-bold text-xs md:text-sm tracking-tight">Add Gallery Images</p>
                                    <p class="text-[9px] md:text-[10px] font-bold uppercase tracking-widest opacity-60 mt-1">PNG, JPG
                                        up to 10MB</p>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="mt-6 md:mt-12 pt-4 md:pt-10 border-t border-gray-50 flex flex-row justify-end gap-3 md:gap-4">
                        <a href="index.php"
                            class="flex-1 md:flex-none px-6 md:px-10 py-3 md:py-5 rounded-xl md:rounded-2xl bg-red-500 text-white font-bold hover:bg-red-600 transition-all text-center text-sm">Cancel</a>
                        <button type="submit"
                            class="flex-1 md:flex-none px-6 md:px-10 py-3 md:py-5 rounded-xl md:rounded-2xl bg-blue-600 text-white font-bold shadow-lg md:shadow-xl shadow-blue-500/20 hover:bg-blue-700 transition-all text-center text-sm">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('coverInput').onchange = function (evt) {
            const [file] = this.files;
            if (file) {
                document.getElementById('coverPreview').src = URL.createObjectURL(file);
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

<script>
    document.getElementById('coverInput').onchange = function (evt) {
        const [file] = this.files;
        if (file) {
            document.getElementById('coverPreview').src = URL.createObjectURL(file);
        }
    }
</script>
</body>

</html>