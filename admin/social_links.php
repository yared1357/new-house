<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';
$currentAdmin = require_admin($pdo, true);
$socialPlatforms = [
    'Facebook',
    'Instagram',
    'X',
    'LinkedIn',
    'YouTube',
    'TikTok',
    'WhatsApp',
    'Telegram',
    'Snapchat',
    'Pinterest',
];

if (empty($_SESSION['social_links_csrf_token'])) {
    $_SESSION['social_links_csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$formId = 0;
$showSocialForm = false;
$platformInput = '';
$urlInput = '';
$successMessages = [
    'added' => 'Social media link added.',
    'updated' => 'Social media link updated.',
    'deleted' => 'Social media link deleted.',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!is_string($csrfToken) || !hash_equals($_SESSION['social_links_csrf_token'], $csrfToken)) {
        http_response_code(400);
        $error = 'The request could not be verified. Reload the page and try again.';
    } elseif ($action === 'delete') {
        if (!$id || $id < 1) {
            $error = 'Choose a valid social media link to delete.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM social_links WHERE id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                $error = 'That social media link could not be found.';
            } else {
                header('Location: social_links.php?msg=deleted');
                exit();
            }
        }
    } elseif (in_array($action, ['add', 'update'], true)) {
        $formId = $action === 'update' && $id ? $id : 0;
        $showSocialForm = true;
        $platformInput = is_string($_POST['platform'] ?? null) ? trim($_POST['platform']) : '';
        $urlInput = is_string($_POST['url'] ?? null) ? trim($_POST['url']) : '';
        $scheme = strtolower((string) parse_url($urlInput, PHP_URL_SCHEME));

        if ($action === 'update' && (!$id || $id < 1)) {
            $error = 'Choose a valid social media link to update.';
        } elseif (!in_array($platformInput, $socialPlatforms, true)) {
            $error = 'Select a supported social media platform.';
        } elseif (strlen($urlInput) > 255 || filter_var($urlInput, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            $error = 'Enter a valid social media URL beginning with http:// or https://.';
        } else {
            if ($action === 'add') {
                $stmt = $pdo->prepare('INSERT INTO social_links (platform, url) VALUES (?, ?)');
                $stmt->execute([$platformInput, $urlInput]);
                header('Location: social_links.php?msg=added');
                exit();
            }

            $stmt = $pdo->prepare('UPDATE social_links SET platform = ?, url = ? WHERE id = ?');
            $stmt->execute([$platformInput, $urlInput, $id]);
            if ($stmt->rowCount() === 0) {
                $check = $pdo->prepare('SELECT id FROM social_links WHERE id = ?');
                $check->execute([$id]);
                if (!$check->fetch()) {
                    $error = 'That social media link could not be found.';
                } else {
                    header('Location: social_links.php?msg=updated');
                    exit();
                }
            } else {
                header('Location: social_links.php?msg=updated');
                exit();
            }
        }
    } else {
        $error = 'Choose a valid social media action.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!$editId || $editId < 1) {
        $error = 'Choose a valid social media link to edit.';
    } else {
        $stmt = $pdo->prepare('SELECT id, platform, url FROM social_links WHERE id = ?');
        $stmt->execute([$editId]);
        $editingLink = $stmt->fetch();
        if (!$editingLink) {
            $error = 'That social media link could not be found.';
        } else {
            $showSocialForm = true;
            $formId = (int) $editingLink['id'];
            $platformInput = $editingLink['platform'];
            foreach ($socialPlatforms as $platform) {
                if (strcasecmp($platform, $platformInput) === 0) {
                    $platformInput = $platform;
                    break;
                }
            }
            $urlInput = $editingLink['url'];
        }
    }
}

$links = $pdo->query('SELECT id, platform, url, updated_at FROM social_links ORDER BY platform, id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Media | Website Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Outfit', sans-serif; }</style>
</head>
<body class="flex min-h-screen bg-slate-50">
    <?php include 'includes/sidebar.php'; ?>
    <main class="flex min-h-screen min-w-0 flex-1 flex-col pt-20 md:ml-64 md:pt-0">
        <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-white px-5 py-5 md:px-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Social Media Links</h1>
            </div>
            <button type="button" id="toggleSocialForm" aria-expanded="<?= $showSocialForm ? 'true' : 'false' ?>"
                aria-controls="socialFormPanel"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-3 font-bold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                <svg id="socialFormToggleIcon" class="h-5 w-5 transition-transform<?= $showSocialForm ? ' rotate-45' : '' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" />
                </svg>
                <span id="socialFormToggleText"><?= $formId ? 'Edit Link' : 'Add Link' ?></span>
            </button>
        </header>

        <div class="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
            <?php if (isset($successMessages[$_GET['msg'] ?? ''])): ?>
                <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    <?= htmlspecialchars($successMessages[$_GET['msg']], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <section id="socialFormPanel" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-7<?= $showSocialForm ? '' : ' hidden' ?>">
                <div class="mb-5">
                    <h2 class="text-lg font-bold text-slate-900"><?= $formId ? 'Edit social media link' : 'Add social media link' ?></h2>
                    <p class="mt-1 text-sm text-slate-500">Choose a platform and add its profile URL. Its footer icon is added automatically.</p>
                </div>
                <form method="post" class="grid gap-4 md:grid-cols-[1fr_2fr_auto] md:items-end">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['social_links_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="<?= $formId ? 'update' : 'add' ?>">
                    <?php if ($formId): ?><input type="hidden" name="id" value="<?= $formId ?>"><?php endif; ?>
                    <label class="block text-sm font-semibold text-slate-700">Social media platform
                        <select name="platform" required class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 font-normal focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/10">
                            <option value="">Choose a platform</option>
                            <?php foreach ($socialPlatforms as $platform): ?>
                                <option value="<?= htmlspecialchars($platform, ENT_QUOTES, 'UTF-8') ?>" <?= $platformInput === $platform ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($platform, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Profile URL
                        <input name="url" type="url" maxlength="255" required value="<?= htmlspecialchars($urlInput, ENT_QUOTES, 'UTF-8') ?>" placeholder="https://www.instagram.com/your-profile" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/10">
                    </label>
                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <?php if ($formId): ?>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.862 4.487 2.651 2.651M7 17l-3 1 1-3L16.5 3.5a2.121 2.121 0 0 1 3 3L7 17z" />
                                <?php else: ?>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5" />
                                <?php endif; ?>
                            </svg>
                            <?= $formId ? 'Save changes' : 'Add link' ?>
                        </button>
                        <?php if ($formId): ?>
                            <a href="social_links.php" class="rounded-xl border border-slate-300 px-4 py-3 font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</a>
                        <?php else: ?>
                            <button type="button" id="cancelSocialForm" class="rounded-xl border border-slate-300 px-4 py-3 font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 md:px-7">
                    <h2 class="font-bold text-slate-900">Configured accounts <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"><?= count($links) ?></span></h2>
                </div>
                <?php if (!$links): ?>
                    <div class="px-5 py-12 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 13a5 5 0 007.07 0l3-3a5 5 0 00-7.07-7.07l-1.72 1.72M14 11a5 5 0 00-7.07 0l-3 3a5 5 0 007.07 7.07l1.72-1.72" />
                            </svg>
                        </div>
                        <p class="font-semibold text-slate-800">No social links added yet</p>
                        <p class="mt-1 text-sm text-slate-500">Add your first profile above to show it in the website footer.</p>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($links as $link): ?>
                            <div class="flex items-center justify-between gap-3 px-5 py-4 md:px-7">
                                <div class="flex min-w-0 flex-1 items-center gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-bold uppercase text-blue-700">
                                        <?= htmlspecialchars(strtoupper(substr(trim($link['platform']), 0, 2)), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900"><?= htmlspecialchars($link['platform'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <a href="<?= htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="block truncate text-sm text-blue-600 hover:underline">
                                            <?= htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center justify-end gap-2">
                                    <a href="social_links.php?edit=<?= (int) $link['id'] ?>" aria-label="Edit <?= htmlspecialchars($link['platform'], ENT_QUOTES, 'UTF-8') ?>" title="Edit link" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.862 4.487 2.651 2.651M7 17l-3 1 1-3L16.5 3.5a2.121 2.121 0 0 1 3 3L7 17z" />
                                        </svg>
                                    </a>
                                    <form method="post" data-confirm-message="Delete this social media link?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['social_links_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $link['id'] ?>">
                                        <button type="submit" aria-label="Delete <?= htmlspecialchars($link['platform'], ENT_QUOTES, 'UTF-8') ?>" title="Delete link" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-red-100 text-red-600 transition hover:border-red-200 hover:bg-red-50 focus:outline-none focus:ring-4 focus:ring-red-100">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3m-12 0h18" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
        <script>
            const socialFormPanel = document.getElementById('socialFormPanel');
            const socialFormToggle = document.getElementById('toggleSocialForm');
            const socialFormToggleIcon = document.getElementById('socialFormToggleIcon');
            const socialFormToggleText = document.getElementById('socialFormToggleText');
            const cancelSocialForm = document.getElementById('cancelSocialForm');

            function setSocialFormOpen(isOpen) {
                socialFormPanel.classList.toggle('hidden', !isOpen);
                socialFormToggle.setAttribute('aria-expanded', String(isOpen));
                socialFormToggleIcon.classList.toggle('rotate-45', isOpen);
                socialFormToggleText.textContent = isOpen ? 'Close Form' : 'Add Link';
            }

            socialFormToggle.addEventListener('click', () => {
                setSocialFormOpen(socialFormPanel.classList.contains('hidden'));
            });
            cancelSocialForm?.addEventListener('click', () => setSocialFormOpen(false));
        </script>
        <?php include 'includes/footer.php'; ?>
    </main>
</body>
</html>
