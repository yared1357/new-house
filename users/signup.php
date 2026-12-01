<?php
require_once 'includes/company_mode.php';
session_start();
require_once '../admin/includes/db.php';
require_once 'includes/google_config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phoneInput = trim($_POST['phone'] ?? '');
    $phone = preg_replace('/[\s().-]/', '', $phoneInput);
    $password = $_POST['password'] ?? '';

    if ($fullname === '' || $email === '' || $phoneInput === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (
        (($phone[0] ?? '') === '+' && !preg_match('/^\+[1-9][0-9]{6,14}$/', $phone)) ||
        (($phone[0] ?? '') !== '+' && !preg_match('/^[0-9]{7,20}$/', $phone))
    ) {
        $error = 'Enter a valid phone number with its country code, for example +251926862255.';
    } elseif (strlen($password) < 8) {
        $error = 'Your password must be at least 8 characters.';
    } else {
        $phoneRaw = trim($_POST['phone_raw'] ?? '');
        $phoneRawDigits = preg_replace('/\D+/', '', $phoneRaw);
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR phone IN (?, ?, ?) LIMIT 1');
        $stmt->execute([$email, $phone, $phoneRaw, $phoneRawDigits]);
        if ($stmt->fetch()) {
            $error = 'An account with this email or phone number already exists. Please log in instead.';
        } else {
            try {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (fullname, email, phone, password, status) VALUES (?, ?, ?, ?, 'active')"
                );
                $stmt->execute([$fullname, $email, $phone, $passwordHash]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['user_name'] = $fullname;
                header('Location: index.php');
                exit();
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'An account with this email or phone number already exists. Please log in instead.';
                } else {
                    error_log('User signup database error: ' . $e->getMessage());
                    $error = 'Could not create your account. Please try again.';
                }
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
    <title>Join | LuxeEstate</title>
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
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-20px) scale(1.05); }
        }

        .animate-float {
            animation: float 10s ease-in-out infinite;
        }

        .google-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            max-width: none;
            padding: 12px 20px;
            background: #ffffff;
            border: 2px solid #e2e8f0;
            border-radius: 9999px;
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .google-btn:hover {
            border-color: #0284c7;
            box-shadow: 0 4px 16px rgba(2, 132, 199, 0.15);
            transform: translateY(-1px);
            color: #0284c7;
        }

        .google-btn:active {
            transform: translateY(0);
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

            .google-btn {
                max-width: none;
                padding-inline: 1rem;
            }
        }
    </style>
</head>

