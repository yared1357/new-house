<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';
$currentAdmin = require_admin($pdo, true);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$showCreateForm = false;
$formId = 0;
$fullnameInput = '';
$phoneInput = '';
$emailInput = '';
$temporaryPassword = $_SESSION['admin_temporary_password'] ?? '';
$temporaryPasswordAdmin = $_SESSION['admin_temporary_password_admin'] ?? null;
unset($_SESSION['admin_temporary_password']);
unset($_SESSION['admin_temporary_password_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['admin_csrf_token'], $csrfToken)) {
        http_response_code(400);
        $error = 'The request could not be verified. Reload the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $targetId = filter_var($_POST['admin_id'] ?? null, FILTER_VALIDATE_INT);

        if ($action === 'create') {
            $showCreateForm = true;
            $fullnameInput = is_string($_POST['fullname'] ?? null) ? trim($_POST['fullname']) : '';
            $phoneInput = is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '';
            $emailInput = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            $passwordInput = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $confirmPasswordInput = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
            $fullname = $fullnameInput;
            $phone = preg_replace('/[\s().-]/', '', $phoneInput);
            $email = $emailInput;
            $password = $passwordInput;
            $confirmPassword = $confirmPasswordInput;

            if ($fullname === '' || strlen($fullname) > 100) {
                $error = 'Enter a full name of 1 to 100 characters.';
            } elseif (!preg_match('/^\+?[0-9]{7,20}$/', $phone)) {
                $error = 'Enter a valid phone number.';
            } elseif ($email !== '' && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
                $error = 'Enter a valid email address or leave it blank.';
            } elseif (strlen($password) < 4 || strlen($password) > 255) {
                $error = 'Choose a password with at least 4 characters.';
            } elseif ($password !== $confirmPassword) {
                $error = 'The password and confirmation do not match.';
            } else {
                $stmt = $pdo->prepare('SELECT id FROM admins WHERE phone = ? LIMIT 1');
                $stmt->execute([$phone]);
                if ($stmt->fetch()) {
                    $error = 'That phone number is already assigned to an admin.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare(
                        "INSERT INTO admins (username, fullname, phone, email, password, role, is_active, must_change_password)
                         VALUES (?, ?, ?, ?, ?, 'admin', 1, 1)"
                    );
                    try {
                        $stmt->execute([$phone, $fullname, $phone, $email !== '' ? $email : null, $passwordHash]);
                    } catch (PDOException $e) {
                        if ($e->getCode() === '23000') {
                            $error = 'That phone number or login number is already in use.';
                        } else {
                            error_log('Admin account creation failed: ' . $e->getMessage());
                            $error = 'Could not create the admin account. Please try again.';
                        }
                    }
                    if ($error === '') {
                        header('Location: manage_admins.php?msg=created');
                        exit();
                    }
                }
            }
        } elseif ($action === 'update') {
            $showCreateForm = true;
            $formId = $targetId && $targetId > 0 ? $targetId : 0;
            $fullnameInput = is_string($_POST['fullname'] ?? null) ? trim($_POST['fullname']) : '';
            $phoneInput = is_string($_POST['phone'] ?? null)
                ? preg_replace('/[\s().-]/', '', trim($_POST['phone']))
                : '';
            $emailInput = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            $targetStmt = $formId
                ? $pdo->prepare("SELECT id FROM admins WHERE id = ? AND role = 'admin'")
                : null;
            if (!$formId || !$targetStmt) {
                $error = 'Choose a valid admin account to update.';
            } else {
                $targetStmt->execute([$formId]);
                if (!$targetStmt->fetch()) {
                    $error = 'That admin account could not be found or cannot be managed.';
                } elseif ($fullnameInput === '' || strlen($fullnameInput) > 100) {
                    $error = 'Enter a full name of 1 to 100 characters.';
                } elseif (!preg_match('/^\+?[0-9]{7,20}$/', $phoneInput)) {
                    $error = 'Enter a valid phone number.';
                } elseif ($emailInput !== '' && (strlen($emailInput) > 100 || !filter_var($emailInput, FILTER_VALIDATE_EMAIL))) {
                    $error = 'Enter a valid email address or leave it blank.';
                } else {
                    $duplicateStmt = $pdo->prepare('SELECT id FROM admins WHERE phone = ? AND id <> ? LIMIT 1');
                    $duplicateStmt->execute([$phoneInput, $formId]);
                    if ($duplicateStmt->fetch()) {
                        $error = 'That phone number is already assigned to another admin.';
                    } else {
                        $updateStmt = $pdo->prepare(
                            "UPDATE admins SET fullname = ?, phone = ?, username = ?, email = ? WHERE id = ? AND role = 'admin'"
                        );
                        try {
                            $updateStmt->execute([
                                $fullnameInput,
                                $phoneInput,
                                $phoneInput,
                                $emailInput !== '' ? $emailInput : null,
                                $formId,
                            ]);
                            header('Location: manage_admins.php?msg=admin_updated');
                            exit();
                        } catch (PDOException $e) {
                            if ($e->getCode() === '23000') {
                                $error = 'That phone number or login number is already in use.';
                            } else {
                                error_log('Admin account update failed: ' . $e->getMessage());
                                $error = 'Could not update the admin account. Please try again.';
                            }
                        }
                    }
                }
            }
        } elseif (in_array($action, ['toggle', 'reset_password', 'delete'], true) && $targetId) {
            $stmt = $pdo->prepare("SELECT id, role, is_active, fullname, phone, email FROM admins WHERE id = ? AND role = 'admin'");
            $stmt->execute([$targetId]);
            $targetAdmin = $stmt->fetch();

            if (!$targetAdmin) {
                $error = 'That admin account could not be found or cannot be managed.';
            } elseif ($action === 'toggle') {
                $stmt = $pdo->prepare(
                    "UPDATE admins SET is_active = NOT is_active WHERE id = ? AND role = 'admin'"
                );
                $stmt->execute([$targetId]);
                header('Location: manage_admins.php?msg=updated');
                exit();
            } elseif ($action === 'reset_password') {
                $temporaryPassword = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "UPDATE admins SET password = ?, must_change_password = 1 WHERE id = ? AND role = 'admin'"
                );
                $stmt->execute([$passwordHash, $targetId]);
                $_SESSION['admin_temporary_password'] = $temporaryPassword;
                $_SESSION['admin_temporary_password_admin'] = [
                    'fullname' => $targetAdmin['fullname'] ?? '',
                    'phone' => $targetAdmin['phone'] ?? '',
                    'email' => $targetAdmin['email'] ?? '',
                ];
                header('Location: manage_admins.php?msg=password_reset');
                exit();
            } else {
                $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ? AND role = 'admin'");
                $stmt->execute([$targetId]);
                header('Location: manage_admins.php?msg=deleted');
                exit();
            }
        } else {
            $error = 'Choose a valid admin action.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if (!$editId || $editId < 1) {
        $error = 'Choose a valid admin account to edit.';
    } else {
        $editStmt = $pdo->prepare("SELECT id, fullname, phone, email FROM admins WHERE id = ? AND role = 'admin'");
        $editStmt->execute([$editId]);
        $editingAdmin = $editStmt->fetch();
        if (!$editingAdmin) {
            $error = 'That admin account could not be found or cannot be managed.';
        } else {
            $showCreateForm = true;
            $formId = (int) $editingAdmin['id'];
            $fullnameInput = (string) ($editingAdmin['fullname'] ?? '');
            $phoneInput = (string) ($editingAdmin['phone'] ?? '');
            $emailInput = (string) ($editingAdmin['email'] ?? '');
        }
    }
}

