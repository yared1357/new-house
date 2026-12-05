<?php
require_once 'admin/includes/db.php';
require_once 'includes/site_branding.php';

$siteBranding = get_site_branding($pdo);
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $message = $_POST['message'] ?? '';

    if (!empty($name) && !empty($phone) && !empty($message)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, phone, email, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $message]);
            header("Location: contact.php?msg=success");
            exit();
        } catch (PDOException $e) {
            $msg = "Error: " . $e->getMessage();
            $msg_type = "error";
        }
    } else {
        $msg = "Please fill in all mandatory fields.";
        $msg_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="<?= htmlspecialchars($siteBranding['header_background'], ENT_QUOTES, 'UTF-8') ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($siteBranding['site_name'], ENT_QUOTES, 'UTF-8') ?>">
    <link rel="manifest" href="/house/manifest.php">
    <link rel="icon" type="image/png" sizes="192x192" href="/house/assets/pwa-icon-192.png">
    <link rel="apple-touch-icon" href="/house/assets/pwa-icon-192.png">
    <title>Contact Us | <?= htmlspecialchars($siteBranding['site_name']) ?></title>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;1,600&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <?php render_site_branding_styles($siteBranding); ?>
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
        body {
            font-family: 'Outfit', sans-serif;
            background: #fafafa;
        }

        .font-serif {
            font-family: 'Playfair Display', serif;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
    </style>
</head>

<body class="text-gray-900 leading-relaxed min-h-screen flex flex-col">

    <!-- Header (Simplified for Contact Page) -->
    <header class="site-public-header bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex justify-between items-center">
            <a href="index.php" class="flex items-center gap-2">
                <?php if (!empty($siteBranding['logo_path'])): ?>
                    <?php render_site_brand($siteBranding, 'h-10 max-w-48', 'site-brand-name font-serif text-2xl font-bold tracking-tight'); ?>
                <?php else: ?>
                    <span class="site-brand-name font-serif text-2xl font-bold tracking-tight"><?= htmlspecialchars($siteBranding['site_name']) ?></span>
                <?php endif; ?>
            </a>
            <div class="flex items-center gap-3" data-pwa-header-actions>
                <a href="index.php"
                    class="text-gray-500 hover:text-brand-600 font-medium transition-colors flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to Home
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center py-20 px-4">
        <div
            class="max-w-5xl w-full grid grid-cols-1 lg:grid-cols-2 gap-12 bg-white rounded-[2.5rem] shadow-2xl overflow-hidden border border-gray-100">

            <!-- Info Side -->
            <div class="bg-brand-900 p-12 text-white flex flex-col justify-between relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 w-64 h-64 bg-brand-600/20 rounded-full -translate-y-1/2 translate-x-1/2 blur-3xl">
                </div>
                <div
                    class="absolute bottom-0 left-0 w-64 h-64 bg-blue-500/20 rounded-full translate-y-1/2 -translate-x-1/2 blur-3xl">
                </div>

                <div class="relative z-10">
                    <h2 class="text-4xl md:text-5xl font-serif font-bold mb-6">Let's start a conversation</h2>
                    <p class="text-brand-100 text-lg mb-12 font-light">Whether you're looking to buy, rent, or sell, our
                        team is here to guide you through every step of your international real estate journey.</p>
                </div>

                <div class="space-y-8 relative z-10">
                    <div class="flex items-start gap-4">
                        <div class="p-3 bg-brand-800 rounded-xl text-brand-400">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-brand-400 uppercase tracking-widest mb-1">Email Us</p>
                            <p class="text-xl font-bold">contact@luxeestate.com</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="p-3 bg-brand-800 rounded-xl text-brand-400">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1.061A29.087 29.087 0 015 5.555V5zm14 4.243a2 2 0 01.707 2.93l-1.39 2.085a8.031 8.031 0 01-4.34-4.34l2.085-1.39a2 2 0 012.93.707z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-brand-400 uppercase tracking-widest mb-1">Call Us</p>
                            <p class="text-xl font-bold">+1 (234) 567 890</p>
                        </div>
                    </div>
                </div>

                <div class="pt-12 relative z-10">
                    <div class="flex gap-4">
                        <a href="#" target="_blank"
                            class="w-10 h-10 rounded-full border border-brand-700 flex items-center justify-center hover:bg-white hover:text-brand-900 transition-all cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" />
                            </svg>
                        </a>
                        <a href="#" target="_blank"
                            class="w-10 h-10 rounded-full border border-brand-700 flex items-center justify-center hover:bg-white hover:text-brand-900 transition-all cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M8.29 20.251c7.547 0 11.675-6.253 11.675-11.675 0-.178 0-.355-.012-.53A8.348 8.348 0 0022 5.92a8.19 8.19 0 01-2.357.646 4.118 4.118 0 001.804-2.27 8.224 8.224 0 01-2.605.996 4.107 4.107 0 00-6.993 3.743 11.65 11.65 0 01-8.457-4.287 4.106 4.106 0 001.27 5.477A4.072 4.072 0 012.8 9.713v.052a4.105 4.105 0 003.292 4.022 4.095 4.095 0 01-1.853.07 4.108 4.108 0 003.834 2.85A8.233 8.233 0 012 18.407a11.616 11.616 0 006.29 1.84" />
                            </svg>
                        </a>
                        <a href="#" target="_blank"
                            class="w-10 h-10 rounded-full border border-brand-700 flex items-center justify-center hover:bg-white hover:text-brand-900 transition-all cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd"
                                    d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.468 2.52c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.975.045-1.504.207-1.857.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.975.207 1.504.344 1.857.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z"
                                    clip-rule="evenodd" />
                            </svg>
                        </a>
                        <a href="https://yared.infinityfreeapp.com/" target="_blank"
                            class="w-10 h-10 rounded-full border border-brand-700 flex items-center justify-center hover:bg-white hover:text-brand-900 transition-all cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Form Side -->
            <div class="p-12 lg:p-16">
                <?php if ($msg || (isset($_GET['msg']) && $_GET['msg'] === 'success')): ?>
                    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'success'): ?>
                        <div id="successMessage"
                            class="mb-8 p-4 rounded-2xl border bg-green-50 border-green-100 text-green-600 flex items-center gap-3 animate-fade-in transition-opacity duration-500">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd" />
                            </svg>
                            Thank you! Your message has been sent successfully. We will contact you soon.
                        </div>
                        <script>
                            setTimeout(function () {
                                const msg = document.getElementById('successMessage');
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
                    <?php else: ?>
                        <div
                            class="mb-8 p-4 rounded-2xl border <?php echo $msg_type === 'success' ? 'bg-green-50 border-green-100 text-green-600' : 'bg-red-50 border-red-100 text-red-600'; ?> flex items-center gap-3 animate-fade-in">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd" />
                            </svg>
                            <?php echo $msg; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest">Full Name
                            *</label>
                        <input type="text" name="name" required placeholder="Enter your name"
                            class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:ring-2 focus:ring-brand-500 outline-none transition-all placeholder:text-gray-300">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest">Phone Number
                                *</label>
                            <input type="tel" name="phone" required placeholder="+251..."
                                oninput="this.value = this.value.replace(/[^0-9+ ]/g, '')"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:ring-2 focus:ring-brand-500 outline-none transition-all placeholder:text-gray-300">
                        </div>
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest">Email Address <span class="font-medium normal-case tracking-normal text-gray-400">(Optional)</span>
                            </label>
                            <input type="email" name="email" placeholder="email@example.com"
                                class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:ring-2 focus:ring-brand-500 outline-none transition-all placeholder:text-gray-300">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest">Your Message
                            *</label>
                        <textarea name="message" required rows="4" placeholder="How can we help you?"
                            class="w-full bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4 focus:ring-2 focus:ring-brand-500 outline-none transition-all placeholder:text-gray-300 resize-none"></textarea>
                    </div>

                    <button type="submit"
                        class="w-full bg-gray-900 text-white font-bold py-5 rounded-2xl shadow-xl hover:bg-brand-600 transition-all transform hover:-translate-y-1 active:scale-95 flex items-center justify-center gap-3 group">
                        Send Message
                        <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                    <p class="text-center text-xs text-gray-400 mt-4">By clicking "Send Message", you agree to our
                        privacy policy and terms.</p>
                </form>
            </div>
        </div>
    </main>

    <!-- Footer Space -->
    <footer class="site-public-footer py-10 text-center text-gray-400 text-sm border-t border-gray-100 bg-white">
        Copyright&copy; <?php echo date('Y'); ?> <?= htmlspecialchars($siteBranding['site_name']) ?>. Designed by <a href="https://yared.infinityfreeapp.com/"
            target="_blank" class="text-brand-600 font-bold hover:underline">Y-Global System Solution</a> All rights
        reserved.
    </footer>
    <script src="/house/assets/pwa-register.js" defer></script>
</body>

</html>