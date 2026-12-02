<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';
require_once '../includes/site_branding.php';
$currentAdmin = require_admin($pdo, true);

if (empty($_SESSION['branding_csrf_token'])) {
    $_SESSION['branding_csrf_token'] = bin2hex(random_bytes(32));
}

$defaults = [
    'site_name' => 'LuxeEstate',
    'logo_path' => null,
    'header_background' => '#ffffff',
    'header_text' => '#111827',
    'footer_background' => '#111827',
    'footer_text' => '#d1d5db',
];
$stmt = $pdo->query('SELECT * FROM site_settings WHERE id = 1');
$settings = array_merge($defaults, $stmt->fetch(PDO::FETCH_ASSOC) ?: []);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['branding_csrf_token'], $csrfToken)) {
        http_response_code(400);
        $error = 'The request could not be verified. Reload the page and try again.';
    } else {
        $siteNameInput = $_POST['site_name'] ?? '';
        $siteName = is_string($siteNameInput) ? trim($siteNameInput) : '';
        $headerBackground = $_POST['header_background'] ?? '';
        $headerText = $_POST['header_text'] ?? '';
        $footerBackground = $_POST['footer_background'] ?? '';
        $footerText = $_POST['footer_text'] ?? '';
        $colorFields = [$headerBackground, $headerText, $footerBackground, $footerText];

        if ($siteName === '' || strlen($siteName) > 80) {
            $error = 'Enter a site name of 1 to 80 characters.';
        } elseif (count(array_filter($colorFields, static fn($color) => is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color))) !== 4) {
            $error = 'Choose a valid color for each branding color field.';
        } elseif ($error === '') {
            $logoPath = $settings['logo_path'];
            $removeLogo = ($_POST['remove_logo'] ?? '') === '1';
            $newLogoPath = null;
            $upload = $_FILES['logo'] ?? null;

            if ($removeLogo) {
                $logoPath = null;
            }

            if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $temporaryFile = $upload['tmp_name'] ?? null;
                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($temporaryFile) || !is_uploaded_file($temporaryFile)) {
                    $error = 'The logo upload failed. Please choose the image again.';
                } elseif (($upload['size'] ?? 0) > 2 * 1024 * 1024) {
                    $error = 'The logo must be 2 MB or smaller.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($upload['tmp_name']);
                    $extensions = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
                    $imageInfo = getimagesize($upload['tmp_name']);
                    if (!isset($extensions[$mime]) || $imageInfo === false) {
                        $error = 'Upload a valid PNG, JPEG, or WebP logo image.';
                    } else {
                        $directory = dirname(__DIR__) . '/assets/uploads/site-branding';
                        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                            $error = 'The logo upload directory could not be created. Check that the web server can write to assets/uploads/site-branding.';
                        } elseif (!is_writable($directory)) {
                            $error = 'The logo upload directory is not writable by the web server. Grant the web server write permission for assets/uploads/site-branding.';
                        } else {
                            $filename = 'logo_' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                            $destination = $directory . '/' . $filename;
                            if (!move_uploaded_file($upload['tmp_name'], $destination)) {
                                $error = 'The logo image could not be saved.';
                            } else {
                                $newLogoPath = 'assets/uploads/site-branding/' . $filename;
                                $logoPath = $newLogoPath;
                            }
                        }
                    }
                }
            }

            if ($error === '') {
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO site_settings (id, site_name, logo_path, header_background, header_text, footer_background, footer_text)
                         VALUES (1, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE
                            site_name = VALUES(site_name),
                            logo_path = VALUES(logo_path),
                            header_background = VALUES(header_background),
                            header_text = VALUES(header_text),
                            footer_background = VALUES(footer_background),
                            footer_text = VALUES(footer_text)'
                    );
                    $stmt->execute([
                        $siteName,
                        $logoPath,
                        $headerBackground,
                        $headerText,
                        $footerBackground,
                        $footerText,
                    ]);
                    header('Location: website_branding.php?msg=saved');
                    exit();
                } catch (PDOException $e) {
                    if ($newLogoPath !== null) {
                        $newLogoFile = dirname(__DIR__) . '/' . $newLogoPath;
                        if (is_file($newLogoFile)) {
                            unlink($newLogoFile);
                        }
                    }
                    error_log('Website branding update failed: ' . $e->getMessage());
                    $error = 'The branding settings could not be saved. Please try again.';
                }
            }
        }
    }
}

