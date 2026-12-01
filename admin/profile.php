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
    $whatsapp = trim($_POST['whatsapp']);
    $whatsapp = $whatsapp === '' ? null : $whatsapp;
    $telegram = trim($_POST['telegram']);
    $telegram = $telegram === '' ? null : $telegram;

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
            $stmt = $pdo->prepare("UPDATE admins SET fullname = ?, email = ?, phone = ?, whatsapp = ?, telegram = ? WHERE id = ?");
            if ($stmt->execute([$fullname, $email, $phone, $whatsapp, $telegram, $admin_id])) {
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
    <title>Company Profile | LuxeEstate Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>

<body class="bg-[#f8fafc] flex h-screen overflow-hidden">

    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300">
        <!-- Header -->
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 p-4 md:p-6 sticky top-0 z-20">
            <div class="max-w-7xl mx-auto w-full">
                <h1 class="text-xl md:text-2xl font-bold text-gray-900">Company Profile</h1>
                <p class="text-xs text-gray-400">Public company contact information</p>
            </div>
        </header>

        <main class="flex flex-1 flex-col overflow-y-auto p-4 md:p-8 custom-scrollbar pt-20 md:pt-8">
            <div class="mx-auto w-full max-w-6xl pb-20">

                <?php if ($error): ?>
                    <div
                        class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 border border-red-100 text-sm font-medium flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div
                        class="bg-green-50 text-green-600 p-4 rounded-xl mb-6 border border-green-100 text-sm font-medium flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <div class="bg-white rounded-[2.5rem] shadow-sm p-8 md:p-12 border border-gray-100">
                    <form method="POST" class="space-y-8">
                        <!-- Profile Header -->
                        <div class="flex items-center gap-6 pb-8 border-b border-gray-50">
                            <div
                                class="w-20 h-20 bg-blue-600 rounded-3xl flex items-center justify-center text-white text-3xl font-bold">
                                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-gray-900">
                                    <?= htmlspecialchars($admin['username']) ?>
                                </h2>
                                <p class="text-sm text-gray-400 font-medium">Administrator Account</p>
                                <span
                                    class="inline-block mt-2 px-3 py-1 bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wider rounded-full text-center">System
                                    Authority</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <!-- Full Name -->
                            <div>
                                <label
                                    class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 ml-1">Full
                                    Management Name</label>
                                <input type="text" name="fullname" required
                                    value="<?= htmlspecialchars($admin['fullname'] ?? '') ?>"
                                    placeholder="LuxeEstate Admin"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all">
                            </div>

                            <!-- Email -->
                            <div>
                                <label
                                    class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 ml-1">Official
                                    Email Address</label>
                                <input type="email" name="email" required
                                    value="<?= htmlspecialchars($admin['email'] ?? '') ?>"
                                    placeholder="admin@luxeestate.com"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all">
                            </div>

                            <!-- Phone -->
                            <div>
                                <label
                                    class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 ml-1">Direct
                                    Contact Phone</label>
                                <input type="tel" name="phone" value="<?= htmlspecialchars($admin['phone'] ?? '') ?>"
                                    placeholder="+1 234 567 890"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all">
                            </div>

                            <!-- WhatsApp -->
                            <div>
                                <label
                                    class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 ml-1">Official WhatsApp Number or Link (Optional)</label>
                                <div class="relative group">
                                    <input type="text" name="whatsapp" value="<?= htmlspecialchars($admin['whatsapp'] ?? '') ?>"
                                        placeholder="e.g. 251911223344 or https://wa.me/..."
                                        class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-green-500/10 focus:border-green-500 outline-none transition-all placeholder:text-gray-300">
                                    <div class="absolute right-5 top-1/2 -translate-y-1/2 text-gray-300 pointer-events-none">
                                        <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.435-9.89 9.886-.001 2.225.68 4.391 1.968 6.158l-.983 3.591 3.505-.919zM17.401 14.382c-.31-.155-1.829-.903-2.112-1.006-.282-.103-.488-.155-.694.155-.205.31-.796 1.006-.976 1.212-.18.206-.361.232-.671.077-.31-.155-1.308-.482-2.491-1.537-.919-.82-1.54-1.832-1.72-2.142-.18-.31-.019-.477.136-.631.139-.139.31-.361.464-.541.155-.181.206-.31.31-.515.103-.206.052-.387-.026-.541-.077-.155-.694-1.676-.951-2.293-.25-.609-.504-.526-.693-.536l-.587-.01c-.206 0-.541.077-.824.387-.282.31-1.08 1.057-1.08 2.578 0 1.52 1.107 2.99 1.262 3.196.155.206 2.178 3.325 5.276 4.662.737.318 1.313.508 1.761.649.741.235 1.415.201 1.947.122.593-.088 1.829-.748 2.086-1.47.257-.721.257-1.34.181-1.47-.077-.13-.284-.206-.593-.361z"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Telegram -->
                            <div>
                                <label
                                    class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-3 ml-1">Official Telegram Username or Link (Optional)</label>
                                <div class="relative group">
                                    <input type="text" name="telegram" value="<?= htmlspecialchars($admin['telegram'] ?? '') ?>"
                                        placeholder="e.g. username or https://t.me/..."
                                        class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-5 py-4 focus:ring-4 focus:ring-sky-500/10 focus:border-sky-500 outline-none transition-all placeholder:text-gray-300">
                                    <div class="absolute right-5 top-1/2 -translate-y-1/2 text-gray-300 pointer-events-none">
                                        <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M20.665 3.717l-17.73 6.837c-1.213.486-1.205 1.161-.222 1.462l4.552 1.42 1.566 4.802c.188.518.093.722.613.722.4 0 .584-.183.805-.403l2.215-2.152 4.607 3.403c.848.467 1.457.227 1.668-.785l3.024-14.25c.309-1.239-.473-1.8-1.282-1.432z"/>
                                        </svg>
                                    </div>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-2 ml-1">This info will be displayed on listings
                                    posted via the admin panel.</p>
                            </div>
                        </div>

                        <div class="pt-4">
                            <button type="submit"
                                class="w-full bg-gray-900 hover:bg-black text-white font-bold py-4 rounded-2xl shadow-xl transition-all transform hover:-translate-y-1 active:scale-95 text-lg">
                                Update Company Profile
                            </button>
                        </div>
                    </form>
                </div>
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