<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';

$currentAdmin = require_admin($pdo);

$admin_id = $_SESSION['admin_id'];
$error = '';
$success = '';

// Fetch current admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = preg_replace('/[\s().-]/', '', trim($_POST['phone'] ?? ''));
    $phone = $phone === '' ? null : $phone;
    if (empty($fullname) || empty($email)) {
        $error = "Full Name and Email are required.";
    } elseif ($phone !== null && !preg_match('/^\+?[0-9]{7,20}$/', $phone)) {
        $error = "Enter a valid phone number.";
    } else {
        $stmt = $pdo->prepare('SELECT id FROM admins WHERE phone = ? AND id <> ? LIMIT 1');
        $stmt->execute([$phone, $admin_id]);
        if ($phone !== null && $stmt->fetch()) {
            $error = "That phone number is already assigned to another admin.";
        } else {
            $stmt = $pdo->prepare("UPDATE admins SET fullname = ?, email = ?, phone = ? WHERE id = ?");
            if ($stmt->execute([$fullname, $email, $phone, $admin_id])) {
                $success = "Profile updated successfully!";
                $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
                $stmt->execute([$admin_id]);
                $admin = $stmt->fetch();
            } else {
                $error = "Failed to update profile.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .profile-field:focus { box-shadow: 0 0 0 4px rgba(37, 99, 235, .1); }
    </style>
</head>

<body class="bg-[#f8fafc] flex h-screen overflow-hidden">

    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300">
        <!-- Header -->
        <header class="sticky top-0 z-20 border-b border-slate-200/70 bg-white/90 p-4 backdrop-blur-xl md:p-6">
            <div class="mx-auto w-full max-w-7xl">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-600">Account settings</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900 md:text-2xl">My Profile</h1>
                <p class="mt-1 text-sm text-slate-500">Manage your personal administrator details.</p>
            </div>
        </header>

        <main class="custom-scrollbar flex flex-1 flex-col overflow-y-auto p-4 pt-20 md:p-8 md:pt-8">
            <div class="mx-auto w-full max-w-5xl space-y-6 pb-20">

                <?php if ($error): ?>
                    <div class="mb-6 flex items-center gap-3 rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-medium text-red-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-100 bg-emerald-50 p-4 text-sm font-medium text-emerald-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <section class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-slate-950 via-slate-900 to-blue-950 p-6 text-white shadow-xl shadow-slate-900/10 sm:p-9">
                    <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-blue-500/20 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-28 left-1/3 h-56 w-56 rounded-full bg-cyan-400/10 blur-3xl"></div>
                    <div class="relative grid grid-cols-[64px_minmax(0,1fr)] items-center gap-x-4 gap-y-5 sm:grid-cols-[auto_minmax(0,1fr)] sm:gap-6">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl border border-white/15 bg-white/10 shadow-inner backdrop-blur sm:h-20 sm:w-20 sm:rounded-[1.65rem]">
                            <svg class="h-8 w-8 text-cyan-200 sm:h-10 sm:w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21a8 8 0 0 1 16 0" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-cyan-200">Administrator account</p>
                            <h2 class="mt-2 break-words text-2xl font-bold sm:text-3xl"><?= htmlspecialchars(trim((string) ($admin['fullname'] ?? '')) ?: 'Your profile', ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="mt-2 break-all text-sm text-slate-300"><?= htmlspecialchars((string) ($admin['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="col-span-2 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 backdrop-blur sm:col-span-2 sm:px-5 sm:py-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">Sign-in phone</p>
                                    <p class="mt-0.5 break-all text-base font-semibold tracking-wide text-white sm:text-lg"><?= htmlspecialchars((string) ($admin['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Not set' ?></p>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <span class="rounded-full border border-blue-300/20 bg-blue-400/10 px-3 py-1.5 text-xs font-semibold text-blue-100">
                                    <?= ($currentAdmin['role'] ?? '') === 'super_admin' ? 'Super Admin' : 'Administrator' ?>
                                </span>
                                <span class="rounded-full border border-emerald-300/20 bg-emerald-400/10 px-3 py-1.5 text-xs font-semibold text-emerald-100">
                                    <?= (int) ($admin['is_active'] ?? 0) === 1 ? 'Active account' : 'Inactive account' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <form method="POST" class="overflow-hidden rounded-[2rem] border border-slate-200/80 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-6 py-6 sm:px-8">
                        <h2 class="text-lg font-bold text-slate-900">Personal details</h2>
                        <p class="mt-1 text-sm text-slate-500">Your phone number is used to sign in. Updating it changes your login number.</p>
                    </div>
                    <div class="grid gap-5 p-6 sm:grid-cols-2 sm:p-8">
                        <label class="block text-sm font-semibold text-slate-700">Full name
                            <input type="text" name="fullname" required maxlength="100" autocomplete="name"
                                value="<?= htmlspecialchars($admin['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Your full name"
                                class="profile-field mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 font-normal outline-none transition focus:border-blue-500 focus:bg-white">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">Email address
                            <input type="email" name="email" required maxlength="100" autocomplete="email"
                                value="<?= htmlspecialchars($admin['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="you@example.com"
                                class="profile-field mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 font-normal outline-none transition focus:border-blue-500 focus:bg-white">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Sign-in phone number
                            <input type="tel" name="phone" autocomplete="tel" inputmode="tel"
                                value="<?= htmlspecialchars($admin['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="e.g. 0926862244"
                                class="profile-field mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 font-normal outline-none transition focus:border-blue-500 focus:bg-white">
                            <span class="mt-2 block text-xs font-normal text-slate-500">Use the updated number the next time you log in.</span>
                        </label>
                    </div>
                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        <p class="text-xs text-slate-500">Your account credentials are private to you.</p>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 font-bold text-white shadow-lg shadow-blue-600/20 transition hover:-translate-y-0.5 hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" /></svg>
                            Save profile
                        </button>
                    </div>
                </form>
            </div>
            <?php include 'includes/footer.php'; ?>
        </main>
    </div>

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