if ($error !== '') {
    $settings['site_name'] = is_string($_POST['site_name'] ?? null) ? trim($_POST['site_name']) : $settings['site_name'];
    foreach (['header_background', 'header_text', 'footer_background', 'footer_text'] as $field) {
        $submitted = $_POST[$field] ?? null;
        if (is_string($submitted) && preg_match('/^#[0-9a-fA-F]{6}$/', $submitted)) {
            $settings[$field] = $submitted;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Branding | LuxeEstate Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Outfit', sans-serif; }</style>
</head>
<body class="flex min-h-screen bg-slate-50">
    <?php include 'includes/sidebar.php'; ?>
    <main class="flex min-h-screen min-w-0 flex-1 flex-col pt-20 md:ml-64 md:pt-0">
        <header class="border-b border-slate-100 bg-white px-5 py-5 md:px-8">
            <h1 class="text-2xl font-bold text-slate-900">Website Branding</h1>
             </header>
        <div class="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">Website branding saved successfully.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['branding_csrf_token']) ?>">
                <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
                <div class="grid gap-5 md:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">Website name
                        <input name="site_name" maxlength="80" required value="<?= htmlspecialchars($settings['site_name']) ?>" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                    </label>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700" for="logo">Logo image <span class="font-normal text-slate-400">(PNG, JPEG, or WebP; up to 2 MB)</span></label>
                        <?php if (!empty($settings['logo_path'])): ?>
                            <div class="mt-3 flex flex-wrap items-center gap-4 rounded-xl bg-slate-50 p-4">
                                <img src="../<?= htmlspecialchars($settings['logo_path']) ?>" alt="Current website logo" class="h-16 max-w-48 object-contain">
                                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_logo" value="1" data-confirm-message="Remove the current website logo? This change will be saved when you submit the form." class="rounded border-slate-300"> Remove current logo</label>
                            </div>
                        <?php endif; ?>
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" class="mt-3 block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    </div>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <?php foreach ([
                        'header_background' => 'Header background color',
                        'header_text' => 'Header text color',
                        'footer_background' => 'Footer background color',
                        'footer_text' => 'Footer text color',
                    ] as $field => $label): ?>
                        <label class="block text-sm font-semibold text-slate-700"><?= htmlspecialchars($label) ?>
                            <span class="mt-1 flex items-center gap-3 rounded-xl border border-slate-300 px-3 py-2">
                                <input name="<?= htmlspecialchars($field) ?>" type="color" value="<?= htmlspecialchars($settings[$field]) ?>" required class="h-10 w-14 cursor-pointer rounded border-0 bg-transparent p-0">
                                <span class="font-mono text-sm font-normal text-slate-500"><?= htmlspecialchars($settings[$field]) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p id="footer-contrast-status" class="text-sm text-slate-500" role="status">The selected footer text color is applied exactly across the public footer. Check contrast against the background for readability.</p>
                <div class="flex justify-end border-t border-slate-100 pt-5">
                    <button type="submit" class="rounded-xl bg-blue-600 px-6 py-3 font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">Save Branding</button>
                </div>
            </form>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
    <script>
        (() => {
            const background = document.querySelector('[name="footer_background"]');
            const text = document.querySelector('[name="footer_text"]');
            const status = document.getElementById('footer-contrast-status');
            if (!background || !text || !status) return;

            const luminance = (hex) => {
                const channels = hex.match(/[0-9a-f]{2}/gi)?.map((channel) => parseInt(channel, 16) / 255);
                if (!channels || channels.length !== 3) return 0;
                const linear = channels.map((value) => value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4);
                return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
            };
            const updateContrast = () => {
                const first = luminance(background.value);
                const second = luminance(text.value);
                const ratio = (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
                status.textContent = ratio < 4.5
                    ? `Selected contrast is ${ratio.toFixed(2)}:1. Your exact text color will be used; consider choosing colors with at least 4.5:1 contrast.`
                    : `Selected contrast is ${ratio.toFixed(2)}:1. Your exact footer text color will be used.`;
                status.classList.toggle('text-amber-700', ratio < 4.5);
                status.classList.toggle('text-slate-500', ratio >= 4.5);
            };
            background.addEventListener('input', updateContrast);
            text.addEventListener('input', updateContrast);
            updateContrast();
        })();
    </script>
</body>
</html>
