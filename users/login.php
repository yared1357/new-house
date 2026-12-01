<?php
require_once 'includes/company_mode.php';
session_start();
require_once '../admin/includes/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
if (isset($_SESSION['admin_id'])) {
    header("Location: ../admin/index.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $phoneRaw = trim($_POST['phone_raw'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($phone !== '' && $password !== '') {
        $phoneDigits = preg_replace('/\D+/', '', $phoneRaw);
        $candidates = array_values(array_unique(array_filter([$phone, $phoneRaw, $phoneDigits])));
        $placeholders = implode(', ', array_fill(0, count($candidates), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, fullname, password, status FROM users WHERE phone IN ($placeholders) LIMIT 2"
        );
        $stmt->execute($candidates);
        $users = $stmt->fetchAll();
        $user = count($users) === 1 ? $users[0] : false;

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'banned') {
                $error = 'Your account has been suspended. Please contact support.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                header('Location: index.php');
                exit();
            }
        } else {
            $error = 'Invalid phone number or password. Enter the number with the same country code used at sign-up.';
        }
    } else {
        $error = 'Please enter your phone number and password.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | LuxeEstate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/css/intlTelInput.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            900: '#0c4a6e',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .glass-effect {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        .bg-mesh {
            background-color: #ffffff;
            background-image:
                radial-gradient(at 0% 0%, hsla(199, 89%, 48%, 0.08) 0, transparent 50%),
                radial-gradient(at 100% 0%, hsla(187, 89%, 48%, 0.08) 0, transparent 50%),
                radial-gradient(at 100% 100%, hsla(199, 89%, 48%, 0.08) 0, transparent 50%),
                radial-gradient(at 0% 100%, hsla(187, 89%, 48%, 0.08) 0, transparent 50%);
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0) scale(1);
            }

            50% {
                transform: translateY(-20px) scale(1.05);
            }
        }

        .animate-float {
            animation: float 10s ease-in-out infinite;
        }

        .iti {
            width: 100%;
        }

        .iti input {
            width: 100%;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 1.125rem;
                border-radius: 1.25rem;
            }

        }
    </style>
</head>

<body class="bg-mesh min-h-[100svh] flex flex-col items-center justify-start lg:justify-center py-4 sm:py-6 px-3 sm:px-4 relative overflow-x-hidden">
    <!-- Decorative Background Blobs -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div
            class="absolute -top-[10%] -left-[10%] w-[50%] h-[50%] rounded-full bg-brand-500/10 blur-[120px] animate-float">
        </div>
        <div class="absolute -bottom-[10%] -right-[10%] w-[50%] h-[50%] rounded-full bg-blue-500/10 blur-[120px] animate-float"
            style="animation-delay: -5s;"></div>
    </div>

    <!-- Top Navigation -->
    <div class="fixed top-0 left-0 w-full p-3 md:p-6 z-50 flex justify-center items-center pointer-events-none">
        <div class="pointer-events-auto flex items-center gap-2">
            <div
                class="w-8 h-8 md:w-10 md:h-10 bg-brand-600 rounded-lg md:rounded-xl flex items-center justify-center text-white font-bold text-sm md:text-lg shadow-lg shadow-brand-500/20">
                L</div>
            <span class="font-serif text-lg md:text-2xl font-bold text-gray-900 tracking-tight">Luxe<span
                    class="text-brand-600">Estate</span></span>
        </div>
    </div>

    <main class="w-full max-w-3xl mx-auto flex items-center justify-center pt-16 lg:pt-20">
        <div class="w-full mx-auto">
            <div
                class="auth-card glass-effect rounded-3xl shadow-[0_30px_90px_rgba(0,0,0,0.1)] border border-white p-5 sm:p-7 lg:p-9 w-full">
                <div class="text-center mb-4 md:mb-6">
                    <div class="md:hidden flex justify-center mb-3">
                        <div
                            class="w-14 h-14 md:w-20 md:h-20 bg-brand-600 rounded-[1.5rem] md:rounded-[2rem] flex items-center justify-center text-white font-black text-2xl md:text-4xl shadow-2xl shadow-brand-500/20">
                            L</div>
                    </div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 tracking-tight mb-1">Welcome</h1>
                    <p class="text-black text-[10px] md:text-[11px] font-bold uppercase tracking-[0.2em]">
                        Login
                    </p>
                   
                </div>

                <div class="space-y-4 md:space-y-5">
                    <?php if ($error): ?>
                        <div class="rounded-xl border border-red-100 bg-red-50 p-4 text-sm font-medium text-red-600">
                            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-x-5 gap-y-3" id="login-form">
                        <div class="space-y-1">
                            <label for="phone" class="mb-2 block text-sm font-semibold text-gray-700">Phone number</label>
                            <input type="tel" id="phone" name="phone" required autocomplete="tel" inputmode="tel"
                                value="<?php echo htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 focus:border-transparent focus:ring-2 focus:ring-brand-500"
                                placeholder="Your phone number">
                            <input type="hidden" name="phone_raw" id="phone-raw">
                           </div>
                        <div class="space-y-1">
                            <label for="password" class="mb-2 block text-sm font-semibold text-gray-700">Password</label>
                            <input type="password" id="password" name="password" required autocomplete="current-password"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 focus:border-transparent focus:ring-2 focus:ring-brand-500"
                                placeholder="Your password">
                        </div>
                        <button type="submit"
                            class="md:col-span-2 w-full rounded-xl bg-brand-600 px-4 py-3 font-bold text-white transition-colors hover:bg-brand-700">
                            Sign in with phone
                        </button>
                    </form>

                    <div class="pt-4 md:pt-5 border-t border-gray-100">
                        <p
                            class="text-[11px] font-black text-gray-400 text-center uppercase tracking-widest leading-none">
                            Are you new? <a href="signup.php"
                                class="text-brand-600 hover:text-brand-700 transition-colors ml-1 border-b-2 border-brand-100 pb-0.5">Like
                                to Sign Up</a>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Back to Website Button -->
            <div class="mt-3 md:mt-4 flex justify-center pb-4">
                <a href="../index.php"
                    class="flex items-center gap-2 bg-gray-100 hover:bg-brand-600 text-gray-700 hover:text-white px-6 py-3 rounded-full transition-all group shadow-md hover:shadow-lg">
                    <svg class="w-4 h-4 transform group-hover:-translate-x-1 transition-transform" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span class="text-xs md:text-sm font-bold uppercase tracking-wider">Back to Website</span>
                </a>
            </div>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/intlTelInput.min.js"></script>
    <script>
        const phoneInput = document.getElementById('phone');
        const loginForm = document.getElementById('login-form');
        const phoneRawInput = document.getElementById('phone-raw');
        const phoneWidget = window.intlTelInput(phoneInput, {
            initialCountry: 'et',
            separateDialCode: true,
            nationalMode: true,
            formatOnDisplay: true,
            loadUtils: () => import('https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/utils.js')
        });

        loginForm.addEventListener('submit', (event) => {
            const rawNumber = phoneInput.value.trim();
            if (!phoneWidget.isValidNumber()) {
                event.preventDefault();
                phoneInput.setCustomValidity('Enter a valid phone number for the selected country.');
                phoneInput.reportValidity();
                return;
            }

            phoneInput.setCustomValidity('');
            phoneRawInput.value = rawNumber;
            phoneInput.value = phoneWidget.getNumber();
        });

        phoneInput.addEventListener('input', () => phoneInput.setCustomValidity(''));
    </script>
</body>

</html>