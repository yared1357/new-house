<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';
$currentAdmin = require_admin($pdo, true);

if (empty($_SESSION['office_addresses_csrf_token'])) {
    $_SESSION['office_addresses_csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$formId = 0;
$showAddressForm = false;
$labelInput = '';
$addressInput = '';
$successMessages = [
    'added' => 'Office address added.',
    'updated' => 'Office address updated.',
    'deleted' => 'Office address deleted.',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!is_string($csrfToken) || !hash_equals($_SESSION['office_addresses_csrf_token'], $csrfToken)) {
        http_response_code(400);
        $error = 'The request could not be verified. Reload the page and try again.';
    } elseif ($action === 'delete') {
        if (!$id || $id < 1) {
            $error = 'Choose a valid address to delete.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM office_addresses WHERE id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                $error = 'That office address could not be found.';
            } else {
                header('Location: office_addresses.php?msg=deleted');
                exit();
            }
        }
    } elseif (in_array($action, ['add', 'update'], true)) {
        $formId = $action === 'update' && $id ? $id : 0;
        $showAddressForm = true;
        $labelInput = is_string($_POST['label'] ?? null) ? trim($_POST['label']) : '';
        $addressInput = is_string($_POST['address'] ?? null) ? trim($_POST['address']) : '';

        if ($action === 'update' && (!$id || $id < 1)) {
            $error = 'Choose a valid address to update.';
        } elseif (strlen($labelInput) > 100) {
            $error = 'The address label must be 100 characters or fewer.';
        } elseif ($addressInput === '' || strlen($addressInput) > 5000) {
            $error = 'Enter an address of 1 to 5000 characters.';
        } elseif ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO office_addresses (label, address) VALUES (?, ?)');
            $stmt->execute([$labelInput, $addressInput]);
            header('Location: office_addresses.php?msg=added');
            exit();
        } else {
            $stmt = $pdo->prepare('UPDATE office_addresses SET label = ?, address = ? WHERE id = ?');
            $stmt->execute([$labelInput, $addressInput, $id]);
            $check = $pdo->prepare('SELECT id FROM office_addresses WHERE id = ?');
            $check->execute([$id]);
            if (!$check->fetch()) {
                $error = 'That office address could not be found.';
            } else {
                header('Location: office_addresses.php?msg=updated');
                exit();
            }
        }
    } else {
        $error = 'Choose a valid address action.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!$editId || $editId < 1) {
        $error = 'Choose a valid address to edit.';
    } else {
        $stmt = $pdo->prepare('SELECT id, label, address FROM office_addresses WHERE id = ?');
        $stmt->execute([$editId]);
        $editingAddress = $stmt->fetch();
        if (!$editingAddress) {
            $error = 'That office address could not be found.';
        } else {
            $showAddressForm = true;
            $formId = (int) $editingAddress['id'];
            $labelInput = $editingAddress['label'];
            $addressInput = $editingAddress['address'];
        }
    }
}

