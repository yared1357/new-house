<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';
$currentAdmin = require_admin($pdo, true);

if (empty($_SESSION['phone_numbers_csrf_token'])) {
    $_SESSION['phone_numbers_csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$formId = 0;
$showPhoneForm = false;
$labelInput = '';
$phoneInput = '';
$successMessages = [
    'added' => 'Phone number added.',
    'updated' => 'Phone number updated.',
    'deleted' => 'Phone number deleted.',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!is_string($csrfToken) || !hash_equals($_SESSION['phone_numbers_csrf_token'], $csrfToken)) {
        http_response_code(400);
        $error = 'The request could not be verified. Reload the page and try again.';
    } elseif ($action === 'delete') {
        if (!$id || $id < 1) {
            $error = 'Choose a valid phone number to delete.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM phone_numbers WHERE id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                $error = 'That phone number could not be found.';
            } else {
                header('Location: phone_numbers.php?msg=deleted');
                exit();
            }
        }
    } elseif (in_array($action, ['add', 'update'], true)) {
        $formId = $action === 'update' && $id ? $id : 0;
        $showPhoneForm = true;
        $labelInput = is_string($_POST['label'] ?? null) ? trim($_POST['label']) : '';
        $phoneRaw = is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '';
        $phoneInput = preg_replace('/[\s().-]/', '', $phoneRaw);

        if ($action === 'update' && (!$id || $id < 1)) {
            $error = 'Choose a valid phone number to update.';
        } elseif (strlen($labelInput) > 100) {
            $error = 'The phone label must be 100 characters or fewer.';
        } elseif (!preg_match('/^\+?[0-9]{7,20}$/', $phoneInput)) {
            $error = 'Enter a valid phone number with 7 to 20 digits.';
        } else {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare('INSERT INTO phone_numbers (label, phone) VALUES (?, ?)');
                    $stmt->execute([$labelInput, $phoneInput]);
                    header('Location: phone_numbers.php?msg=added');
                    exit();
                }

                $stmt = $pdo->prepare('UPDATE phone_numbers SET label = ?, phone = ? WHERE id = ?');
                $stmt->execute([$labelInput, $phoneInput, $id]);
                $check = $pdo->prepare('SELECT id FROM phone_numbers WHERE id = ?');
                $check->execute([$id]);
                if (!$check->fetch()) {
                    $error = 'That phone number could not be found.';
                } else {
                    header('Location: phone_numbers.php?msg=updated');
                    exit();
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'That phone number is already in the list.';
                } else {
                    error_log('Footer phone number save failed: ' . $e->getMessage());
                    $error = 'The phone number could not be saved. Please try again.';
                }
            }
        }
    } else {
        $error = 'Choose a valid phone number action.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!$editId || $editId < 1) {
        $error = 'Choose a valid phone number to edit.';
    } else {
        $stmt = $pdo->prepare('SELECT id, label, phone FROM phone_numbers WHERE id = ?');
        $stmt->execute([$editId]);
        $editingPhone = $stmt->fetch();
        if (!$editingPhone) {
            $error = 'That phone number could not be found.';
        } else {
            $showPhoneForm = true;
            $formId = (int) $editingPhone['id'];
            $labelInput = $editingPhone['label'];
            $phoneInput = $editingPhone['phone'];
        }
    }
}

