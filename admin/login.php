<?php
session_start();
require_once 'includes/db.php';
require_once __DIR__ . '/../includes/site_branding.php';
$siteBranding = get_site_branding($pdo);

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phoneInput = $_POST['phone'] ?? '';
    $phone = is_string($phoneInput) ? preg_replace('/[\s().-]/', '', trim($phoneInput)) : '';
    $password = $_POST['password'] ?? '';

    if ($phone !== '' && $password !== '') {
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE phone = ? AND is_active = 1 LIMIT 2');
        $stmt->execute([$phone]);
        $admins = $stmt->fetchAll();
        $admin = count($admins) === 1 ? $admins[0] : false;

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['LAST_ACTIVITY'] = time();
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid phone number or password.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | <?= htmlspecialchars($siteBranding['site_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>

</head>

<body class="bg-gray-50 flex flex-col items-center justify-center min-h-screen p-4">
    <!-- Back to Home -->
    <a href="../index.php"
        class="flex items-center gap-2 text-gray-400 hover:text-blue-600 transition-colors mb-6 group self-center">
        <svg class="w-5 h-5 transform group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor"
            viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span class="font-bold text-sm uppercase tracking-widest">Back to Home</span>
    </a>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'timeout'): ?>
        <div id="timeoutMessage"
            class="fixed top-8 left-1/2 transform -translate-x-1/2 p-4 rounded-2xl bg-amber-50 border border-amber-100 text-amber-600 flex items-center gap-3 animate-fade-in shadow-xl z-50 transition-opacity duration-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Session expired due to inactivity. Please login again.
        </div>
        <script>
            setTimeout(function () {
                const msg = document.getElementById('timeoutMessage');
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
    <div class="max-w-md w-full flex flex-col h-full max-h-[90vh]">
        <div
            class="bg-white rounded-3xl shadow-2xl p-8 border border-gray-100 mb-6 flex-1 overflow-y-auto custom-scrollbar">
            <div class="text-center mb-10">
                <?php if (!empty($siteBranding['logo_path'])): ?>
                    <?php render_site_brand($siteBranding, 'mx-auto mb-4 h-16 max-w-48', '', '../'); ?>
                <?php else: ?>
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-600 text-3xl font-bold text-white shadow-lg">
                        <?= htmlspecialchars(strtoupper(substr($siteBranding['site_name'], 0, 1))) ?>
                    </div>
                <?php endif; ?>
                <p class="mb-2 font-semibold text-gray-500"><?= htmlspecialchars($siteBranding['site_name']) ?></p>
                <h1 class="text-3xl font-bold text-gray-900">Admin Login</h1>
                <p class="text-gray-500 mt-2">Enter your credentials to manage properties</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 text-sm font-medium border border-red-100">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Phone number</label>
                    <input type="tel" name="phone" required autocomplete="tel" inputmode="tel"
                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3.5 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all outline-none"
                        placeholder="Enter admin phone number">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
                    <div class="relative">
                        <input type="password" name="password" id="password" required autocomplete="current-password"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3.5 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all outline-none pr-12"
                            placeholder="••••••••">
                        <button type="button" onclick="togglePassword('password', this)"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-blue-600 transition-colors">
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
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-xl shadow-lg shadow-blue-500/30 transition-all transform hover:-translate-y-0.5 active:scale-95">Sign
                    In</button>
            </form>
        </div>

    </div>

    <?php include 'includes/footer.php'; ?>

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