<body class="bg-mesh min-h-[100svh] flex flex-col items-center justify-start lg:justify-center py-4 sm:py-6 px-3 sm:px-4 relative overflow-x-hidden">
    <!-- Decorative Background Blobs -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div class="absolute -top-[10%] -left-[10%] w-[50%] h-[50%] rounded-full bg-brand-500/10 blur-[120px] animate-float"></div>
        <div class="absolute -bottom-[10%] -right-[10%] w-[50%] h-[50%] rounded-full bg-blue-500/10 blur-[120px] animate-float"
            style="animation-delay: -5s;"></div>
    </div>

    <!-- Top Navigation -->
    <div class="fixed top-0 left-0 w-full p-3 md:p-6 z-50 flex justify-center items-center pointer-events-none">
        <div class="pointer-events-auto flex items-center gap-2">
            <div class="w-8 h-8 md:w-10 md:h-10 bg-brand-600 rounded-lg md:rounded-xl flex items-center justify-center text-white font-bold text-sm md:text-lg shadow-lg shadow-brand-500/20">
                L</div>
            <span class="font-serif text-lg md:text-2xl font-bold text-gray-900 tracking-tight">Luxe<span
                    class="text-brand-600">Estate</span></span>
        </div>
    </div>

    <main class="w-full max-w-5xl mx-auto flex items-center justify-center pt-16 lg:pt-20">
        <div class="w-full mx-auto">
            <div class="auth-card glass-effect rounded-3xl shadow-[0_30px_90px_rgba(0,0,0,0.1)] border border-white p-5 sm:p-7 lg:p-9 w-full">
                <div class="text-center mb-4 md:mb-6">
                    <div class="md:hidden flex justify-center mb-3">
                        <div class="w-14 h-14 md:w-20 md:h-20 bg-brand-600 rounded-[1.5rem] md:rounded-[2rem] flex items-center justify-center text-white font-black text-2xl md:text-4xl shadow-2xl shadow-brand-500/20">
                            L</div>
                    </div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 tracking-tight mb-1">Sign Up</h1>
                                    </div>

                <div class="space-y-4 md:space-y-6">
                    <?php if ($error): ?>
                        <div class="rounded-xl border border-red-100 bg-red-50 p-4 text-sm font-medium text-red-600">
                            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-x-5 gap-y-3" id="signup-form">
                        <div class="space-y-1">
                            <label for="fullname" class="mb-2 block text-sm font-semibold text-gray-700">Full name</label>
                            <input type="text" id="fullname" name="fullname" required maxlength="100" autocomplete="name"
                                value="<?php echo htmlspecialchars($_POST['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 focus:border-transparent focus:ring-2 focus:ring-brand-500"
                                placeholder="Your full name">
                        </div>
                        <div class="space-y-1">
                            <label for="email" class="mb-2 block text-sm font-semibold text-gray-700">Email</label>
                            <input type="email" id="email" name="email" required maxlength="100" autocomplete="email"
                                value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 focus:border-transparent focus:ring-2 focus:ring-brand-500"
                                placeholder="you@example.com">
                        </div>
                        <div class="space-y-1">
                            <label for="phone" class="mb-2 block text-sm font-semibold text-gray-700">Phone number</label>
                            <input type="tel" id="phone" name="phone" required maxlength="24" autocomplete="tel"
                                inputmode="tel"
                                value="<?php echo htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 focus:border-transparent focus:ring-2 focus:ring-brand-500"
                                placeholder="Choose a country and enter your number">
                            <input type="hidden" name="phone_raw" id="phone-raw">
                             </div>
                        <div class="space-y-1">
                            <label for="password" class="mb-2 block text-sm font-semibold text-gray-700">Password</label>
                            <input type="password" id="password" name="password" required minlength="8"
                                autocomplete="new-password"
                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 focus:border-transparent focus:ring-2 focus:ring-brand-500"
                                placeholder="At least 8 characters">
                        </div>
                        <button type="submit"
                            class="md:col-span-2 w-full rounded-xl bg-brand-600 px-4 py-3 font-bold text-white transition-colors hover:bg-brand-700">
                            Create account
                        </button>
                    </form>

                    <div class="flex items-center gap-4 text-xs font-semibold uppercase tracking-widest text-gray-400">
                        <span class="h-px flex-1 bg-gray-200"></span>
                        or
                        <span class="h-px flex-1 bg-gray-200"></span>
                    </div>

                    <div class="flex justify-center">
                        <?php
                        $google_auth_url = google_oauth_url('signup');
                        ?>
                        <a href="<?php echo htmlspecialchars($google_auth_url, ENT_QUOTES, 'UTF-8'); ?>" class="google-btn">
                            <!-- Google Logo SVG -->
                            <svg width="20" height="20" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                                <path fill="none" d="M0 0h48v48H0z"/>
                            </svg>
                            Sign up with Google
                        </a>
                    </div>

                    <div class="pt-4 md:pt-5 border-t border-gray-100">
                        <p class="text-[10px] text-black text-center leading-relaxed font-bold uppercase tracking-[0.15em] mb-2">
                            Already have an account?
                        </p>
                        <p class="text-[11px] font-black text-gray-400 text-center uppercase tracking-widest leading-none">
                            <a href="login.php"
                                class="text-brand-600 hover:text-brand-700 transition-colors border-b-2 border-brand-100 pb-0.5 ml-1">Login
                                Here</a>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Back to Website Button -->
            <div class="mt-3 md:mt-4 flex justify-center">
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
        const signupForm = document.getElementById('signup-form');
        const phoneRawInput = document.getElementById('phone-raw');
        const phoneWidget = window.intlTelInput(phoneInput, {
            initialCountry: 'et',
            separateDialCode: true,
            nationalMode: true,
            formatOnDisplay: true,
            loadUtils: () => import('https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/utils.js')
        });

        signupForm.addEventListener('submit', (event) => {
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