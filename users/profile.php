<?php
require_once 'includes/company_mode.php';
session_start();
require_once '../admin/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $phone = trim($_POST['phone']);
    $phone = $phone === '' ? null : $phone;
    $whatsapp = trim($_POST['whatsapp']);
    $whatsapp = $whatsapp === '' ? null : $whatsapp;
    $telegram = trim($_POST['telegram']);
    $telegram = $telegram === '' ? null : $telegram;

    if (empty($fullname)) {
        $error = "Full name is required.";
    } else {
        // Update profile
        $stmt = $pdo->prepare("UPDATE users SET fullname = ?, phone = ?, whatsapp = ?, telegram = ? WHERE id = ?");
        if ($stmt->execute([$fullname, $phone, $whatsapp, $telegram, $user_id])) {
            $success = "Profile updated successfully!";
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            // Update session name if changed
            $_SESSION['user_name'] = $user['fullname'];
        } else {
            $error = "Failed to update profile.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | LuxeEstate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        @media (max-width: 768px) {
            .mobile-label {
                font-size: 10px !important;
            }

            .mobile-input {
                font-size: 14px !important;
                padding: 12px !important;
            }

            .mobile-title {
                font-size: 18px !important;
            }

            .mobile-subtitle {
                font-size: 10px !important;
            }
        }
    </style>
</head>

<body class="bg-gray-50 flex h-screen overflow-hidden">

    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 md:ml-64 transition-all duration-300">
        <!-- Header -->
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 p-3 md:p-6 sticky top-0 z-20">
            <div class="max-w-7xl mx-auto w-full">
                <h1 class="mobile-title text-xl md:text-2xl font-bold text-gray-900">Account Settings</h1>
                <p class="mobile-subtitle text-xs text-gray-400">Manage your personal information</p>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-3 md:p-8 custom-scrollbar pt-16 md:pt-8">
            <div class="max-w-2xl mx-auto pb-10 md:pb-20">

                <?php if ($error): ?>
                    <div
                        class="bg-red-50 text-red-600 p-3 rounded-xl mb-4 border border-red-100 text-xs font-medium flex items-center gap-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div
                        class="bg-green-50 text-green-600 p-3 rounded-xl mb-4 border border-green-100 text-xs font-medium flex items-center gap-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <div class="bg-white rounded-2xl md:rounded-[2.5rem] shadow-sm p-4 md:p-12 border border-gray-100">
                    <form method="POST" class="space-y-4 md:space-y-8">
                        <!-- Profile Identification -->
                        <div
                            class="flex flex-col sm:flex-row items-center sm:items-center gap-4 sm:gap-6 pb-4 md:pb-8 border-b border-gray-50">
                            <div
                                class="w-16 h-16 md:w-20 md:h-20 bg-gradient-to-br from-blue-500 to-blue-700 rounded-2xl md:rounded-3xl flex items-center justify-center text-white text-2xl md:text-3xl font-bold shadow-lg shadow-blue-500/30">
                                <?= strtoupper(substr($user['fullname'], 0, 1)) ?>
                            </div>
                            <div class="text-center sm:text-left w-full">
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Full
                                    Name</label>
                                <input type="text" name="fullname" required
                                    value="<?= htmlspecialchars($user['fullname']) ?>"
                                    class="mobile-input text-lg md:text-xl font-bold text-gray-900 bg-transparent border-b border-gray-200 focus:border-blue-500 outline-none w-full py-1 transition-colors"
                                    placeholder="Your Name">
                                <p class="text-xs md:text-sm text-gray-400 font-medium mt-1">
                                    <?= htmlspecialchars($user['email']) ?>
                                </p>
                                <span
                                    class="inline-block mt-2 px-3 py-1 bg-blue-50 text-blue-600 text-[9px] md:text-[10px] font-bold uppercase tracking-wider rounded-full">Google
                                    Authenticated</span>
                            </div>
                        </div>

                        <!-- Phone Number Section -->
                        <div class="space-y-6">
                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3 ml-1">Contact
                                    Phone Number (Optional)</label>
                                <div class="relative group">
                                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                                        placeholder="+1 234 567 890"
                                        class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all placeholder:text-gray-300">
                                    <div class="absolute right-4 md:right-5 top-1/2 -translate-y-1/2 text-gray-300">
                                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3 ml-1">WhatsApp
                                    Number or Link (Optional)</label>
                                <div class="relative group">
                                    <input type="text" name="whatsapp"
                                        value="<?= htmlspecialchars($user['whatsapp'] ?? '') ?>"
                                        placeholder="e.g. 251911223344 or https://wa.me/..."
                                        class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-green-500/10 focus:border-green-500 outline-none transition-all placeholder:text-gray-300">
                                    <div class="absolute right-4 md:right-5 top-1/2 -translate-y-1/2 text-gray-300">
                                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="currentColor" viewBox="0 0 24 24">
                                            <path
                                                d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.435-9.89 9.886-.001 2.225.68 4.391 1.968 6.158l-.983 3.591 3.505-.919zM17.401 14.382c-.31-.155-1.829-.903-2.112-1.006-.282-.103-.488-.155-.694.155-.205.31-.796 1.006-.976 1.212-.18.206-.361.232-.671.077-.31-.155-1.308-.482-2.491-1.537-.919-.82-1.54-1.832-1.72-2.142-.18-.31-.019-.477.136-.631.139-.139.31-.361.464-.541.155-.181.206-.31.31-.515.103-.206.052-.387-.026-.541-.077-.155-.694-1.676-.951-2.293-.25-.609-.504-.526-.693-.536l-.587-.01c-.206 0-.541.077-.824.387-.282.31-1.08 1.057-1.08 2.578 0 1.52 1.107 2.99 1.262 3.196.155.206 2.178 3.325 5.276 4.662.737.318 1.313.508 1.761.649.741.235 1.415.201 1.947.122.593-.088 1.829-.748 2.086-1.47.257-.721.257-1.34.181-1.47-.077-.13-.284-.206-.593-.361z" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label
                                    class="mobile-label block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 md:mb-3 ml-1">Telegram
                                    Username or Link (Optional)</label>
                                <div class="relative group">
                                    <input type="text" name="telegram"
                                        value="<?= htmlspecialchars($user['telegram'] ?? '') ?>"
                                        placeholder="e.g. username or https://t.me/..."
                                        class="mobile-input w-full bg-gray-50 border border-gray-200 rounded-xl md:rounded-2xl px-4 md:px-5 py-3 md:py-4 text-sm focus:ring-2 focus:ring-sky-500/10 focus:border-sky-500 outline-none transition-all placeholder:text-gray-300">
                                    <div class="absolute right-4 md:right-5 top-1/2 -translate-y-1/2 text-gray-300">
                                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="currentColor" viewBox="0 0 24 24">
                                            <path
                                                d="M20.665 3.717l-17.73 6.837c-1.213.486-1.205 1.161-.222 1.462l4.552 1.42 1.566 4.802c.188.518.093.722.613.722.4 0 .584-.183.805-.403l2.215-2.152 4.607 3.403c.848.467 1.457.227 1.668-.785l3.024-14.25c.309-1.239-.473-1.8-1.282-1.432z" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 md:pt-4">
                            <button type="submit"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 md:py-4 rounded-xl md:rounded-2xl shadow-lg md:shadow-xl shadow-blue-500/30 transition-all text-sm md:text-lg">
                                Update Profile
                            </button>
                        </div>
                    </form>
                </div>

                <div
                    class="mt-4 md:mt-8 p-4 md:p-6 bg-amber-50 rounded-xl md:rounded-[2rem] border border-amber-100 flex items-start gap-3 md:gap-4">
                    <div
                        class="w-8 h-8 md:w-10 md:h-10 bg-white rounded-lg md:rounded-xl flex items-center justify-center text-amber-500 flex-shrink-0 shadow-sm border border-amber-50">
                        <svg class="w-4 h-4 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs md:text-sm font-bold text-amber-900 mb-1">Why is my phone needed?</h4>
                        <p class="text-[10px] md:text-xs text-amber-700 leading-relaxed">Adding a phone number helps
                            other members
                            contact you regarding your property listings. Since you are using Google Authentication,
                            this is an optional but highly recommended step for serious listers.</p>
                    </div>
                </div>

            </div>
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