$phoneNumbers = $pdo->query('SELECT id, label, phone, updated_at FROM phone_numbers ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Footer Phone Numbers | Website Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Outfit', sans-serif; }</style>
</head>
<body class="flex min-h-screen bg-slate-50">
    <?php include 'includes/sidebar.php'; ?>
    <main class="flex min-h-screen min-w-0 flex-1 flex-col pt-20 md:ml-64 md:pt-0">
             <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-white px-5 py-5 md:px-8">
                 <div>
                     <h1 class="text-2xl font-bold text-slate-900">Footer Phone Numbers</h1>
                 </div>
                 <button type="button" id="togglePhoneForm" aria-expanded="<?= $showPhoneForm ? 'true' : 'false' ?>"
                     aria-controls="phoneFormPanel"
                     class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-3 font-bold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                     <svg id="phoneFormToggleIcon" class="h-5 w-5 transition-transform<?= $showPhoneForm ? ' rotate-45' : '' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" />
                     </svg>
                     <span id="phoneFormToggleText"><?= $formId ? 'Edit Phone' : 'Add Phone' ?></span>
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

            <section id="phoneFormPanel" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-7<?= $showPhoneForm ? '' : ' hidden' ?>">
                <div class="mb-5">
                    <h2 class="text-lg font-bold text-slate-900"><?= $formId ? 'Edit phone number' : 'Add phone number' ?></h2>
                    <p class="mt-1 text-sm text-slate-500">Labels are optional. Numbers are displayed as clickable call links.</p>
                </div>
                <form method="post" class="grid gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['phone_numbers_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="<?= $formId ? 'update' : 'add' ?>">
                    <?php if ($formId): ?><input type="hidden" name="id" value="<?= $formId ?>"><?php endif; ?>
                    <label class="block text-sm font-semibold text-slate-700">Label (optional)
                        <input name="label" maxlength="100" value="<?= htmlspecialchars($labelInput, ENT_QUOTES, 'UTF-8') ?>" placeholder="Sales, Main office..." class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/10">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Phone number
                        <input name="phone" type="tel" inputmode="tel" maxlength="24" required value="<?= htmlspecialchars($phoneInput, ENT_QUOTES, 'UTF-8') ?>" placeholder="+251 911 234 567" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/10">
                    </label>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                            <?= $formId ? 'Save changes' : 'Add phone' ?>
                        </button>
                        <?php if ($formId): ?>
                            <a href="phone_numbers.php" class="rounded-xl border border-slate-300 px-4 py-3 font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</a>
                        <?php else: ?>
                            <button type="button" id="cancelPhoneForm" class="rounded-xl border border-slate-300 px-4 py-3 font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 md:px-7">
                    <h2 class="font-bold text-slate-900">Configured phone numbers <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"><?= count($phoneNumbers) ?></span></h2>
                </div>
                <?php if (!$phoneNumbers): ?>
                    <div class="px-5 py-12 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 0 1 2-2h3.3a1 1 0 0 1 .95.68l1.5 4.5a1 1 0 0 1-.5 1.21l-2.26 1.13a11.04 11.04 0 0 0 5.52 5.52l1.13-2.26a1 1 0 0 1 1.21-.5l4.5 1.5a1 1 0 0 1 .68.95V19a2 2 0 0 1-2 2h-1C9.72 21 3 14.28 3 6V5z" />
                            </svg>
                        </div>
                        <p class="font-semibold text-slate-800">No phone numbers added yet</p>
                        <p class="mt-1 text-sm text-slate-500">Add your first number to replace the Quick Links section in the footer.</p>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($phoneNumbers as $phoneNumber): ?>
                            <div class="flex items-center justify-between gap-3 px-5 py-4 md:px-7">
                                <div class="flex min-w-0 flex-1 items-center gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 0 1 2-2h3.3a1 1 0 0 1 .95.68l1.5 4.5a1 1 0 0 1-.5 1.21l-2.26 1.13a11.04 11.04 0 0 0 5.52 5.52l1.13-2.26a1 1 0 0 1 1.21-.5l4.5 1.5a1 1 0 0 1 .68.95V19a2 2 0 0 1-2 2h-1C9.72 21 3 14.28 3 6V5z" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900"><?= htmlspecialchars($phoneNumber['label'] !== '' ? $phoneNumber['label'] : 'Phone', ENT_QUOTES, 'UTF-8') ?></p>
                                        <a href="tel:<?= htmlspecialchars($phoneNumber['phone'], ENT_QUOTES, 'UTF-8') ?>" class="whitespace-nowrap text-sm text-blue-600 hover:underline"><?= htmlspecialchars($phoneNumber['phone'], ENT_QUOTES, 'UTF-8') ?></a>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center justify-end gap-2">
                                    <a href="phone_numbers.php?edit=<?= (int) $phoneNumber['id'] ?>" aria-label="Edit phone number" title="Edit phone number" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.862 4.487 2.651 2.651M7 17l-3 1 1-3L16.5 3.5a2.121 2.121 0 0 1 3 3L7 17z" />
                                        </svg>
                                    </a>
                                    <form method="post" data-confirm-message="Delete this phone number from the website footer?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['phone_numbers_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $phoneNumber['id'] ?>">
                                        <button type="submit" aria-label="Delete phone number" title="Delete phone number" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-red-100 text-red-600 transition hover:border-red-200 hover:bg-red-50 focus:outline-none focus:ring-4 focus:ring-red-100">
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
            const phoneFormPanel = document.getElementById('phoneFormPanel');
            const phoneFormToggle = document.getElementById('togglePhoneForm');
            const phoneFormToggleIcon = document.getElementById('phoneFormToggleIcon');
            const phoneFormToggleText = document.getElementById('phoneFormToggleText');
            const cancelPhoneForm = document.getElementById('cancelPhoneForm');

            function setPhoneFormOpen(isOpen) {
                phoneFormPanel.classList.toggle('hidden', !isOpen);
                phoneFormToggle.setAttribute('aria-expanded', String(isOpen));
                phoneFormToggleIcon.classList.toggle('rotate-45', isOpen);
                phoneFormToggleText.textContent = isOpen ? 'Close Form' : 'Add Phone';
            }

            phoneFormToggle.addEventListener('click', () => {
                setPhoneFormOpen(phoneFormPanel.classList.contains('hidden'));
            });
            cancelPhoneForm?.addEventListener('click', () => setPhoneFormOpen(false));
        </script>
        <?php include 'includes/footer.php'; ?>
    </main>
</body>
</html>