$addresses = $pdo->query('SELECT id, label, address FROM office_addresses ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office Addresses | Website Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="flex min-h-screen bg-slate-50">
    <?php include 'includes/sidebar.php'; ?>
    <main class="flex min-h-screen min-w-0 flex-1 flex-col pt-20 md:ml-64 md:pt-0">
        <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-white px-5 py-5 md:px-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Office Addresses</h1>
                </div>
            <button type="button" id="toggleAddressForm" aria-expanded="<?= $showAddressForm ? 'true' : 'false' ?>"
                aria-controls="addressFormPanel"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-3 font-bold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                <svg id="addressFormToggleIcon" class="h-5 w-5 transition-transform<?= $showAddressForm ? ' rotate-45' : '' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" />
                </svg>
                <span id="addressFormToggleText"><?= $formId ? 'Edit Address' : 'Add Address' ?></span>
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

            <div id="addressFormPanel" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-7<?= $showAddressForm ? '' : ' hidden' ?>">
                <div class="mb-5">
                    <h2 class="text-lg font-bold text-slate-900"><?= $formId ? 'Edit office address' : 'Add office address' ?></h2>
                    <p class="mt-1 text-sm text-slate-500">Add the full address. The address label is optional.</p>
                </div>
                <form method="post" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['office_addresses_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="<?= $formId ? 'update' : 'add' ?>">
                    <?php if ($formId): ?><input type="hidden" name="id" value="<?= $formId ?>"><?php endif; ?>
                    <label class="block text-sm font-semibold text-slate-700">Address label <span class="font-normal text-slate-400">(optional)</span>
                        <input name="label" maxlength="100" value="<?= htmlspecialchars($labelInput, ENT_QUOTES, 'UTF-8') ?>" placeholder="Head Office" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/10">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Full address
                        <textarea name="address" maxlength="5000" rows="3" required placeholder="Street, city, region, country" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/10"><?= htmlspecialchars($addressInput, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <?php if ($formId): ?>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.862 4.487 2.651 2.651M7 17l-3 1 1-3L16.5 3.5a2.121 2.121 0 0 1 3 3L7 17z" />
                                <?php else: ?>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5" />
                                <?php endif; ?>
                            </svg>
                            <?= $formId ? 'Save changes' : 'Add address' ?>
                        </button>
                        <?php if ($formId): ?>
                            <a href="office_addresses.php" class="rounded-xl border border-slate-300 px-4 py-3 font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</a>
                        <?php else: ?>
                            <button type="button" id="cancelAddressForm" class="rounded-xl border border-slate-300 px-4 py-3 font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 md:px-7">
                    <h2 class="font-bold text-slate-900">Footer address list <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"><?= count($addresses) ?></span></h2>
                </div>
                <?php if (!$addresses): ?>
                    <div class="px-5 py-12 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                                <circle cx="12" cy="10" r="2.5" stroke-width="2" />
                            </svg>
                        </div>
                        <p class="font-semibold text-slate-800">No addresses added yet</p>
                        <p class="mt-1 text-sm text-slate-500">Add an office address above to display it in the footer.</p>
                    </div>
                <?php else: ?>
                    <ol class="divide-y divide-slate-100">
                        <?php foreach ($addresses as $index => $officeAddress): ?>
                            <li class="flex items-start justify-between gap-3 px-5 py-5 md:px-7">
                                <div class="flex min-w-0 flex-1 items-start gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600"><?= $index + 1 ?></span>
                                    <div class="flex min-w-0 items-start gap-3">
                                        <svg class="mt-1 h-5 w-5 shrink-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                                            <circle cx="12" cy="10" r="2.5" stroke-width="1.8" />
                                        </svg>
                                        <address class="min-w-0 not-italic">
                                            <?php if (trim($officeAddress['label']) !== ''): ?>
                                                <p class="font-semibold text-slate-900"><?= htmlspecialchars($officeAddress['label'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php endif; ?>
                                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600"><?= htmlspecialchars($officeAddress['address'], ENT_QUOTES, 'UTF-8') ?></p>
                                        </address>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center justify-end gap-2">
                                    <a href="office_addresses.php?edit=<?= (int) $officeAddress['id'] ?>" aria-label="Edit <?= htmlspecialchars($officeAddress['label'], ENT_QUOTES, 'UTF-8') ?>" title="Edit address" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.862 4.487 2.651 2.651M7 17l-3 1 1-3L16.5 3.5a2.121 2.121 0 0 1 3 3L7 17z" />
                                        </svg>
                                    </a>
                                    <form method="post" data-confirm-message="Delete this office address?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['office_addresses_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $officeAddress['id'] ?>">
                                        <button type="submit" aria-label="Delete <?= htmlspecialchars($officeAddress['label'], ENT_QUOTES, 'UTF-8') ?>" title="Delete address" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-red-100 text-red-600 transition hover:border-red-200 hover:bg-red-50 focus:outline-none focus:ring-4 focus:ring-red-100">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3m-12 0h18" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
    <script>
        const addressFormPanel = document.getElementById('addressFormPanel');
        const addressFormToggle = document.getElementById('toggleAddressForm');
        const addressFormToggleText = document.getElementById('addressFormToggleText');
        const addressFormToggleIcon = document.getElementById('addressFormToggleIcon');

        addressFormToggle.addEventListener('click', () => {
            const isOpen = !addressFormPanel.classList.contains('hidden');
            addressFormPanel.classList.toggle('hidden', isOpen);
            addressFormToggle.setAttribute('aria-expanded', String(!isOpen));
            addressFormToggleText.textContent = isOpen ? 'Add Address' : 'Close Form';
            addressFormToggleIcon.classList.toggle('rotate-45', !isOpen);
        });

        document.getElementById('cancelAddressForm')?.addEventListener('click', () => {
            addressFormPanel.classList.add('hidden');
            addressFormToggle.setAttribute('aria-expanded', 'false');
            addressFormToggleText.textContent = 'Add Address';
            addressFormToggleIcon.classList.remove('rotate-45');
        });
    </script>
</body>
</html>