$admins = $pdo->query(
    "SELECT id, username, fullname, phone, email, role, is_active
     FROM admins
     ORDER BY CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END, phone, id"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Accounts | LuxeEstate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
    </style>
</head>

<body class="bg-slate-50 flex min-h-screen overflow-x-hidden">
    <?php include 'includes/sidebar.php'; ?>
    <main class="flex min-h-screen min-w-0 flex-1 flex-col md:ml-64 pt-20 md:pt-0">
        <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-white px-5 py-5 md:px-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Admin Accounts</h1>
            </div>
            <button type="button" id="toggleCreateAdminForm" aria-expanded="<?= $showCreateForm ? 'true' : 'false' ?>"
                aria-controls="createAdminPanel"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-3 font-bold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                <svg id="createAdminToggleIcon" class="h-5 w-5 transition-transform<?= $showCreateForm ? ' rotate-45' : '' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" />
                </svg>
                <span id="createAdminToggleText"><?= $showCreateForm ? 'Close Form' : 'Add Admin' ?></span>
            </button>
        </header>

        <div class="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
            <?php if (isset($_GET['msg'])): ?>
                <?php
                $message = [
                    'created' => 'Admin account created. On first login, the admin must replace the initial password with a new one.',
                    'updated' => 'Admin account status updated.',
                    'admin_updated' => 'Admin account updated.',
                    'deleted' => 'Admin account deleted.',
                    'password_reset' => 'Password reset. Share the temporary password securely.',
                ][$_GET['msg']] ?? '';
                ?>
                <?php if ($message !== ''): ?>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($temporaryPassword !== ''): ?>
                <section class="rounded-2xl border border-amber-300 bg-amber-50 p-5">
                    <h2 class="font-bold text-amber-950">Reset password — shown once</h2>
                    <p class="mt-1 text-sm text-amber-900">
                        For <strong><?= htmlspecialchars(($temporaryPasswordAdmin['fullname'] ?? '') !== '' ? $temporaryPasswordAdmin['fullname'] : 'Admin', ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if (!empty($temporaryPasswordAdmin['phone'])): ?> · <?= htmlspecialchars($temporaryPasswordAdmin['phone'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                        <?php if (!empty($temporaryPasswordAdmin['email'])): ?> · <?= htmlspecialchars($temporaryPasswordAdmin['email'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>.
                        Copy and deliver this securely. The admin must choose a new password at first login.
                    </p>
                    <div class="mt-3 flex items-stretch gap-2">
                        <code id="temporaryPassword" class="flex-1 select-all overflow-x-auto rounded-lg bg-white px-4 py-3 font-mono text-lg text-slate-900"><?= htmlspecialchars($temporaryPassword) ?></code>
                        <button type="button" id="copyTemporaryPassword" class="rounded-lg bg-amber-600 px-4 py-3 font-bold text-white hover:bg-amber-700" onclick="copyTemporaryPassword()">Copy</button>
                    </div>
                </section>
            <?php endif; ?>

            <section id="createAdminPanel" class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7<?= $showCreateForm ? '' : ' hidden' ?>">
                <div class="mb-5">
                    <h2 class="text-lg font-bold text-slate-900"><?= $formId ? 'Edit Admin' : 'Create Admin' ?></h2>
                </div>
                <form id="createAdminForm" method="post" class="grid gap-4 sm:grid-cols-2">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token']) ?>">
                    <input type="hidden" name="action" value="<?= $formId ? 'update' : 'create' ?>">
                    <?php if ($formId): ?><input type="hidden" name="admin_id" value="<?= $formId ?>"><?php endif; ?>
                    <label class="text-sm font-semibold text-slate-700">Full name
                        <input name="fullname" maxlength="100" required class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal" autocomplete="name" value="<?= htmlspecialchars($fullnameInput, ENT_QUOTES, 'UTF-8') ?>">
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Phone number
                        <input name="phone" type="tel" maxlength="50" required class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal" autocomplete="tel" value="<?= htmlspecialchars($phoneInput, ENT_QUOTES, 'UTF-8') ?>">
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Email <span class="font-normal text-slate-400">(optional)</span>
                        <input name="email" type="email" maxlength="100" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal" autocomplete="email" value="<?= htmlspecialchars($emailInput, ENT_QUOTES, 'UTF-8') ?>">
                    </label>
                    <?php if (!$formId): ?>
                    <label class="text-sm font-semibold text-slate-700">Password <span class="font-normal text-slate-400">(minimum 4 characters)</span>
                        <div class="relative mt-1">
                            <input id="createAdminPassword" name="password" type="password" minlength="4" maxlength="255" required class="block w-full rounded-xl border border-slate-300 px-4 py-3 pr-24 font-normal" autocomplete="new-password">
                            <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                                <button type="button" class="rounded-md p-2 text-slate-500 hover:bg-slate-100 hover:text-blue-600" aria-label="Show password" title="Show password" onclick="togglePasswordVisibility('createAdminPassword', this)">
                                    <svg class="eye-open h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg class="eye-closed hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.9 5.2A10.7 10.7 0 0112 5c4.5 0 8.3 2.9 9.5 7a10.7 10.7 0 01-3 4.5M6.2 6.2A10.7 10.7 0 002.5 12c1.3 4.1 5.1 7 9.5 7 1.1 0 2.1-.2 3.1-.5"/></svg>
                                </button>
                                <button type="button" class="rounded-md p-2 text-slate-500 hover:bg-slate-100 hover:text-blue-600" aria-label="Copy password" title="Copy password" onclick="copyPasswordFromInput('createAdminPassword', this)">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2" stroke-width="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8V5a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2h3"/></svg>
                                </button>
                            </div>
                        </div>
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Confirm password
                        <div class="relative mt-1">
                            <input id="confirmAdminPassword" name="confirm_password" type="password" minlength="4" maxlength="255" required class="block w-full rounded-xl border border-slate-300 px-4 py-3 pr-12 font-normal" autocomplete="new-password">
                            <button type="button" class="absolute inset-y-0 right-2 rounded-md p-2 text-slate-500 hover:bg-slate-100 hover:text-blue-600" aria-label="Show confirmation password" title="Show password" onclick="togglePasswordVisibility('confirmAdminPassword', this)">
                                <svg class="eye-open h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg class="eye-closed hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.9 5.2A10.7 10.7 0 0112 5c4.5 0 8.3 2.9 9.5 7a10.7 10.7 0 01-3 4.5M6.2 6.2A10.7 10.7 0 002.5 12c1.3 4.1 5.1 7 9.5 7 1.1 0 2.1-.2 3.1-.5"/></svg>
                            </button>
                        </div>
                    </label>
                    <?php endif; ?>
                    <div class="flex items-end">
                        <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 font-bold text-white hover:bg-blue-700"><?= $formId ? 'Save changes' : 'Create Admin' ?></button>
                        <button type="button" id="cancelCreateAdminForm" class="rounded-xl border border-slate-300 px-5 py-3 font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</button>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="font-bold text-slate-900">Company Admins</h2>
                    <label class="sr-only" for="adminSearch">Search admins</label>
                    <input id="adminSearch" type="search" autocomplete="off" placeholder="Search name, phone, or email"
                        aria-controls="adminAccountsTable" aria-describedby="adminSearchResults"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm sm:max-w-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/10">
                </div>
                <div class="overflow-x-auto">
                    <table id="adminAccountsTable" class="w-full min-w-[850px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <?php
                            $adminSearchText = implode(' ', array_filter([
                                $admin['fullname'] ?? '',
                                $admin['phone'] ?? '',
                                $admin['email'] ?? '',
                                $admin['role'] ?? '',
                                (int) $admin['is_active'] ? 'active' : 'inactive',
                            ]));
                            ?>
                            <tr data-admin-search="<?= htmlspecialchars($adminSearchText, ENT_QUOTES, 'UTF-8') ?>">
                                <th class="whitespace-nowrap px-5 py-3">Admin</th>
                                <th class="whitespace-nowrap px-5 py-3">Phone</th>
                                <th class="whitespace-nowrap px-5 py-3">Role</th>
                                <th class="whitespace-nowrap px-5 py-3">Status</th>
                                <th class="whitespace-nowrap px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($admins as $admin): ?>
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <div class="font-semibold text-slate-900"><?= htmlspecialchars($admin['fullname'] ?: $admin['phone']) ?></div>
                                        <?php if (!empty($admin['email'])): ?>
                                            <div class="text-xs text-slate-500"><?= htmlspecialchars($admin['email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4"><?= htmlspecialchars($admin['phone'] ?? '') ?></td>
                                    <td class="whitespace-nowrap px-5 py-4"><?= $admin['role'] === 'super_admin' ? 'Super Admin' : 'Admin' ?></td>
                                    <td class="whitespace-nowrap px-5 py-4"><?= (int) $admin['is_active'] ? 'Active' : 'Inactive' ?></td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <?php if ($admin['role'] === 'admin'): ?>
                                            <div class="flex flex-nowrap justify-end gap-2">
                                                <a href="manage_admins.php?edit=<?= (int) $admin['id'] ?>"
                                                    aria-label="Edit admin" title="Edit admin"
                                                    class="rounded-lg bg-blue-50 p-2 text-blue-700 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.862 4.487 2.651 2.651M4 20l4.7-1.045a2 2 0 00.97-.54L19.5 8.586a2.121 2.121 0 00-3-3L6.67 15.414a2 2 0 00-.54.97L5.085 21H4v-1z" />
                                                    </svg>
                                                </a>
                                                <form method="post" data-confirm-message="<?= (int) $admin['is_active'] ? 'Deactivate this admin account? They will no longer be able to sign in.' : 'Activate this admin account?' ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token']) ?>">
                                                    <input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
                                                    <input type="hidden" name="action" value="toggle">
                                                                                    <button type="submit"
                                                                                        aria-label="<?= (int) $admin['is_active'] ? 'Deactivate admin' : 'Activate admin' ?>"
                                                                                        title="<?= (int) $admin['is_active'] ? 'Deactivate admin' : 'Activate admin' ?>"
                                                                                        class="rounded-lg bg-slate-100 p-2 text-slate-700 hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-slate-400">
                                                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v9m6.36-6.36a9 9 0 11-12.72 0" />
                                                                                        </svg>
                                                                                    </button>
                                                </form>
                                                <form method="post" data-confirm-message="Reset the password for <?= htmlspecialchars(($admin['fullname'] ?: $admin['phone']) . ' (' . $admin['phone'] . ')', ENT_QUOTES, 'UTF-8') ?>? A new six-digit temporary password will be generated.">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token']) ?>">
                                                    <input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
                                                    <input type="hidden" name="action" value="reset_password">
                                                    <button type="submit" aria-label="Reset password" title="Reset password" class="rounded-lg bg-amber-100 p-2 text-amber-800 hover:bg-amber-200 focus:outline-none focus:ring-2 focus:ring-amber-500">
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                                                    </button>
                                                </form>
                                                <form method="post" data-confirm-message="Delete this admin account? This action cannot be undone.">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token']) ?>">
                                                    <input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" aria-label="Delete admin" title="Delete admin" class="rounded-lg bg-red-50 p-2 text-red-700 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500">
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="block text-right text-xs text-slate-400">Protected account</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p id="adminSearchResults" class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500" aria-live="polite">
                    Showing <?= count($admins) ?> admin accounts.
                </p>
            </section>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
    <script>
        const createAdminPanel = document.getElementById('createAdminPanel');
        const createAdminToggle = document.getElementById('toggleCreateAdminForm');
        const createAdminToggleIcon = document.getElementById('createAdminToggleIcon');
        const createAdminToggleText = document.getElementById('createAdminToggleText');

        function setCreateAdminFormOpen(isOpen) {
            createAdminPanel.classList.toggle('hidden', !isOpen);
            createAdminToggle.setAttribute('aria-expanded', String(isOpen));
            createAdminToggleIcon.classList.toggle('rotate-45', isOpen);
            createAdminToggleText.textContent = isOpen ? 'Close Form' : 'Add Admin';
        }

        createAdminToggle.addEventListener('click', () => {
            setCreateAdminFormOpen(createAdminPanel.classList.contains('hidden'));
        });
        document.getElementById('cancelCreateAdminForm').addEventListener('click', () => setCreateAdminFormOpen(false));

        const adminSearch = document.getElementById('adminSearch');
        const adminRows = Array.from(document.querySelectorAll('#adminAccountsTable tbody tr[data-admin-search]'));
        const adminSearchResults = document.getElementById('adminSearchResults');

        adminSearch.addEventListener('input', () => {
            const query = adminSearch.value.trim().toLocaleLowerCase();
            let visibleCount = 0;
            adminRows.forEach(row => {
                const matches = row.dataset.adminSearch.toLocaleLowerCase().includes(query);
                row.classList.toggle('hidden', !matches);
                if (matches) visibleCount++;
            });
            adminSearchResults.textContent = query
                ? `Showing ${visibleCount} matching admin account${visibleCount === 1 ? '' : 's'}.`
                : `Showing ${visibleCount} admin account${visibleCount === 1 ? '' : 's'}.`;
        });

        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId);
            const showingPassword = input.type === 'password';
            input.type = showingPassword ? 'text' : 'password';
            button.querySelector('.eye-open').classList.toggle('hidden', showingPassword);
            button.querySelector('.eye-closed').classList.toggle('hidden', !showingPassword);
            button.setAttribute('aria-label', showingPassword ? 'Hide password' : 'Show password');
            button.title = showingPassword ? 'Hide password' : 'Show password';
        }

        async function copyPasswordFromInput(inputId, button) {
            const input = document.getElementById(inputId);
            if (!input.value) {
                input.focus();
                return;
            }
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(input.value);
                } else {
                    input.select();
                    document.execCommand('copy');
                    input.setSelectionRange(input.value.length, input.value.length);
                }
                const originalTitle = button.title;
                button.title = 'Copied';
                button.setAttribute('aria-label', 'Password copied');
                setTimeout(function () {
                    button.title = originalTitle;
                    button.setAttribute('aria-label', 'Copy password');
                }, 1800);
            } catch (error) {
                input.focus();
                input.select();
            }
        }

        async function copyTemporaryPassword() {
            const password = document.getElementById('temporaryPassword').textContent.trim();
            const button = document.getElementById('copyTemporaryPassword');
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(password);
                } else {
                    const textArea = document.createElement('textarea');
                    textArea.value = password;
                    textArea.style.position = 'fixed';
                    textArea.style.opacity = '0';
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    textArea.remove();
                }
                button.textContent = 'Copied';
                setTimeout(function () { button.textContent = 'Copy'; }, 1800);
            } catch (error) {
                button.textContent = 'Select to copy';
            }
        }
    </script>
</body>

</html>
