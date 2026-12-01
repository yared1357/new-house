<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
$stmt->execute([$id]);
$property = $stmt->fetch();

if (!$property) {
    header("Location: manage_properties.php");
    exit();
}

// Security: Prevent admins from editing user properties
if ($property['user_id'] !== null) {
    header("Location: manage_properties.php?error=unauthorized");
    exit();
}

$error = '';
$success = '';

// Handle Gallery Image Deletion
if (isset($_GET['delete_image'])) {
    $img_id = $_GET['delete_image'];
    $stmt = $pdo->prepare("SELECT image_path FROM property_images WHERE id = ?");
    $stmt->execute([$img_id]);
    $img = $stmt->fetch();

    if ($img) {
        $file_path = '../' . $img['image_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $stmt = $pdo->prepare("DELETE FROM property_images WHERE id = ?");
        $stmt->execute([$img_id]);
        header("Location: edit_property.php?id=$id&msg=img_deleted");
        exit();
    }
}

// Fetch Gallery Images
$stmt_g = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ?");
$stmt_g->execute([$id]);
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
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $upload_dir = '../assets/images/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $filename = time() . '_' . basename($_FILES['image']['name']);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
            $image_path = 'assets/images/' . $filename;
        }
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE properties SET title=?, location=?, price=?, price_suffix=?, status=?, category=?, property_type=?, is_new=?, beds=?, baths=?, sqft=?, description=?, image=? WHERE id=?");
        $stmt->execute([$title, $location, $price, $price_suffix, $status, $category, $property_type, $is_new, $beds, $baths, $sqft, $description, $image_path, $id]);

        // Multi-image handling for new uploads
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
                        $stmt_g->execute([$id, $g_path]);
                    }
                }
            }
        }

        $pdo->commit();
        header("Location: manage_properties.php?msg=updated");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Database error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Property | LuxeEstate Admin</title>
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
                <h1 class="text-lg font-bold text-gray-900">Edit Property</h1>
            </div>
            <button form="propertyForm" type="submit"
                class="bg-blue-600 text-white px-5 py-2 rounded-xl font-bold text-sm shadow-lg shadow-blue-500/20 hover:bg-blue-700 active:scale-95 transition-all">
                Update
            </button>
        </header>

        <main class="flex flex-1 flex-col overflow-y-auto p-3 md:p-8 custom-scrollbar pt-2">
            <div class="max-w-2xl mx-auto py-2">
                <?php if ($error): ?>
                    <div class="bg-red-50 text-red-600 p-3 rounded-xl mb-4 border border-red-100 text-xs font-medium">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form id="propertyForm" method="POST" enctype="multipart/form-data" class="space-y-4 pb-20">
                    <!-- Basic Info -->
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-4 md:p-6 space-y-4">
                        <h2
                            class="text-[10px] font-extrabold text-gray-400 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span> General Details
                        </h2>

                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Property
                                Title</label>
                            <input type="text" name="title" required
                                value="<?php echo htmlspecialchars($property['title']); ?>"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-blue-500/20 outline-none transition-all text-sm font-medium">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Category</label>
                                <select name="category"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm font-medium appearance-none cursor-pointer">
                                    <option value="Living" <?php echo $property['category'] === 'Living' ? 'selected' : ''; ?>>Living</option>
                                    <option value="Office" <?php echo $property['category'] === 'Office' ? 'selected' : ''; ?>>Office</option>
                                    <option value="Working" <?php echo $property['category'] === 'Working' ? 'selected' : ''; ?>>Working</option>
                                    <option value="Guest House" <?php echo $property['category'] === 'Guest House' ? 'selected' : ''; ?>>Guest House</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Type</label>
                                <select name="property_type"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm font-medium appearance-none cursor-pointer">
                                    <option value="Luxury" <?php echo $property['property_type'] === 'Luxury' ? 'selected' : ''; ?>>Luxury</option>
                                    <option value="Modern" <?php echo $property['property_type'] === 'Modern' ? 'selected' : ''; ?>>Modern</option>
                                    <option value="New" <?php echo $property['property_type'] === 'New' ? 'selected' : ''; ?>>New</option>
                                    <option value="Old" <?php echo $property['property_type'] === 'Old' ? 'selected' : ''; ?>>Old</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 bg-gray-50 p-3 rounded-2xl border border-gray-100">
                            <input type="checkbox" name="is_new" id="is_new" <?php echo $property['is_new'] ? 'checked' : ''; ?>
                                class="w-5 h-5 text-blue-600 rounded focus:ring-blue-500 border-gray-300 cursor-pointer">
                            <label for="is_new" class="text-xs font-bold text-gray-700 cursor-pointer">Promote as "New
                                Listing"</label>
                        </div>
                    </div>

                    <!-- Pricing & Specs -->
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-4 md:p-6 space-y-4">
                        <h2
                            class="text-[10px] font-extrabold text-gray-400 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Location & Price
                        </h2>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Status</label>
                                <select name="status"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none text-sm font-medium appearance-none cursor-pointer">
                                    <option value="For Sale" <?php echo $property['status'] === 'For Sale' ? 'selected' : ''; ?>>For Sale</option>
                                    <option value="For Rent" <?php echo $property['status'] === 'For Rent' ? 'selected' : ''; ?>>For Rent</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Location</label>
                                <input type="text" name="location" required
                                    value="<?php echo htmlspecialchars($property['location']); ?>"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all text-sm font-medium">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Price</label>
                                <input type="text" name="price" required
                                    value="<?php echo htmlspecialchars($property['price']); ?>"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all text-sm font-medium">
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Suffix</label>
                                <select name="price_suffix"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none text-sm font-medium appearance-none cursor-pointer">
                                    <option value="" <?php echo $property['price_suffix'] === '' ? 'selected' : ''; ?>>
                                        Final Price</option>
                                    <option value="/month" <?php echo $property['price_suffix'] === '/month' ? 'selected' : ''; ?>>/Month</option>
                                    <option value="/year" <?php echo $property['price_suffix'] === '/year' ? 'selected' : ''; ?>>/Year</option>
                                    <option value="/day" <?php echo $property['price_suffix'] === '/day' ? 'selected' : ''; ?>>/Day</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1 text-center block">Beds</label>
                                <input type="number" name="beds" value="<?php echo $property['beds']; ?>"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-3 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none text-sm font-medium text-center">
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1 text-center block">Baths</label>
                                <input type="number" name="baths" value="<?php echo $property['baths']; ?>"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-3 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none text-sm font-medium text-center">
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1 text-center block">Area</label>
                                <input type="text" name="sqft"
                                    value="<?php echo htmlspecialchars($property['sqft']); ?>"
                                    class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-3 py-3 focus:ring-2 focus:ring-emerald-500/20 outline-none text-sm font-medium text-center">
                            </div>
                        </div>
                    </div>

                    <!-- Media -->
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-4 md:p-6 space-y-4">
                        <h2
                            class="text-[10px] font-extrabold text-gray-400 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-purple-500"></span> Photos & Gallery
                        </h2>

                        <div class="space-y-4">
                            <div class="space-y-2">
                                <label class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Main
                                    Cover</label>
                                <div id="coverPreview"
                                    class="relative group h-44 bg-gray-50 rounded-2xl border-2 border-dashed border-gray-100 flex items-center justify-center overflow-hidden transition-all hover:bg-gray-100 hover:border-blue-400 cursor-pointer">
                                    <img id="preview" src="../<?php echo $property['image']; ?>"
                                        class="absolute inset-0 w-full h-full object-contain bg-gray-100">
                                    <div
                                        class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <p class="text-white text-xs font-bold uppercase tracking-wider">Change Cover
                                        </p>
                                    </div>
                                    <input type="file" id="imageInput" name="image" accept="image/*"
                                        class="absolute inset-0 opacity-0 cursor-pointer">
                                </div>
                            </div>

                            <div class="space-y-3">
                                <label
                                    class="text-[10px] font-bold text-gray-500 uppercase tracking-tighter ml-1">Stored
                                    Gallery Images</label>
                                <div class="grid grid-cols-4 sm:grid-cols-5 gap-2">
                                    <?php foreach ($gallery as $img): ?>
                                        <div
                                            class="relative aspect-square rounded-xl overflow-hidden group border border-gray-100">
                                            <img src="../<?php echo htmlspecialchars($img['image_path']); ?>"
                                                class="w-full h-full object-contain bg-gray-100">
                                            <a href="?id=<?= $id ?>&delete_image=<?= $img['id'] ?>"
                                                data-confirm-message="Delete this property image?"
                                                class="absolute inset-0 bg-red-600/60 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest ml-1">Add
                                    New Photos</label>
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
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-4 md:p-6 space-y-4">
                        <h2
                            class="text-[10px] font-extrabold text-gray-400 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span> Description
                        </h2>
                        <textarea name="description" rows="5"
                            class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-4 py-3 focus:ring-2 focus:ring-amber-500/20 outline-none resize-none text-sm font-medium"><?php echo htmlspecialchars($property['description']); ?></textarea>
                    </div>

                    <!-- Buttons -->
                    <div class="flex gap-3 pt-2">
                        <a href="manage_properties.php"
                            class="flex-1 bg-red-600 text-white font-bold py-4 rounded-2xl hover:bg-red-700 transition-all text-center flex items-center justify-center text-sm shadow-lg shadow-red-500/20 active:scale-95">
                            Cancel
                        </a>
                        <button type="submit"
                            class="flex-[2] bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-xl shadow-blue-500/30 hover:bg-blue-700 transition-all active:scale-95 text-sm">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
            <?php include 'includes/footer.php'; ?>
        </main>

    </div>

    <script>
        // Main Image Preview
        document.getElementById('imageInput').onchange = function (evt) {
            const [file] = this.files;
            if (file) {
                const preview = document.getElementById('preview');
                preview.src = URL.createObjectURL(file);
            }
        }

        // Multiple Image Picker (Telegram Style)
        const galleryInput = document.getElementById('galleryInput');
        const galleryContainer = document.getElementById('galleryContainer');
        const propertyForm = document.getElementById('propertyForm');
        let selectedFiles = [];

        galleryInput.addEventListener('change', function (e) {
            const files = Array.from(e.target.files);
            files.forEach(file => {
                if (!selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                    selectedFiles.push(file);
                    addFilePreview(file);
                }
            });
            updateFinalFiles();
            galleryInput.value = '';
        });

        function addFilePreview(file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const div = document.createElement('div');
                div.className = 'relative aspect-square rounded-xl overflow-hidden group cursor-pointer border border-gray-50 animate-fade-in shadow-sm';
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