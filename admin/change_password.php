<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

$error = '';
$success = '';

if (empty($_SESSION['password_csrf_token'])) {
    $_SESSION['password_csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($currentAdmin['must_change_password'])) {
    $stmt = $pdo->prepare('SELECT must_change_password FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $currentAdmin = array_merge($currentAdmin, $stmt->fetch() ?: []);
}
$isFirstPasswordSetup = (int) ($currentAdmin['must_change_password'] ?? 0) === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['password_csrf_token'], $csrfToken)) {
        header('Location: change_password.php?msg=auth_error');
        exit();
    }

    $currentInput = $_POST['current_password'] ?? '';
    $newInput = $_POST['new_password'] ?? '';
    $confirmInput = $_POST['confirm_password'] ?? '';
    $current = is_string($currentInput) ? $currentInput : '';
    $new = is_string($newInput) ? $newInput : '';
    $confirm = is_string($confirmInput) ? $confirmInput : '';

    if (strlen($new) < 4) {
        header("Location: change_password.php?msg=weak_password");
        exit();
    } elseif ($new !== $confirm) {
        header("Location: change_password.php?msg=match_error");
        exit();
    } else {
        $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();

        if ($isFirstPasswordSetup || password_verify($current, $admin['password'])) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET password = ?, must_change_password = 0 WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['admin_id']]);
            header('Location: index.php');
            exit();
        } else {
            header("Location: change_password.php?msg=auth_error");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | LuxeEstate Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-50 flex h-screen overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300">
        <!-- Fixed Header -->
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 p-4 md:p-6 sticky top-0 z-20">
            <div class="flex items-center justify-center max-w-5xl mx-auto">
                <div class="text-center">
                    <h1 class="text-2xl font-bold text-gray-900">Security Settings</h1>
                    <p class="text-xs text-gray-500">Manage your administrative credentials</p>
                </div>
            </div>
        </header>

        <!-- Scrollable Content -->
        <main class="flex flex-1 flex-col overflow-y-auto p-4 md:p-8 custom-scrollbar">
            <div class="mx-auto w-full max-w-2xl py-10">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8">
                    <?php if (isset($_GET['msg'])): ?>
                        <?php
                        $msg_type = 'error';
                        $msg_text = '';
                        $msg_class = 'bg-red-50 text-red-600 border-red-100';

                        switch ($_GET['msg']) {
                            case 'success':
                                $msg_type = 'success';
                                $msg_text = 'Password updated successfully!';
                                $msg_class = 'bg-green-50 text-green-600 border-green-100';
                                break;
                            case 'match_error':
                                $msg_text = 'New passwords do not match.';
                                break;
                            case 'auth_error':
                                $msg_text = 'Current password is incorrect.';
                                break;
                            case 'weak_password':
                                $msg_text = 'Choose a password with at least 4 characters.';
                                break;
                            case 'temporary_password':
                                $msg_text = 'You are using a temporary password. Set a new password to continue.';
                                $msg_class = 'bg-amber-50 text-amber-700 border-amber-100';
                                break;
                        }
                        ?>
                        <?php if ($msg_text): ?>
                            <div id="statusMessage"
                                class="<?php echo $msg_class; ?> p-4 rounded-xl mb-6 border text-sm font-medium transition-opacity duration-500">
                                <?php echo htmlspecialchars($msg_text); ?>
                            </div>
                            <script>
                                setTimeout(function () {
                                    const msg = document.getElementById('statusMessage');
                                    if (msg) {
                                        msg.style.opacity = '0';
                                        setTimeout(() => msg.remove(), 500);
                                    }
                                    // Clean URL
                                    const url = new URL(window.location);
                                    url.searchParams.delete('msg');
                                    window.history.replaceState({}, '', url);
                                }, 4000);
                            </script>
                        <?php endif; ?>
                    <?php endif; ?>

                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['password_csrf_token']) ?>">
                        <?php if (!$isFirstPasswordSetup): ?>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Current Password</label>
                            <div class="relative">
                                <input type="password" name="current_password" id="current_password" required
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none transition-all pr-12">
                                <button type="button" onclick="togglePassword('current_password', this)"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-blue-600">
                                    <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7 1.274-4.057 5.064-7 9.542-7 1.253 0 2.426.235 3.521.65m4.474 4.474a10.039 10.039 0 011.547 1.876M19 19L5 5m9.172 9.172L15 15M9.828 9.828L9 9" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <hr class="border-gray-100">
                        <?php else: ?>
                        <div class="rounded-xl border border-amber-100 bg-amber-50 p-4 text-sm font-medium text-amber-800">
                            First login: replace the password given to you with a new password of at least 4 characters to continue.
                        </div>
                        <?php endif; ?>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                            <div class="relative">
                                <input type="password" name="new_password" id="new_password" minlength="4" maxlength="255" required
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none transition-all pr-12">
                                <button type="button" onclick="togglePassword('new_password', this)"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-blue-600">
                                    <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7 1.274-4.057 5.064-7 9.542-7 1.253 0 2.426.235 3.521.65m4.474 4.474a10.039 10.039 0 011.547 1.876M19 19L5 5m9.172 9.172L15 15M9.828 9.828L9 9" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Confirm New Password</label>
                            <div class="relative">
                                <input type="password" name="confirm_password" id="confirm_password" required
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none transition-all pr-12">
                                <button type="button" onclick="togglePassword('confirm_password', this)"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-blue-600">
                                    <svg class="w-5 h-5 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg class="w-5 h-5 eye-closed hidden" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7 1.274-4.057 5.064-7 9.542-7 1.253 0 2.426.235 3.521.65m4.474 4.474a10.039 10.039 0 011.547 1.876M19 19L5 5m9.172 9.172L15 15M9.828 9.828L9 9" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <button type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-xl shadow-lg shadow-blue-500/20 transition-all transform hover:-translate-y-0.5 active:scale-95">
                            Update Password
                        </button>
                    </form>
                </div>
            </div>
            <?php include 'includes/footer.php'; ?>
        </main>

    </div>

    <script>
        function togglePassword(id, btn) {
            const input = document.getElementById(id);
            const open = btn.querySelector('.eye-open');
            const closed = btn.querySelector('.eye-closed');

            if (input.type === 'password') {
                input.type = 'text';
                open.classList.add('hidden');
                closed.classList.remove('hidden');
            } else {
                input.type = 'password';
                open.classList.remove('hidden');
                closed.classList.add('hidden');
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