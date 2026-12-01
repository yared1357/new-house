<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';
$currentAdmin = require_admin($pdo, true);

if (empty($_SESSION['about_csrf_token'])) {
    $_SESSION['about_csrf_token'] = bin2hex(random_bytes(32));
}

function save_about_upload($upload, string $prefix, string &$error): ?string
{
    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $temporaryFile = $upload['tmp_name'] ?? null;
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($temporaryFile) || !is_uploaded_file($temporaryFile)) {
        $error = 'The image upload failed. Please choose the image again.';
        return null;
    }
    if (($upload['size'] ?? 0) > 5 * 1024 * 1024) {
        $error = 'Each About image must be 5 MB or smaller.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($temporaryFile);
    $extensions = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime]) || getimagesize($temporaryFile) === false) {
        $error = 'Upload a valid PNG, JPEG, or WebP image.';
        return null;
    }

    $directory = dirname(__DIR__) . '/assets/uploads/about';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        $error = 'The About image directory could not be created.';
        return null;
    }
    if (!is_writable($directory)) {
        $error = 'The About image directory is not writable by the web server.';
        return null;
    }

    $filename = $prefix . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($temporaryFile, $directory . '/' . $filename)) {
        $error = 'The About image could not be saved.';
        return null;
    }

    return 'assets/uploads/about/' . $filename;
}

