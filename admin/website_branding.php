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
    'header_background' => '#212450',
    'header_text' => '#ffffff',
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
    } elseif (isset($_POST['reset_branding_colors'])) {
        try {
            $resetStatement = $pdo->prepare(
                'INSERT INTO site_settings (id, header_background, header_text, footer_background, footer_text)
                 VALUES (1, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    header_background = VALUES(header_background),
                    header_text = VALUES(header_text),
                    footer_background = VALUES(footer_background),
                    footer_text = VALUES(footer_text)'
            );
            $resetStatement->execute([
                $defaults['header_background'],
                $defaults['header_text'],
                $defaults['footer_background'],
                $defaults['footer_text'],
            ]);
            header('Location: website_branding.php?msg=colors_reset');
            exit();
        } catch (PDOException $e) {
            error_log('Website branding color reset failed: ' . $e->getMessage());
            $error = 'The header and footer colors could not be reset. Please try again.';
        }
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
                } elseif (($upload['size'] ?? 0) > 10 * 1024 * 1024) {
                    $error = 'The logo must be 10 MB or smaller.';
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
    <main class="flex min-h-screen min-w-0 flex-1 flex-col pt-16 md:ml-64 md:pt-0">
        <header class="sticky top-16 z-30 flex h-20 shrink-0 items-center border-b border-gray-100 bg-white/80 p-4 backdrop-blur md:top-0 md:px-8">
            <h1 class="text-xl font-bold text-gray-900">Website Branding</h1>
        </header>
        <div class="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">Website branding saved successfully.</div>
            <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'colors_reset'): ?>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">Header and footer colors were reset to defaults. The property search, About cards, and floating contact button now use the default header colors.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['branding_csrf_token']) ?>">
                <input type="hidden" name="MAX_FILE_SIZE" value="10485760">
                <div class="grid gap-5 md:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">Website name
                        <input name="site_name" maxlength="80" required value="<?= htmlspecialchars($settings['site_name']) ?>" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                    </label>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700" for="logo">Logo image <span class="font-normal text-slate-400">(PNG, JPEG, or WebP; up to 10 MB)</span></label>
                        <?php if (!empty($settings['logo_path'])): ?>
                            <div class="mt-3 flex flex-wrap items-center gap-4 rounded-xl bg-slate-50 p-4">
                                <img src="../<?= htmlspecialchars($settings['logo_path']) ?>" alt="Current website logo" class="h-16 max-w-48 object-contain">
                                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_logo" value="1" data-confirm-message="Remove the current website logo? This change will be saved when you submit the form." class="rounded border-slate-300"> Remove current logo</label>
                            </div>
                        <?php endif; ?>
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" class="mt-3 block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    </div>
                </div>
                <div class="grid gap-4">
                    <?php foreach ([
                        'Header' => [
                            'header_background' => 'Background color',
                            'header_text' => 'Text color',
                        ],
                        'Footer' => [
                            'footer_background' => 'Background color',
                            'footer_text' => 'Text color',
                        ],
                    ] as $section => $colors): ?>
                        <fieldset class="rounded-xl border border-slate-200 p-4">
                            <legend class="px-1 text-sm font-bold text-slate-800"><?= htmlspecialchars($section) ?> colors</legend>
                            <div class="grid grid-cols-2 gap-3">
                                <?php foreach ($colors as $field => $label): ?>
                                    <label class="block text-sm font-semibold text-slate-700"><?= htmlspecialchars($label) ?>
                                        <span class="mt-1 flex items-center gap-3 rounded-xl border border-slate-300 px-3 py-2">
                                            <input name="<?= htmlspecialchars($field) ?>" type="color" value="<?= htmlspecialchars($settings[$field]) ?>" data-branding-color required class="h-10 w-14 cursor-pointer rounded border-0 bg-transparent p-0">
                                            <span data-color-value="<?= htmlspecialchars($field) ?>" class="font-mono text-sm font-normal text-slate-500"><?= htmlspecialchars($settings[$field]) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endforeach; ?>
                </div>
                <div class="flex flex-nowrap gap-3 border-t border-slate-100 pt-5">
                    <button type="button" id="reset-branding-colors" class="min-w-0 flex-1 rounded-xl bg-amber-500 px-2 py-3 text-xs font-semibold text-white transition hover:bg-amber-600 focus:outline-none focus:ring-4 focus:ring-amber-200 sm:px-5 sm:text-sm">
                        <span class="sm:hidden">Reset defaults</span>
                        <span class="hidden sm:inline">Reset colors to defaults</span>
                    </button>
                    <button type="submit" class="min-w-0 flex-1 rounded-xl bg-blue-600 px-2 py-3 text-xs font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200 sm:px-6 sm:text-sm">Save Branding</button>
                </div>
            </form>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
    <form id="reset-colors-form" method="post" class="hidden">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['branding_csrf_token']) ?>">
        <input type="hidden" name="reset_branding_colors" value="1">
    </form>
    <dialog id="reset-colors-dialog" aria-labelledby="reset-colors-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border-0 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/50">
        <div class="p-5 text-center sm:p-7">
            <div class="mx-auto mb-5 flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h5M5.6 15a7 7 0 1 0 .4-7.5L4 9m8-1v4l3 2" />
                </svg>
            </div>
            <h2 id="reset-colors-title" class="text-lg font-bold">Reset header and footer colors?</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">This resets the four header and footer color fields. The property search, About cards, and floating contact button follow the header colors, so they will reset too. Your website name and logo will not change.</p>
            <div class="mt-7 flex gap-3">
                <button type="button" id="cancel-color-reset" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-100">Cancel</button>
                <button type="button" id="confirm-color-reset" class="min-w-0 flex-1 rounded-xl bg-blue-600 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">Reset colors</button>
            </div>
        </div>
    </dialog>
    <script>
        (() => {
            const resetButton = document.getElementById('reset-branding-colors');
            const dialog = document.getElementById('reset-colors-dialog');
            const cancelButton = document.getElementById('cancel-color-reset');
            const confirmButton = document.getElementById('confirm-color-reset');
            const resetForm = document.getElementById('reset-colors-form');

            resetButton.addEventListener('click', () => dialog.showModal());
            cancelButton.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            confirmButton.addEventListener('click', () => resetForm.requestSubmit());
            document.querySelectorAll('[data-branding-color]').forEach((input) => {
                input.addEventListener('input', () => {
                    document.querySelector(`[data-color-value="${input.name}"]`).textContent = input.value;
                });
            });
        })();
    </script>
</body>
</html>