$defaults = [
    'about_title' => 'A Better Way to Find Your Next Home',
    'about_content' => 'We help people find a home that fits their needs. Contact our team to learn more about our properties and services.',
    'about_image' => 'assets/images/house.jpg',
    'about_title_color' => '#111827',
    'about_content_color' => '#111827',
    'about_alignment' => 'left',
    'about_title_font' => 'serif',
    'about_content_font' => 'sans',
    'about_title_size' => 36,
    'about_content_size' => 16,
    'about_title_bold' => 1,
    'about_title_italic' => 0,
    'about_content_bold' => 0,
    'about_content_italic' => 0,
    'about_vision' => '',
    'about_mission' => '',
    'about_values' => '',
    'about_ceo_name' => '',
    'about_ceo_title' => '',
    'about_ceo_bio' => '',
    'about_ceo_image' => null,
];
$stmt = $pdo->query('SELECT about_title, about_content, about_image, about_title_color, about_content_color, about_alignment, about_title_font, about_content_font, about_title_size, about_content_size, about_title_bold, about_title_italic, about_content_bold, about_content_italic, about_vision, about_mission, about_values, about_ceo_name, about_ceo_title, about_ceo_bio, about_ceo_image FROM site_settings WHERE id = 1');
$settings = array_merge($defaults, $stmt->fetch(PDO::FETCH_ASSOC) ?: []);
if (!is_string($settings['about_content']) || trim($settings['about_content']) === '') {
    $settings['about_content'] = $defaults['about_content'];
}
$fontOptions = [
    'outfit' => ['label' => 'Outfit — modern', 'family' => '"Outfit", sans-serif'],
    'arial' => ['label' => 'Arial — clean', 'family' => 'Arial, sans-serif'],
    'georgia' => ['label' => 'Georgia — classic', 'family' => 'Georgia, serif'],
    'verdana' => ['label' => 'Verdana — readable', 'family' => 'Verdana, sans-serif'],
    'mono' => ['label' => 'Monospace — technical', 'family' => 'monospace'],
    'sans' => ['label' => 'Sans serif — legacy', 'family' => 'Arial, sans-serif'],
    'serif' => ['label' => 'Serif — legacy', 'family' => 'Georgia, serif'],
];
foreach (['about_title_font', 'about_content_font'] as $field) {
    if (!isset($fontOptions[$settings[$field]])) {
        $settings[$field] = $defaults[$field];
    }
}
foreach (['about_title_size' => [20, 56], 'about_content_size' => [12, 24]] as $field => [$minimum, $maximum]) {
    $size = filter_var($settings[$field], FILTER_VALIDATE_INT);
    $settings[$field] = $size !== false && $size >= $minimum && $size <= $maximum ? $size : $defaults[$field];
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $titleInput = $_POST['about_title'] ?? '';
    $contentInput = $_POST['about_content'] ?? '';
    $title = is_string($titleInput) ? trim($titleInput) : '';
    $content = is_string($contentInput) ? trim($contentInput) : '';
    $titleMatches = [];
    $contentMatches = [];
    $titleLength = preg_match_all('/./us', $title, $titleMatches);
    $contentLength = preg_match_all('/./us', $content, $contentMatches);
    $titleColor = $_POST['about_title_color'] ?? '';
    $contentColor = $_POST['about_content_color'] ?? '';
    $alignment = $_POST['about_alignment'] ?? '';
    $titleFont = $_POST['about_title_font'] ?? '';
    $contentFont = $_POST['about_content_font'] ?? '';
    $titleSize = filter_var($_POST['about_title_size'] ?? null, FILTER_VALIDATE_INT);
    $contentSize = filter_var($_POST['about_content_size'] ?? null, FILTER_VALIDATE_INT);
    $titleBold = ($_POST['about_title_bold'] ?? '') === '1' ? 1 : 0;
    $titleItalic = ($_POST['about_title_italic'] ?? '') === '1' ? 1 : 0;
    $contentBold = ($_POST['about_content_bold'] ?? '') === '1' ? 1 : 0;
    $contentItalic = ($_POST['about_content_italic'] ?? '') === '1' ? 1 : 0;
    $optionalLimits = [
        'about_vision' => ['Vision', 3000],
        'about_mission' => ['Mission', 3000],
        'about_values' => ['Values', 3000],
        'about_ceo_name' => ['CEO name', 160],
        'about_ceo_title' => ['CEO title', 160],
        'about_ceo_bio' => ['CEO biography', 3000],
    ];
    $optionalContent = [];
    $optionalContentError = '';
    foreach ($optionalLimits as $field => [$label, $maximum]) {
        $input = $_POST[$field] ?? '';
        if (!is_string($input)) {
            $optionalContentError = 'Enter valid text for ' . strtolower($label) . '.';
            break;
        }
        $value = trim($input);
        $matches = [];
        $length = preg_match_all('/./us', $value, $matches);
        if ($length === false || $length > $maximum) {
            $optionalContentError = $label . ' must be no more than ' . number_format($maximum) . ' characters.';
            break;
        }
        $optionalContent[$field] = $value;
    }

    if (!is_string($csrfToken) || !hash_equals($_SESSION['about_csrf_token'], $csrfToken)) {
        http_response_code(400);
        $error = 'The request could not be verified. Reload the page and try again.';
    } elseif ($title === '' || $titleLength === false || $titleLength > 160) {
        $error = 'Enter an About title of 1 to 160 characters.';
    } elseif ($content === '' || $contentLength === false || $contentLength > 10000) {
        $error = 'Enter About content of 1 to 10,000 characters.';
    } elseif (!is_string($titleColor) || !preg_match('/^#[0-9a-fA-F]{6}$/', $titleColor)
        || !is_string($contentColor) || !preg_match('/^#[0-9a-fA-F]{6}$/', $contentColor)) {
        $error = 'Choose valid colors for the About title and description.';
    } elseif (!is_string($alignment) || !in_array($alignment, ['left', 'center', 'right'], true)) {
        $error = 'Choose a valid text alignment.';
    } elseif (!is_string($titleFont) || !isset($fontOptions[$titleFont])
        || !is_string($contentFont) || !isset($fontOptions[$contentFont])) {
        $error = 'Choose a valid font for the title and description.';
    } elseif ($titleSize === false || $titleSize < 20 || $titleSize > 56
        || $contentSize === false || $contentSize < 12 || $contentSize > 24) {
        $error = 'Choose a title size from 20–56 px and a description size from 12–24 px.';
    } elseif ($optionalContentError !== '') {
        $error = $optionalContentError;
    } else {
        $imagePath = ($_POST['remove_image'] ?? '') === '1'
            ? $defaults['about_image']
            : $settings['about_image'];
        $ceoImagePath = ($_POST['remove_ceo_image'] ?? '') === '1' ? null : $settings['about_ceo_image'];
        $newImagePaths = [];
        $newImagePath = save_about_upload($_FILES['about_image'] ?? null, 'about_', $error);
        if ($newImagePath !== null) {
            $newImagePaths[] = $newImagePath;
            $imagePath = $newImagePath;
        }
        $newCeoImagePath = save_about_upload($_FILES['about_ceo_image'] ?? null, 'ceo_', $error);
        if ($newCeoImagePath !== null) {
            $newImagePaths[] = $newCeoImagePath;
            $ceoImagePath = $newCeoImagePath;
        }

        if ($error === '') {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO site_settings (id, about_title, about_content, about_image, about_title_color, about_content_color, about_alignment, about_title_font, about_content_font, about_title_size, about_content_size, about_title_bold, about_title_italic, about_content_bold, about_content_italic, about_vision, about_mission, about_values, about_ceo_name, about_ceo_title, about_ceo_bio, about_ceo_image)
                     VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        about_title = VALUES(about_title),
                        about_content = VALUES(about_content),
                        about_image = VALUES(about_image),
                        about_title_color = VALUES(about_title_color),
                        about_content_color = VALUES(about_content_color),
                        about_alignment = VALUES(about_alignment),
                        about_title_font = VALUES(about_title_font),
                        about_content_font = VALUES(about_content_font),
                        about_title_size = VALUES(about_title_size),
                        about_content_size = VALUES(about_content_size),
                        about_title_bold = VALUES(about_title_bold),
                        about_title_italic = VALUES(about_title_italic),
                        about_content_bold = VALUES(about_content_bold),
                        about_content_italic = VALUES(about_content_italic),
                        about_vision = VALUES(about_vision),
                        about_mission = VALUES(about_mission),
                        about_values = VALUES(about_values),
                        about_ceo_name = VALUES(about_ceo_name),
                        about_ceo_title = VALUES(about_ceo_title),
                        about_ceo_bio = VALUES(about_ceo_bio),
                        about_ceo_image = VALUES(about_ceo_image)'
                );
                $stmt->execute([
                    $title, $content, $imagePath, $titleColor, $contentColor, $alignment,
                    $titleFont, $contentFont, $titleSize, $contentSize, $titleBold, $titleItalic,
                    $contentBold, $contentItalic,
                    $optionalContent['about_vision'], $optionalContent['about_mission'], $optionalContent['about_values'],
                    $optionalContent['about_ceo_name'], $optionalContent['about_ceo_title'], $optionalContent['about_ceo_bio'],
                    $ceoImagePath,
                ]);

                if ($imagePath !== $settings['about_image']
                    && preg_match('#^assets/uploads/about/about_[a-f0-9]{32}\.(png|jpg|webp)$#', (string) $settings['about_image'])) {
                    $oldImage = dirname(__DIR__) . '/' . $settings['about_image'];
                    if (is_file($oldImage) && !unlink($oldImage)) {
                        error_log('Unable to remove the replaced About image: ' . $oldImage);
                    }
                }
                if ($ceoImagePath !== $settings['about_ceo_image']
                    && preg_match('#^assets/uploads/about/ceo_[a-f0-9]{32}\.(png|jpg|webp)$#', (string) $settings['about_ceo_image'])) {
                    $oldCeoImage = dirname(__DIR__) . '/' . $settings['about_ceo_image'];
                    if (is_file($oldCeoImage) && !unlink($oldCeoImage)) {
                        error_log('Unable to remove the replaced CEO image: ' . $oldCeoImage);
                    }
                }

                header('Location: about.php?msg=saved');
                exit();
            } catch (PDOException $e) {
                foreach ($newImagePaths as $newPath) {
                    $newImage = dirname(__DIR__) . '/' . $newPath;
                    if (is_file($newImage) && !unlink($newImage)) {
                        error_log('Unable to remove an unreferenced About image: ' . $newImage);
                    }
                }
                error_log('About section update failed: ' . $e->getMessage());
                $error = 'The About section could not be saved. Please try again.';
            }
        }

        if ($error !== '') {
            foreach ($newImagePaths as $newPath) {
                $newImage = dirname(__DIR__) . '/' . $newPath;
                if (is_file($newImage) && !unlink($newImage)) {
                    error_log('Unable to remove an unreferenced About image: ' . $newImage);
                }
            }
        }
    }

    $settings['about_title'] = $title;
    $settings['about_content'] = $content;
    $settings['about_title_color'] = is_string($titleColor) && preg_match('/^#[0-9a-fA-F]{6}$/', $titleColor) ? $titleColor : $settings['about_title_color'];
    $settings['about_content_color'] = is_string($contentColor) && preg_match('/^#[0-9a-fA-F]{6}$/', $contentColor) ? $contentColor : $settings['about_content_color'];
    $settings['about_alignment'] = is_string($alignment) && in_array($alignment, ['left', 'center', 'right'], true) ? $alignment : $settings['about_alignment'];
    $settings['about_title_font'] = is_string($titleFont) && isset($fontOptions[$titleFont]) ? $titleFont : $settings['about_title_font'];
    $settings['about_content_font'] = is_string($contentFont) && isset($fontOptions[$contentFont]) ? $contentFont : $settings['about_content_font'];
    $settings['about_title_size'] = $titleSize !== false && $titleSize >= 20 && $titleSize <= 56 ? $titleSize : $settings['about_title_size'];
    $settings['about_content_size'] = $contentSize !== false && $contentSize >= 12 && $contentSize <= 24 ? $contentSize : $settings['about_content_size'];
    $settings['about_title_bold'] = $titleBold;
    $settings['about_title_italic'] = $titleItalic;
    $settings['about_content_bold'] = $contentBold;
    $settings['about_content_italic'] = $contentItalic;
    foreach ($optionalContent ?? [] as $field => $value) {
        $settings[$field] = $value;
    }
    if ($error === '' && isset($imagePath)) {
        $settings['about_image'] = $imagePath;
    }
    if ($error === '' && isset($ceoImagePath)) {
        $settings['about_ceo_image'] = $ceoImagePath;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Section | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Outfit', sans-serif; }</style>
</head>
<body class="flex min-h-screen bg-slate-50">
    <?php include 'includes/sidebar.php'; ?>
    <main class="flex min-h-screen min-w-0 flex-1 flex-col pt-20 md:ml-64 md:pt-0">
        <header class="border-b border-slate-100 bg-white px-5 py-5 md:px-8">
            <h1 class="text-2xl font-bold text-slate-900">About Section</h1>
            <p class="mt-1 text-sm text-slate-500">Update the homepage About content and preview your typography choices.</p>
        </header>
        <div class="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-8">
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">About section saved successfully.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['about_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
                <label class="block text-sm font-semibold text-slate-700">Section title
                    <input name="about_title" maxlength="160" required value="<?= htmlspecialchars($settings['about_title'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                </label>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">Title color
                        <input name="about_title_color" type="color" required value="<?= htmlspecialchars($settings['about_title_color'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block h-12 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-2">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Text alignment
                        <select name="about_alignment" required class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                            <?php foreach (['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $settings['about_alignment'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <?php foreach ([
                        'about_title_font' => ['label' => 'Title font', 'sample' => $settings['about_title']],
                        'about_content_font' => ['label' => 'Description font', 'sample' => 'The quick brown fox jumps over the lazy dog.'],
                    ] as $field => $fontField): ?>
                        <label class="block text-sm font-semibold text-slate-700"><?= $fontField['label'] ?>
                            <select name="<?= $field ?>" data-font-select="<?= $field ?>" required class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                                <?php foreach ($fontOptions as $value => $fontOption): ?>
                                    <option value="<?= $value ?>" data-family="<?= htmlspecialchars($fontOption['family'], ENT_QUOTES, 'UTF-8') ?>" <?= $settings[$field] === $value ? 'selected' : '' ?>><?= $fontOption['label'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span data-font-preview="<?= $field ?>" class="mt-2 block rounded-lg bg-slate-50 p-3 text-lg font-normal"><?= htmlspecialchars($fontField['sample'], ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">
                        Title size <output data-size-output="about_title_size"><?= (int) $settings['about_title_size'] ?> px</output>
                        <input type="range" name="about_title_size" min="20" max="56" step="1" value="<?= (int) $settings['about_title_size'] ?>" data-size-input class="mt-3 block w-full accent-blue-600">
                        <span class="mt-1 flex justify-between text-xs font-normal text-slate-400"><span>Small</span><span>Large</span></span>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Description size <output data-size-output="about_content_size"><?= (int) $settings['about_content_size'] ?> px</output>
                        <input type="range" name="about_content_size" min="12" max="24" step="1" value="<?= (int) $settings['about_content_size'] ?>" data-size-input class="mt-3 block w-full accent-blue-600">
                        <span class="mt-1 flex justify-between text-xs font-normal text-slate-400"><span>Small</span><span>Large</span></span>
                    </label>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <?php foreach ([
                        'about_title_bold' => 'Bold title',
                        'about_title_italic' => 'Italic title',
                        'about_content_bold' => 'Bold description',
                        'about_content_italic' => 'Italic description',
                    ] as $field => $label): ?>
                        <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="<?= $field ?>" value="1" <?= (int) $settings[$field] === 1 ? 'checked' : '' ?> class="rounded border-slate-300">
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <label class="block text-sm font-semibold text-slate-700">Section content
                    <textarea name="about_content" rows="8" maxlength="10000" required class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"><?= htmlspecialchars($settings['about_content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>
                <label class="block text-sm font-semibold text-slate-700">Description color
                    <input name="about_content_color" type="color" required value="<?= htmlspecialchars($settings['about_content_color'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block h-12 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-2">
                </label>
                <div>
                    <label for="about_image" class="block text-sm font-semibold text-slate-700">Section image <span class="font-normal text-slate-500">(PNG, JPEG, or WebP; up to 5 MB)</span></label>
                    <img src="../<?= htmlspecialchars($settings['about_image'], ENT_QUOTES, 'UTF-8') ?>" alt="Current About section image" class="mt-3 h-16 max-w-48 rounded-xl border border-slate-200 object-contain">
                    <?php if ($settings['about_image'] !== $defaults['about_image']): ?>
                        <label class="mt-3 flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300">
                            Use the default image instead
                        </label>
                    <?php endif; ?>
                    <input id="about_image" name="about_image" type="file" accept="image/png,image/jpeg,image/webp" class="mt-3 block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <section class="space-y-5 border-t border-slate-100 pt-6">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Vision, mission & values</h2>
                        <p class="mt-1 text-sm text-slate-500">All fields are optional. Leave a field blank to hide its card from the homepage.</p>
                    </div>
                    <div class="grid gap-5 md:grid-cols-3">
                        <?php foreach ([
                            'about_vision' => ['Vision', 'Describe your long-term vision.', 3000],
                            'about_mission' => ['Mission', 'Describe what your company does and why.', 3000],
                            'about_values' => ['Values', 'Share the principles that guide your company.', 3000],
                        ] as $field => [$label, $placeholder, $maximum]): ?>
                            <label class="block text-sm font-semibold text-slate-700"><?= $label ?> <span class="font-normal text-slate-400">(optional)</span>
                                <textarea name="<?= $field ?>" rows="5" maxlength="<?= $maximum ?>" placeholder="<?= htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"><?= htmlspecialchars((string) $settings[$field], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
                <section class="space-y-5 border-t border-slate-100 pt-6">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">CEO profile</h2>
                        <p class="mt-1 text-sm text-slate-500">Optional. Add any details you want to show. The profile card appears when at least one field is filled.</p>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <label class="block text-sm font-semibold text-slate-700">CEO name <span class="font-normal text-slate-400">(optional)</span>
                            <input name="about_ceo_name" maxlength="160" value="<?= htmlspecialchars((string) $settings['about_ceo_name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Full name" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">Role or title <span class="font-normal text-slate-400">(optional)</span>
                            <input name="about_ceo_title" maxlength="160" value="<?= htmlspecialchars((string) $settings['about_ceo_title'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Chief Executive Officer" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                        </label>
                    </div>
                    <label class="block text-sm font-semibold text-slate-700">CEO biography <span class="font-normal text-slate-400">(optional)</span>
                        <textarea name="about_ceo_bio" rows="4" maxlength="3000" placeholder="A short introduction about the CEO." class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"><?= htmlspecialchars((string) $settings['about_ceo_bio'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </label>
                    <div>
                        <label for="about_ceo_image" class="block text-sm font-semibold text-slate-700">CEO photo <span class="font-normal text-slate-500">(optional; PNG, JPEG, or WebP; up to 5 MB)</span></label>
                        <?php if (!empty($settings['about_ceo_image'])): ?>
                            <img src="../<?= htmlspecialchars($settings['about_ceo_image'], ENT_QUOTES, 'UTF-8') ?>" alt="Current CEO photo" class="mt-3 h-24 w-24 rounded-2xl border border-slate-200 object-cover">
                            <label class="mt-3 flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="remove_ceo_image" value="1" class="rounded border-slate-300">
                                Remove CEO photo
                            </label>
                        <?php endif; ?>
                        <input id="about_ceo_image" name="about_ceo_image" type="file" accept="image/png,image/jpeg,image/webp" class="mt-3 block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    </div>
                </section>
                <div class="flex justify-end border-t border-slate-100 pt-5">
                    <button type="submit" class="rounded-xl bg-blue-600 px-6 py-3 font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">Save About Section</button>
                </div>
            </form>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
</body>
<script>
    document.querySelectorAll('[data-size-input]').forEach((input) => {
        const output = document.querySelector(`[data-size-output="${input.name}"]`);
        const update = () => { output.value = `${input.value} px`; output.textContent = `${input.value} px`; };
        input.addEventListener('input', update);
        update();
    });

    document.querySelectorAll('[data-font-select]').forEach((select) => {
        const preview = document.querySelector(`[data-font-preview="${select.name}"]`);
        const update = () => {
            preview.style.fontFamily = select.selectedOptions[0].dataset.family;
        };
        select.addEventListener('change', update);
        update();
    });
</script>
</html>
