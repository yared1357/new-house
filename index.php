<!DOCTYPE html>
<?php
require_once 'admin/includes/db.php';
require_once 'includes/site_branding.php';
session_start();

$siteBranding = get_site_branding($pdo);
$aboutSettings = $pdo->query(
    'SELECT about_title, about_content, about_image, about_title_color, about_content_color, about_alignment, about_title_font, about_content_font, about_title_size, about_content_size, about_title_bold, about_title_italic, about_content_bold, about_content_italic FROM site_settings WHERE id = 1'
)->fetch(PDO::FETCH_ASSOC) ?: [];
$aboutPrinciples = $pdo->query('SELECT title, content FROM about_info_cards ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
$aboutLeadership = $pdo->query('SELECT name, title, bio, image_path, image_side FROM about_leadership ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
foreach ($aboutPrinciples as &$principle) {
    $principle['content'] = preg_replace('/(?:\r\n|\r|\n)[ \t]*(?:\r\n|\r|\n)+/', "\n", (string) $principle['content']) ?? (string) $principle['content'];
}
unset($principle);
foreach ($aboutLeadership as &$leader) {
    $leader['bio'] = preg_replace('/(?:\r\n|\r|\n)[ \t]*(?:\r\n|\r|\n)+/', "\n", (string) ($leader['bio'] ?? '')) ?? (string) ($leader['bio'] ?? '');
}
unset($leader);
$aboutTitle = trim((string) ($aboutSettings['about_title'] ?? '')) ?: 'A Better Way to Find Your Next Home';
$aboutContent = trim((string) ($aboutSettings['about_content'] ?? '')) ?: 'At ' . $siteBranding['site_name'] . ', we help people find a home that fits their needs. Contact our team to learn more about our properties and services.';
$aboutContent = preg_replace('/(?:\r\n|\r|\n)[ \t]*(?:\r\n|\r|\n)+/', "\n", $aboutContent) ?? $aboutContent;
$aboutImage = (string) ($aboutSettings['about_image'] ?? 'assets/images/house.jpg');
$aboutImages = $pdo->query('SELECT image_path FROM about_images ORDER BY sort_order, id')->fetchAll(PDO::FETCH_COLUMN);
if (!$aboutImages) {
    $aboutImages = [$aboutImage];
}
$aboutTitleColor = is_string($aboutSettings['about_title_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $aboutSettings['about_title_color']) ? $aboutSettings['about_title_color'] : '#111827';
$aboutContentColor = is_string($aboutSettings['about_content_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $aboutSettings['about_content_color']) ? $aboutSettings['about_content_color'] : '#111827';
$aboutAlignment = in_array($aboutSettings['about_alignment'] ?? '', ['left', 'center', 'right', 'justify'], true) ? $aboutSettings['about_alignment'] : 'left';
$aboutFonts = [
    'outfit' => '"Outfit", sans-serif',
    'arial' => 'Arial, sans-serif',
    'georgia' => 'Georgia, serif',
    'verdana' => 'Verdana, sans-serif',
    'mono' => 'monospace',
    'sans' => 'Arial, sans-serif',
    'serif' => 'Georgia, serif',
];
$aboutTitleFont = $aboutFonts[$aboutSettings['about_title_font'] ?? ''] ?? $aboutFonts['serif'];
$aboutContentFont = $aboutFonts[$aboutSettings['about_content_font'] ?? ''] ?? $aboutFonts['sans'];
$aboutTitleSize = filter_var($aboutSettings['about_title_size'] ?? null, FILTER_VALIDATE_INT);
$aboutTitleSize = $aboutTitleSize !== false && $aboutTitleSize >= 20 && $aboutTitleSize <= 56 ? $aboutTitleSize : 36;
$aboutContentSize = filter_var($aboutSettings['about_content_size'] ?? null, FILTER_VALIDATE_INT);
$aboutContentSize = $aboutContentSize !== false && $aboutContentSize >= 12 && $aboutContentSize <= 24 ? $aboutContentSize : 16;
$aboutTitleWeight = (int) ($aboutSettings['about_title_bold'] ?? 1) === 1 ? 'font-bold' : 'font-normal';
$aboutTitleStyle = (int) ($aboutSettings['about_title_italic'] ?? 0) === 1 ? 'italic' : 'not-italic';
$aboutContentWeight = (int) ($aboutSettings['about_content_bold'] ?? 0) === 1 ? 'font-bold' : 'font-normal';
$aboutContentStyle = (int) ($aboutSettings['about_content_italic'] ?? 0) === 1 ? 'italic' : 'not-italic';
$aboutLeadership = array_values(array_filter($aboutLeadership, static function ($person): bool {
    return trim((string) ($person['name'] ?? '')) !== ''
        || trim((string) ($person['title'] ?? '')) !== ''
        || trim((string) ($person['bio'] ?? '')) !== ''
        || trim((string) ($person['image_path'] ?? '')) !== '';
}));
$companyContactStmt = $pdo->query("SELECT phone FROM admins WHERE id = 1");
$companyContact = $companyContactStmt->fetch(PDO::FETCH_ASSOC) ?: [];
$companyPhone = trim((string) ($companyContact['phone'] ?? ''));
$companyEmail = trim((string) ($companyContact['email'] ?? ''));

$subscribe_msg = $_SESSION['subscribe_msg'] ?? '';
$subscribe_status = $_SESSION['subscribe_status'] ?? '';

// Clear message after reading so it doesn't show on refresh
unset($_SESSION['subscribe_msg']);
unset($_SESSION['subscribe_status']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $_SESSION['subscribe_msg'] = "This email is already subscribed!";
            $_SESSION['subscribe_status'] = "error";
        } else {
            $stmt = $pdo->prepare("INSERT INTO subscribers (email) VALUES (?)");
            if ($stmt->execute([$email])) {
                $_SESSION['subscribe_msg'] = "Thank you for subscribing!";
                $_SESSION['subscribe_status'] = "success";
            } else {
                $_SESSION['subscribe_msg'] = "Something went wrong. Please try again.";
                $_SESSION['subscribe_status'] = "error";
            }
        }
    } else {
        $_SESSION['subscribe_msg'] = "Please provide a valid email address.";
        $_SESSION['subscribe_status'] = "error";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "#newsletter");
    exit();
}
// Contact Form Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $message = $_POST['message'] ?? '';

    if (!empty($name) && !empty($phone) && !empty($message)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, phone, email, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $message]);
            $_SESSION['contact_msg'] = "success";
        } catch (PDOException $e) {
            $_SESSION['contact_msg'] = "error";
        }
    } else {
        $_SESSION['contact_msg'] = "missing";
    }
    header("Location: index.php#contact");
    exit();
}

$contact_status = $_SESSION['contact_msg'] ?? '';
unset($_SESSION['contact_msg']);
?>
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
    <title><?= htmlspecialchars($siteBranding['site_name']) ?> | Premium International Real Estate</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;1,600&display=swap"
        rel="stylesheet">

    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <!-- Tailwind CSS -->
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
                        },
                        accent: '#f59e0b',
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.8s ease-out forwards',
                        'slide-in': 'slideIn 1s ease-out forwards',
                        'bounce-short': 'bounceShort 1s ease-in-out',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        slideIn: {
                            '0%': { opacity: '0', transform: 'translateX(-20px)' },
                            '100%': { opacity: '1', transform: 'translateX(0)' },
                        },
                        bounceShort: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-10px)' },
                        }
                    }
                }
            }
        }
    </script>

    <style>
        .glass-nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .about-leadership-track {
            scrollbar-width: none;
        }

        .about-leadership-track::-webkit-scrollbar {
            display: none;
        }

        .bg-mesh {
            background-color: #ffffff;
            background-image:
                radial-gradient(at 0% 0%, hsla(199, 89%, 48%, 0.03) 0, transparent 50%),
                radial-gradient(at 100% 0%, hsla(187, 89%, 48%, 0.03) 0, transparent 50%);
        }

        @keyframes contact-icon-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        .contact-icon-float {
            animation: contact-icon-float 3.5s ease-in-out infinite;
        }

        .contact-icon-float-delayed {
            animation-delay: 1.2s;
        }

        .floating-contact-button {
            position: relative;
            isolation: isolate;
            background-color: var(--site-header-background);
            color: var(--site-header-text);
        }

        .floating-contact-button::before {
            position: absolute;
            z-index: -1;
            inset: -3px;
            border: 1px solid color-mix(in srgb, var(--site-header-background) 45%, var(--site-header-text));
            border-radius: 9999px;
            content: "";
            animation: contact-button-wave 3.8s ease-out infinite;
            pointer-events: none;
        }

        @keyframes contact-button-wave {
            0% {
                opacity: 0.35;
                transform: scale(1);
            }

            100% {
                opacity: 0;
                transform: scale(1.35);
            }
        }

        .floating-contact-button:hover {
            filter: brightness(1.12);
        }

        .floating-contact-button:focus-visible {
            outline: 3px solid var(--site-header-text);
            outline-offset: 4px;
        }

        @media (prefers-reduced-motion: reduce) {
            .floating-contact-button::before {
                animation: none;
            }
        }

        .hero-gradient {
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8) 0%, rgba(0, 0, 0, 0.2) 50%, rgba(0, 0, 0, 0.4) 100%);
        }

        .hero-slider .swiper-button-prev,
        .hero-slider .swiper-button-next {
            width: 3rem;
            height: 3rem;
            margin-top: 0;
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 9999px;
            background: rgba(15, 23, 42, 0.5);
            color: #fff;
            backdrop-filter: blur(12px);
            transition: background-color 160ms ease, transform 160ms ease, border-color 160ms ease;
        }

        .hero-slider .swiper-button-prev {
            left: max(1rem, calc((100vw - 80rem) / 2));
        }

        .hero-slider .swiper-button-next {
            right: max(1rem, calc((100vw - 80rem) / 2));
        }

        .hero-slider .swiper-button-prev::after,
        .hero-slider .swiper-button-next::after {
            content: none;
        }

        .hero-slider .swiper-button-prev:hover,
        .hero-slider .swiper-button-next:hover {
            transform: scale(1.06);
        }

        .hero-slider .swiper-button-prev:focus-visible,
        .hero-slider .swiper-button-next:focus-visible {
            outline: 3px solid #fff;
            outline-offset: 3px;
        }

        .hero-slider .swiper-pagination {
            bottom: 1.5rem;
        }

        .hero-slider .swiper-pagination-bullet {
            width: 0.55rem;
            height: 0.55rem;
            background: #fff;
            opacity: 0.65;
            transition: width 180ms ease, opacity 180ms ease;
        }

        .hero-slider .swiper-pagination-bullet-active {
            width: 1.5rem;
            border-radius: 9999px;
            opacity: 1;
        }

        @media (max-width: 640px) {
            .hero-slider .swiper-button-prev,
            .hero-slider .swiper-button-next {
                width: 2.625rem;
                height: 2.625rem;
            }

            .hero-slider .swiper-button-prev {
                left: 0.75rem;
            }

            .hero-slider .swiper-button-next {
                right: 0.75rem;
            }

            .hero-slider .swiper-pagination {
                bottom: 1rem;
            }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .property-card-hover:hover .property-img {
            transform: none;
        }

        .property-cover {
            display: block;
            width: 100% !important;
            height: 100% !important;
            max-width: 100%;
            object-fit: contain !important;
            object-position: center center !important;
        }

        .about-content-collapsed {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 8;
        }

        .leadership-bio-collapsed {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 8;
        }

        .about-cards-track {
            scrollbar-width: thin;
            scrollbar-color: #94a3b8 #e2e8f0;
        }

        .about-cards-track::-webkit-scrollbar {
            height: 6px;
        }

        .about-cards-track::-webkit-scrollbar-track {
            border-radius: 9999px;
            background: #e2e8f0;
        }

        .about-cards-track::-webkit-scrollbar-thumb {
            border-radius: 9999px;
            background: #94a3b8;
        }
    </style>
</head>

<body class="bg-mesh font-sans text-gray-800 antialiased selection:bg-brand-500 selection:text-white">

    <!-- Header -->
    <header
        class="site-public-header sticky top-0 w-full z-50 bg-white/80 backdrop-blur-xl border-b border-gray-100/50 transition-all duration-300"
        id="header">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16 md:h-20">
                <!-- Logo & Brand -->
                <div class="flex-shrink-0 flex items-center gap-2 sm:gap-3">
                    <?php if (!empty($siteBranding['logo_path'])): ?>
                        <?php render_site_brand($siteBranding, 'h-10 sm:h-11 max-w-16 sm:max-w-20 rounded-lg', ''); ?>
                    <?php else: ?>
                        <span class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-[1rem] bg-brand-600 text-xl font-bold text-white shadow-xl shadow-brand-500/20"><?= htmlspecialchars(strtoupper(substr($siteBranding['site_name'], 0, 1))) ?></span>
                    <?php endif; ?>
                    <span class="site-brand-name font-serif text-xl sm:text-2xl font-bold tracking-tight"><?= htmlspecialchars($siteBranding['site_name']) ?></span>
                </div>

                <!-- Desktop Menu -->
                <nav class="site-public-nav hidden md:flex items-center gap-1 rounded-full p-1.5">
                    <a href="index.php"
                        class="rounded-full px-6 py-2.5 font-black text-xs uppercase tracking-widest transition-colors">Home</a>
                    <a href="#properties"
                        class="rounded-full px-6 py-2.5 font-black text-xs uppercase tracking-widest transition-colors">Properties</a>
                    <a href="#about"
                        class="rounded-full px-6 py-2.5 font-black text-xs uppercase tracking-widest transition-colors">About</a>
                    <a href="#contact"
                        class="rounded-full px-6 py-2.5 font-black text-xs uppercase tracking-widest transition-colors">Contact</a>
                </nav>

                <!-- Public navigation action -->
                <div class="flex items-center space-x-4" data-pwa-header-actions>
                    <?php if ($siteBranding['phone_numbers']): ?>
                        <div class="relative">
                            <button type="button" id="headerPhoneMenuButton"
                                class="site-header-phone flex h-10 w-10 items-center justify-center rounded-full border shadow-sm transition focus:outline-none focus:ring-4 focus:ring-current/20"
                                aria-label="Choose a phone number to call"
                                aria-expanded="false" aria-controls="headerPhoneMenu" title="Call us">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5.75A2.75 2.75 0 0 1 5.75 3h2.1a1 1 0 0 1 .97.76l1.05 4.18a1 1 0 0 1-.5 1.12l-1.53.92a11.05 11.05 0 0 0 6.18 6.18l.92-1.53a1 1 0 0 1 1.12-.5l4.18 1.05a1 1 0 0 1 .76.97v2.1A2.75 2.75 0 0 1 18.25 21h-.5C10.16 21 3 13.84 3 5.75z" />
                                </svg>
                            </button>
                            <nav id="headerPhoneMenu" class="site-header-phone-menu absolute right-0 top-full z-50 mt-3 hidden min-w-56 overflow-hidden rounded-xl border shadow-xl"
                                aria-label="Configured phone numbers">
                                <ul class="divide-y divide-white/10">
                                    <?php foreach ($siteBranding['phone_numbers'] as $contactPhone): ?>
                                        <?php $dialablePhone = preg_replace('/[^0-9+]/', '', $contactPhone['phone']); ?>
                                        <li>
                                            <a href="tel:<?= htmlspecialchars($dialablePhone, ENT_QUOTES, 'UTF-8') ?>"
                                                class="block px-4 py-3 transition-colors">
                                                <?php if (trim($contactPhone['label']) !== ''): ?>
                                                    <span class="block text-xs font-semibold opacity-75"><?= htmlspecialchars($contactPhone['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                                <span class="block font-medium"><?= htmlspecialchars($contactPhone['phone'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section with Slider -->
    <div class="relative h-[50vh] md:h-screen w-full overflow-hidden">
        <!-- Swiper -->
        <div class="swiper mySwiper hero-slider h-full w-full">
            <div class="swiper-wrapper">
                <?php
                $stmt_sliders = $pdo->query("SELECT * FROM sliders WHERE is_active = 1 ORDER BY created_at DESC");
                $sliders = $stmt_sliders->fetchAll();
                $first = true;

                foreach ($sliders as $slide):
                    ?>
                    <div class="swiper-slide relative">
                        <div class="absolute inset-0 bg-cover bg-center"
                            style="background-image: url('<?php echo htmlspecialchars($slide['image']); ?>');"></div>
                        <div class="absolute inset-0 hero-gradient"></div>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <div
                                class="text-center text-white px-4 w-[80%] <?php echo $first ? 'opacity-0 animate-[fadeInUp_1s_ease-out_0.5s_forwards]' : ''; ?>">
                                <h1
                                    class="font-serif text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-bold mb-6 leading-[1.1] tracking-tight drop-shadow-2xl">
                                    <?php echo htmlspecialchars($slide['title']); ?>
                                </h1>
                                <?php if ($slide['description']): ?>
                                    <p class="text-lg md:text-xl text-gray-200 mb-8 max-w-2xl mx-auto font-light">
                                        <?php echo htmlspecialchars($slide['description']); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php
                    $first = false;
                endforeach;
                ?>
            </div>
            <!-- Pagination/Nav -->
            <?php if (count($sliders) > 1): ?>
                <div class="swiper-pagination" aria-label="Choose a slide"></div>
                <button type="button" class="swiper-button-prev" aria-label="Previous slide">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" />
                    </svg>
                </button>
                <button type="button" class="swiper-button-next" aria-label="Next slide">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" />
                    </svg>
                </button>
            <?php endif; ?>
        </div>
    </div>



    <!-- Dynamic Search Section -->
    <section class="relative z-30 -mt-10 px-4">
        <div class="max-w-[95%] mx-auto">
            <div class="site-property-search rounded-[2.5rem] backdrop-blur-xl shadow-2xl p-3 md:p-6 border">
                <?php
                // Fetch dynamic filter options from DB
                $locations = $pdo->query("SELECT DISTINCT location FROM properties ORDER BY location ASC")->fetchAll(PDO::FETCH_COLUMN);
                $categories = $pdo->query("SELECT DISTINCT category FROM properties WHERE category IS NOT NULL ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
                $styles = $pdo->query("SELECT DISTINCT property_type FROM properties WHERE property_type IS NOT NULL ORDER BY property_type ASC")->fetchAll(PDO::FETCH_COLUMN);
                ?>
                <form id="searchForm" method="GET" action="index.php#properties" class="flex flex-col gap-2 md:gap-3">

                    <?php if (isset($_GET['view'])): ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($_GET['view']) ?>">
                    <?php endif; ?>

                    <div class="grid grid-cols-6 lg:grid-cols-4 gap-2 md:gap-3">
                        <!-- Location -->
                        <div
                            class="site-property-search-filter col-span-3 lg:col-span-1 relative group rounded-2xl border transition-all">
                            <select name="location" onchange="this.form.submit()"
                                class="w-full bg-transparent border-none text-[12px] md:text-[13px] font-bold focus:ring-0 cursor-pointer appearance-none px-4 py-2 md:py-3 pr-8 truncate">
                                <option value="">Locations</option>
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?= htmlspecialchars($loc) ?>" <?= ($_GET['location'] ?? '') == $loc ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($loc) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div
                                class="site-property-search-arrow absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Category -->
                        <div
                            class="site-property-search-filter col-span-3 lg:col-span-1 relative group rounded-2xl border transition-all">
                            <select name="category" onchange="this.form.submit()"
                                class="w-full bg-transparent border-none text-[12px] md:text-[13px] font-bold focus:ring-0 cursor-pointer appearance-none px-4 py-2 md:py-3 pr-8 truncate">
                                <option value="">Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= ($_GET['category'] ?? '') == $cat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div
                                class="site-property-search-arrow absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Style -->
                        <div
                            class="site-property-search-filter col-span-2 lg:col-span-1 relative group rounded-2xl border transition-all">
                            <select name="property_type" onchange="this.form.submit()"
                                class="w-full bg-transparent border-none text-[12px] md:text-[13px] font-bold focus:ring-0 cursor-pointer appearance-none px-4 py-2 md:py-3 pr-8 truncate">
                                <option value="">Style</option>
                                <?php foreach ($styles as $style): ?>
                                    <option value="<?= htmlspecialchars($style) ?>" <?= ($_GET['property_type'] ?? '') == $style ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($style) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div
                                class="site-property-search-arrow absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Status -->
                        <div
                            class="site-property-search-filter col-span-2 lg:col-span-1 relative group rounded-2xl border transition-all">
                            <select name="status" onchange="this.form.submit()"
                                class="w-full bg-transparent border-none text-[12px] md:text-[13px] font-bold focus:ring-0 cursor-pointer appearance-none px-4 py-2 md:py-3 pr-8 truncate">
                                <option value="">Status</option>
                                <option value="For Sale" <?= ($_GET['status'] ?? '') == 'For Sale' ? 'selected' : '' ?>>For
                                    Sale</option>
                                <option value="For Rent" <?= ($_GET['status'] ?? '') == 'For Rent' ? 'selected' : '' ?>>For
                                    Rent</option>
                            </select>
                            <div
                                class="site-property-search-arrow absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                    </div>
                </form>


            </div>
        </div>
    </section>

    <section id="properties" class="pt-16 md:pt-24 pb-12 bg-gradient-to-b from-gray-50/50 via-white to-transparent">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-8 md:mb-16">
                <h2 class="text-3xl md:text-4xl font-serif font-bold text-gray-900 mt-2 mb-4">Featured Properties</h2>
                <div class="h-1 w-20 bg-brand-600 mx-auto rounded-full"></div>
                <?php if (!empty($_GET['location']) || !empty($_GET['status']) || !empty($_GET['q']) || !empty($_GET['category']) || !empty($_GET['property_type'])): ?>
                    <p class="mt-4 text-gray-500 italic">Showing results for your custom search
                        <a href="index.php#properties" class="text-brand-600 hover:underline ml-2">Clear All</a>
                    </p>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-6">
                <?php
                $sql = "SELECT p.*
                        FROM properties p
                        WHERE p.is_active = 1";
                $params = [];

                if (!empty($_GET['q'])) {
                    $sql .= " AND (title LIKE ? OR description LIKE ? OR location LIKE ? OR category LIKE ? OR property_type LIKE ?)";
                    $params[] = "%" . $_GET['q'] . "%";
                    $params[] = "%" . $_GET['q'] . "%";
                    $params[] = "%" . $_GET['q'] . "%";
                    $params[] = "%" . $_GET['q'] . "%";
                    $params[] = "%" . $_GET['q'] . "%";
                }

                if (!empty($_GET['location'])) {
                    $sql .= " AND location = ?";
                    $params[] = $_GET['location'];
                }

                if (!empty($_GET['status'])) {
                    $sql .= " AND status = ?";
                    $params[] = $_GET['status'];
                }

                if (!empty($_GET['category'])) {
                    $sql .= " AND category = ?";
                    $params[] = $_GET['category'];
                }

                if (!empty($_GET['property_type'])) {
                    $sql .= " AND property_type = ?";
                    $params[] = $_GET['property_type'];
                }

                $sql .= " ORDER BY created_at DESC";

                $view_all = isset($_GET['view']) && $_GET['view'] === 'all';
                if (!$view_all) {
                    $sql .= " LIMIT 6";
                }

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $properties = $stmt->fetchAll();

                if (empty($properties)): ?>
                    <div class="col-span-full text-center py-20">
                        <div class="text-gray-400 text-6xl mb-4">🏘️</div>
                        <h3 class="text-2xl font-bold text-gray-900">No properties found</h3>
                        <p class="text-gray-500 mt-2">Try adjusting your filters to find what you're looking for.</p>
                    </div>
                <?php endif;

                foreach ($properties as $prop):
                    ?>
                    <div
                        class="group bg-white rounded-2xl shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden border border-gray-100 property-card-hover">
                        <div class="relative aspect-[4/3] sm:aspect-[16/10] overflow-hidden bg-slate-100">
                            <div class="absolute top-2 left-2 sm:top-4 sm:left-4 z-10 flex gap-1 sm:gap-2">
                                <span
                                    class="bg-white/90 backdrop-blur text-gray-900 text-[8px] sm:text-xs font-bold px-1.5 sm:px-3 py-1 sm:py-1.5 rounded-full uppercase tracking-wide">
                                    <?php echo htmlspecialchars($prop['status']); ?>
                                </span>
                                <?php if ($prop['is_new']): ?>
                                    <span
                                        class="bg-brand-600/90 backdrop-blur text-white text-[8px] sm:text-xs font-bold px-1.5 sm:px-3 py-1 sm:py-1.5 rounded-full uppercase tracking-wide">New</span>
                                <?php endif; ?>
                            </div>
                            <div class="absolute top-2 right-2 sm:top-4 sm:right-4 z-10 max-w-[48%]">
                                <span
                                    class="block truncate bg-black/60 backdrop-blur text-white text-[8px] sm:text-[10px] font-bold px-1.5 sm:px-3 py-1 sm:py-1.5 rounded-full uppercase tracking-widest border border-white/20">
                                    <?php echo htmlspecialchars($prop['category']); ?>
                                </span>
                            </div>
                            <img src="<?php echo htmlspecialchars($prop['image']); ?>" alt="Property"
                                class="property-cover property-img" loading="lazy" decoding="async">
                        </div>
                        <div class="p-3 sm:p-4 xl:p-5">
                            <div class="flex flex-col items-start gap-1 sm:flex-row sm:justify-between sm:items-start sm:gap-2 mb-3 sm:mb-4">
                                <div class="min-w-0 w-full">
                                    <h3
                                        class="text-sm sm:text-lg md:text-xl font-bold text-gray-900 font-serif group-hover:text-brand-600 transition-colors line-clamp-2">
                                        <?php
                                        $title = $prop['title'];
                                        echo htmlspecialchars(mb_strlen($title) > 15 ? mb_substr($title, 0, 15) . '...' : $title);
                                        ?>
                                    </h3>
                                    <p class="text-black text-[10px] sm:text-sm mt-1 flex items-center gap-1 min-w-0">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span class="truncate"><?php echo htmlspecialchars($prop['location']); ?></span>
                                    </p>
                                </div>
                                <div class="text-left sm:text-right max-w-full">
                                    <p class="text-sm sm:text-lg md:text-xl font-bold text-brand-600 whitespace-nowrap">
                                        <span
                                            class="text-[9px] sm:text-sm font-medium text-black mr-0.5 sm:mr-1">ETB</span><?php echo htmlspecialchars(number_format($prop['price'])); ?>
                                        <span class="text-[9px] sm:text-sm text-black font-normal">
                                            <?php echo htmlspecialchars($prop['price_suffix']); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:gap-6 text-black text-[10px] sm:text-sm border-t border-gray-100 pt-3 sm:pt-4 mb-4 sm:mb-6">
                                <?php if (!empty($prop['beds']) && $prop['beds'] > 0): ?>
                                    <div class="flex items-center gap-1 sm:gap-2">
                                        <span class="font-bold text-gray-900">
                                            <?php echo $prop['beds']; ?>
                                        </span> Beds
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($prop['baths']) && $prop['baths'] > 0): ?>
                                    <div class="flex items-center gap-1 sm:gap-2">
                                        <span class="font-bold text-gray-900">
                                            <?php echo $prop['baths']; ?>
                                        </span> Baths
                                    </div>
                                <?php endif; ?>

                                <div class="flex items-center gap-1 sm:gap-2">
                                    <span class="text-black">Area:</span>
                                    <span class="font-bold text-gray-900">
                                        <?php echo htmlspecialchars($prop['sqft']); ?>
                                    </span>
                                    <span>M<sup>2</sup></span>
                                </div>
                            </div>

                            <a href="property_details.php?id=<?php echo $prop['id']; ?>"
                                class="w-full block text-center py-3 bg-blue-900 text-white font-bold rounded-xl hover:bg-brand-600 transition-all duration-300 mt-4">
                                View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-10 text-center">
                <?php
                $query_params = $_GET;
                if ($view_all) {
                    unset($query_params['view']);
                    $btn_text = "View Less Properties";
                    // Pointing Up/Collapsing icon
                    $icon_d = "M5 15l7-7 7 7";
                } else {
                    $query_params['view'] = 'all';
                    $btn_text = "View All Properties";
                    // Arrow pointing right
                    $icon_d = "M17 8l4 4m0 0l-4 4m4-4H3";
                }
                $url = 'index.php?' . http_build_query($query_params) . '#properties';
                ?>
                <a href="<?php echo $url; ?>"
                    class="inline-flex items-center justify-center px-8 py-4 border border-transparent text-base font-bold rounded-full text-brand-600 bg-brand-50 hover:bg-brand-100 transition-colors">
                    <?php echo $btn_text; ?>
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="<?php echo $icon_d; ?>" />
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- Why Choose Us / About Us -->
    <section id="about" class="relative overflow-hidden bg-slate-50 py-16 md:py-24">
        <div class="pointer-events-none absolute -left-24 top-12 h-72 w-72 rounded-full bg-sky-100/70 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-24 bottom-0 h-80 w-80 rounded-full bg-indigo-100/60 blur-3xl"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative grid grid-cols-1 items-stretch gap-8 lg:grid-cols-12 lg:gap-10">
                <div class="lg:col-span-6">
                    <div class="about-image-carousel relative aspect-[4/3] min-h-[280px] overflow-hidden rounded-[2.5rem] bg-slate-200 shadow-xl shadow-slate-900/10 lg:aspect-auto lg:min-h-[380px]" aria-label="About section images">
                        <?php foreach ($aboutImages as $imageIndex => $imagePath): ?>
                            <div data-about-slide class="absolute inset-0 transition-opacity duration-500 <?= $imageIndex === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' ?>" <?= $imageIndex === 0 ? '' : 'aria-hidden="true"' ?>>
                                <img src="<?= htmlspecialchars((string) $imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full scale-110 object-cover opacity-40 blur-2xl">
                                <img src="<?= htmlspecialchars((string) $imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($imageIndex === 0 ? $aboutTitle : $aboutTitle . ' — image ' . ($imageIndex + 1), ENT_QUOTES, 'UTF-8') ?>" class="relative z-10 h-full w-full object-contain">
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($aboutImages) > 1): ?>
                            <button type="button" data-about-image-prev aria-label="Previous About image" class="absolute left-3 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/60 bg-slate-950/45 text-white shadow-lg backdrop-blur transition hover:bg-slate-950/65 focus:outline-none focus:ring-4 focus:ring-white/40">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7" /></svg>
                            </button>
                            <button type="button" data-about-image-next aria-label="Next About image" class="absolute right-3 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/60 bg-slate-950/45 text-white shadow-lg backdrop-blur transition hover:bg-slate-950/65 focus:outline-none focus:ring-4 focus:ring-white/40">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" /></svg>
                            </button>
                            <div class="absolute bottom-4 left-1/2 z-20 flex -translate-x-1/2 items-center gap-2 rounded-full bg-slate-950/40 px-3 py-2 backdrop-blur" aria-label="Choose About image">
                                <?php foreach ($aboutImages as $imageIndex => $_imagePath): ?>
                                    <button type="button" data-about-image-dot="<?= $imageIndex ?>" aria-label="Show About image <?= $imageIndex + 1 ?>" aria-current="<?= $imageIndex === 0 ? 'true' : 'false' ?>" class="h-2.5 w-2.5 rounded-full bg-white/60 transition-all aria-[current=true]:w-6 aria-[current=true]:bg-white"></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="flex h-full flex-col justify-center rounded-[2rem] border border-white/80 bg-white/90 p-6 shadow-xl shadow-slate-900/5 backdrop-blur sm:p-8 md:p-10 lg:p-12">
                        <h2 style="color: <?= htmlspecialchars($aboutTitleColor, ENT_QUOTES, 'UTF-8') ?>; font-family: <?= htmlspecialchars($aboutTitleFont, ENT_QUOTES, 'UTF-8') ?>; font-size: clamp(<?= max(20, (int) round($aboutTitleSize * 0.72)) ?>px, 3.2vw, <?= $aboutTitleSize ?>px)"
                            class="<?= $aboutTitleWeight ?> <?= $aboutTitleStyle ?> mb-2 break-words leading-tight tracking-tight text-<?= htmlspecialchars($aboutAlignment, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($aboutTitle, ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <p id="aboutDescription" style="color: <?= htmlspecialchars($aboutContentColor, ENT_QUOTES, 'UTF-8') ?>; font-family: <?= htmlspecialchars($aboutContentFont, ENT_QUOTES, 'UTF-8') ?>; font-size: <?= $aboutContentSize ?>px"
                            class="about-content-collapsed <?= $aboutContentWeight ?> <?= $aboutContentStyle ?> leading-[1.55] whitespace-pre-line text-<?= htmlspecialchars($aboutAlignment, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($aboutContent, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <button id="aboutReadMore" type="button" aria-controls="aboutDescription" aria-expanded="false"
                            class="mt-4 hidden self-start rounded-full border border-sky-200 bg-sky-50 px-4 py-2 text-sm font-bold text-sky-800 transition hover:bg-sky-100 focus:outline-none focus:ring-4 focus:ring-sky-100">
                            Read more
                        </button>
                    </div>
                </div>
            </div>

            <?php if ($aboutPrinciples): ?>
                <div class="relative mt-8">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold text-black"></p>
                        <div class="flex gap-2">
                            <button type="button" data-about-cards-prev aria-label="Previous About cards" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-sky-100">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7" /></svg>
                            </button>
                            <button type="button" data-about-cards-next aria-label="Next About cards" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-sky-100">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" /></svg>
                            </button>
                        </div>
                    </div>
                    <div id="aboutCardsTrack" class="about-cards-track flex snap-x snap-mandatory items-stretch gap-5 overflow-x-auto overscroll-x-contain pb-3">
                    <?php foreach ($aboutPrinciples as $card): ?>
                        <article style="background-color:var(--site-header-background);border-color:color-mix(in srgb,var(--site-header-text) 20%,transparent)"
                            class="group relative flex min-h-56 w-[88%] shrink-0 snap-start flex-col overflow-hidden rounded-[1.75rem] border p-6 shadow-lg shadow-slate-900/10 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/15 sm:w-[calc(50%-0.625rem)] sm:p-7 lg:w-[calc(25%-0.9375rem)]">
                            <h3 style="color:var(--site-header-text)" class="mb-3 break-words text-xl font-bold leading-snug"><?= htmlspecialchars((string) $card['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p style="color:var(--site-header-text)" class="whitespace-pre-line text-sm leading-[1.55] text-<?= htmlspecialchars($aboutAlignment, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $card['content'], ENT_QUOTES, 'UTF-8') ?></p>
                        </article>
                    <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($aboutLeadership): ?>
                <div class="relative mt-8">
                    <?php if (count($aboutLeadership) > 1): ?>
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-slate-600">Leadership</p>
                            <div class="flex items-center gap-2">
                                <span data-leadership-count aria-live="polite" class="min-w-12 text-center text-xs font-bold tabular-nums text-slate-500">1 / <?= count($aboutLeadership) ?></span>
                                <button type="button" data-leadership-prev aria-label="Previous leadership profile" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-sky-100 disabled:cursor-not-allowed disabled:opacity-40">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7" /></svg>
                                </button>
                                <button type="button" data-leadership-next aria-label="Next leadership profile" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-sky-100 disabled:cursor-not-allowed disabled:opacity-40">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" /></svg>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div id="aboutLeadershipTrack" class="about-leadership-track flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain">
                    <?php foreach ($aboutLeadership as $person): ?>
                        <?php $imageOnRight = ($person['image_side'] ?? 'left') === 'right'; ?>
                        <article data-leadership-slide class="grid w-full shrink-0 snap-start items-center gap-6 lg:grid-cols-12 lg:gap-10">
                            <div class="order-1 flex aspect-[4/3] w-full items-center justify-center overflow-hidden rounded-[2rem] bg-slate-100 lg:col-span-5 lg:aspect-square lg:max-h-[420px] <?= $imageOnRight ? 'lg:order-2' : 'lg:order-1' ?>">
                                <?php if (!empty($person['image_path'])): ?>
                                    <img src="<?= htmlspecialchars((string) $person['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars((string) ($person['name'] ?: $person['title'] ?: 'Leadership profile'), ENT_QUOTES, 'UTF-8') ?>"
                                        class="h-full w-full object-contain">
                                <?php else: ?>
                                    <div class="flex h-full w-full items-center justify-center bg-white text-brand-600">
                                        <svg class="h-24 w-24" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.4" d="M20 21a8 8 0 0 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                                        </svg>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="order-2 self-center rounded-[2rem] border border-white/80 bg-white/90 p-6 shadow-xl shadow-slate-900/5 backdrop-blur sm:p-8 md:p-10 lg:col-span-7 lg:p-12 <?= $imageOnRight ? 'lg:order-1' : 'lg:order-2' ?>">
                                <?php if (trim((string) $person['name']) !== ''): ?>
                                    <h3 class="font-serif text-2xl font-bold leading-tight text-slate-900 sm:text-3xl"><?= htmlspecialchars((string) $person['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <?php endif; ?>
                                <?php if (trim((string) $person['title']) !== ''): ?>
                                    <p class="mt-2 text-sm font-semibold text-slate-500"><?= htmlspecialchars((string) $person['title'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <?php if (trim((string) ($person['bio'] ?? '')) !== ''): ?>
                                    <p data-leadership-bio class="leadership-bio-collapsed mt-5 whitespace-pre-line text-sm leading-[1.55] text-<?= htmlspecialchars($aboutAlignment, ENT_QUOTES, 'UTF-8') ?> text-slate-600 sm:text-base"><?= htmlspecialchars((string) $person['bio'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <template data-leadership-full-bio><?= htmlspecialchars((string) $person['bio'], ENT_QUOTES, 'UTF-8') ?></template>
                                    <button type="button" data-leadership-read-more aria-expanded="false" class="mt-3 hidden rounded-full border border-sky-200 bg-sky-50 px-4 py-2 text-sm font-bold text-sky-800 transition hover:bg-sky-100 focus:outline-none focus:ring-4 focus:ring-sky-100" aria-haspopup="dialog" aria-controls="leadershipBioDialog">
                                        Read more
                                    </button>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <dialog id="leadershipBioDialog" aria-labelledby="leadershipBioDialogTitle" class="m-auto max-h-[92vh] w-[calc(100%-2rem)] max-w-5xl overflow-y-auto rounded-[2rem] bg-white p-0 shadow-2xl backdrop:bg-slate-950/70 backdrop:backdrop-blur-sm">
        <div class="relative flex flex-col gap-6 p-5 sm:p-8 lg:p-10">
            <button type="button" data-close-leadership-dialog aria-label="Close leadership profile" class="absolute right-3 top-3 z-10 flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-sky-100">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18" /></svg>
            </button>
            <img id="leadershipBioDialogImage" alt="" class="hidden max-h-[48vh] w-full rounded-3xl bg-slate-100 object-contain">
            <div class="min-w-0 pt-10">
                <h2 id="leadershipBioDialogTitle" class="font-serif text-2xl font-bold leading-tight text-slate-900 sm:text-3xl"></h2>
                <p id="leadershipBioDialogRole" class="mt-2 text-sm font-semibold text-slate-500"></p>
                <p id="leadershipBioDialogContent" class="mt-5 whitespace-pre-line text-sm leading-[1.55] text-<?= htmlspecialchars($aboutAlignment, ENT_QUOTES, 'UTF-8') ?> text-slate-600 sm:text-base"></p>
                <div class="mt-7 flex justify-end">
                    <button type="button" data-close-leadership-dialog class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-4 focus:ring-slate-300">Close</button>
                </div>
            </div>
        </div>
    </dialog>

    <dialog id="aboutReadMoreDialog" aria-labelledby="aboutDialogTitle" class="m-auto max-h-[92vh] w-[calc(100%-2rem)] max-w-5xl overflow-hidden rounded-[2rem] bg-transparent p-0 shadow-2xl backdrop:bg-slate-950/70 backdrop:backdrop-blur-sm lg:w-[80vw] lg:max-w-none">
        <div class="relative grid max-h-[92vh] overflow-y-auto rounded-[2rem] bg-white">
            <button type="button" id="closeAboutDialog" aria-label="Close About details" class="absolute right-4 top-4 z-20 flex h-11 w-11 items-center justify-center rounded-full border border-white/70 bg-white/90 text-slate-700 shadow-lg backdrop-blur transition hover:bg-white focus:outline-none focus:ring-4 focus:ring-sky-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18" /></svg>
            </button>
            <div class="about-image-carousel relative flex h-[55vh] min-h-64 max-h-[620px] items-center justify-center overflow-hidden bg-slate-100 p-4 sm:min-h-80 sm:p-6" aria-label="About section images">
                <?php foreach ($aboutImages as $imageIndex => $imagePath): ?>
                    <div data-about-slide class="absolute inset-0 flex items-center justify-center p-4 transition-opacity duration-500 sm:p-6 <?= $imageIndex === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' ?>" <?= $imageIndex === 0 ? '' : 'aria-hidden="true"' ?>>
                        <img src="<?= htmlspecialchars((string) $imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full scale-110 object-cover opacity-40 blur-2xl">
                        <img src="<?= htmlspecialchars((string) $imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($imageIndex === 0 ? $aboutTitle : $aboutTitle . ' — image ' . ($imageIndex + 1), ENT_QUOTES, 'UTF-8') ?>" class="relative z-10 block h-auto max-h-full w-auto max-w-full rounded-2xl object-contain">
                    </div>
                <?php endforeach; ?>
                <?php if (count($aboutImages) > 1): ?>
                    <button type="button" data-about-image-prev aria-label="Previous About image" class="absolute left-3 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/60 bg-slate-950/45 text-white shadow-lg backdrop-blur transition hover:bg-slate-950/65 focus:outline-none focus:ring-4 focus:ring-white/40">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7" /></svg>
                    </button>
                    <button type="button" data-about-image-next aria-label="Next About image" class="absolute right-3 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/60 bg-slate-950/45 text-white shadow-lg backdrop-blur transition hover:bg-slate-950/65 focus:outline-none focus:ring-4 focus:ring-white/40">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" /></svg>
                    </button>
                    <div class="absolute bottom-4 left-1/2 z-20 flex -translate-x-1/2 items-center gap-2 rounded-full bg-slate-950/40 px-3 py-2 backdrop-blur" aria-label="Choose About image">
                        <?php foreach ($aboutImages as $imageIndex => $_imagePath): ?>
                            <button type="button" data-about-image-dot="<?= $imageIndex ?>" aria-label="Show About image <?= $imageIndex + 1 ?>" aria-current="<?= $imageIndex === 0 ? 'true' : 'false' ?>" class="h-2.5 w-2.5 rounded-full bg-white/60 transition-all aria-[current=true]:w-6 aria-[current=true]:bg-white"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="w-full p-6 sm:p-9 lg:px-[10%] lg:py-10">
                <p class="mb-3 text-xs font-bold uppercase tracking-[0.18em] text-sky-700"><?= htmlspecialchars($siteBranding['site_name'], ENT_QUOTES, 'UTF-8') ?></p>
                <h2 id="aboutDialogTitle" style="color: <?= htmlspecialchars($aboutTitleColor, ENT_QUOTES, 'UTF-8') ?>; font-family: <?= htmlspecialchars($aboutTitleFont, ENT_QUOTES, 'UTF-8') ?>; font-size: clamp(24px, 3vw, <?= $aboutTitleSize ?>px)" class="<?= $aboutTitleWeight ?> <?= $aboutTitleStyle ?> mb-4 break-words leading-tight tracking-tight">
                    <?= htmlspecialchars($aboutTitle, ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <div style="color: <?= htmlspecialchars($aboutContentColor, ENT_QUOTES, 'UTF-8') ?>; font-family: <?= htmlspecialchars($aboutContentFont, ENT_QUOTES, 'UTF-8') ?>; font-size: <?= $aboutContentSize ?>px" class="<?= $aboutContentWeight ?> <?= $aboutContentStyle ?> whitespace-pre-line leading-[1.55] text-<?= htmlspecialchars($aboutAlignment, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($aboutContent, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <button type="button" data-close-about-dialog class="mt-8 inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-4 focus:ring-slate-300">
                    Close
                </button>
            </div>
        </div>
    </dialog>

    <!-- Floating contact action -->
    <div id="contact" class="fixed bottom-24 right-5 z-[110] sm:bottom-8 sm:right-8">
        <button type="button" id="openContactForm"
            class="floating-contact-button flex h-14 w-14 items-center justify-center rounded-full shadow-xl shadow-slate-900/30 transition hover:scale-105 hover:shadow-2xl focus:outline-none"
            aria-label="Open contact form" aria-haspopup="dialog" aria-controls="contactDialog">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8m-8 4h5m-8 6 1.8-3.6A8 8 0 1 1 12 20a8.8 8.8 0 0 1-3.8-.9L5 20z" />
            </svg>
        </button>
    </div>

    <!-- Contact form dialog -->
    <section id="contactDialog" role="dialog" aria-modal="true" aria-labelledby="contactDialogTitle"
        class="fixed inset-0 z-[70] hidden flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm">
        <div class="flex min-h-full w-full items-center justify-center">
            <div class="relative z-10 max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-[1.75rem] border border-white/70 bg-white shadow-2xl shadow-slate-950/30">
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-cyan-900 px-6 py-7 text-white sm:px-9 sm:py-8">
                    <div class="pointer-events-none absolute -right-10 -top-16 h-48 w-48 rounded-full bg-cyan-400/15 blur-2xl"></div>
                    <button type="button" id="closeContactForm" aria-label="Close contact form"
                        class="absolute right-4 top-4 z-10 flex h-10 w-10 items-center justify-center rounded-full border border-white/20 bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/30">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                    <div class="relative flex items-center gap-4 pr-12">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-white/15 bg-white/10 text-cyan-200 shadow-inner">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 11.5 12 4l9 7.5M5.5 10v9h13v-9M9 19v-5h6v5" />
                            </svg>
                        </span>
                        <div>
                            <h2 id="contactDialogTitle" class="font-serif text-2xl font-semibold tracking-tight sm:text-3xl">Contact Us</h2>
                             </div>
                    </div>
                </div>

            <div class="relative z-10 w-full px-6 py-6 sm:px-9 sm:py-8">
                <!-- Contact Info Cards (App Like) -->
                <div class="hidden">
                    <?php if ($companyPhone !== ''): ?>
                        <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $companyPhone)) ?>"
                            class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex items-center gap-5 group hover:shadow-md transition-all">
                        <div
                            class="w-14 h-14 rounded-2xl bg-brand-50 flex items-center justify-center text-brand-600 group-hover:bg-brand-600 group-hover:text-white transition-all duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Call Us
                                Anywhere</p>
                            <h4 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($companyPhone) ?></h4>
                        </div>
                        </a>
                    <?php endif; ?>

                    <?php if ($companyEmail !== ''): ?>
                        <a href="mailto:<?= htmlspecialchars($companyEmail) ?>"
                            class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex items-center gap-5 group hover:shadow-md transition-all">
                        <div
                            class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-all duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Email Support
                            </p>
                            <h4 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($companyEmail) ?></h4>
                        </div>
                        </a>
                    <?php endif; ?>

                    <div class="bg-brand-900 p-8 rounded-[2.5rem] text-white relative overflow-hidden shadow-2xl">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-brand-600/20 rounded-full blur-3xl"></div>
                        <h4 class="text-2xl font-serif font-bold mb-4 relative z-10">Plan a Visit</h4>
                        <p class="text-brand-100/80 text-sm leading-relaxed relative z-10">
                            Contact our team to arrange a property viewing or an office appointment.
                        </p>
                    </div>
                </div>

                <!-- Contact Form (App Like) -->
                <div>
                    <div
                        class="relative overflow-hidden">
                        <?php if ($contact_status === 'success'): ?>
                            <div id="contactSuccessMessage" role="status" class="rounded-2xl border border-emerald-100 bg-emerald-50/80 px-6 py-10 text-center">
                                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 ring-8 ring-emerald-50">
                                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m5 12 4 4L19 6" />
                                    </svg>
                                </div>
                                <h4 class="text-xl font-semibold text-slate-900">Inquiry received</h4>
                                <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-600">Thank you for reaching out. Our property team will contact you soon.</p>
                                <p class="mt-5 text-xs font-medium text-emerald-700">This window will close shortly.</p>
                            </div>
                        <?php elseif ($contact_status === 'error'): ?>
                            <div
                                class="mb-8 p-6 rounded-3xl bg-red-50 border border-red-100 text-red-700 flex items-center gap-4">
                                <span
                                    class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center text-red-600 font-bold shrink-0">!</span>
                                <p class="text-sm font-bold text-center">Something went wrong. Please try again later.</p>
                            </div>
                        <?php elseif ($contact_status === 'missing'): ?>
                            <div
                                class="mb-8 p-6 rounded-3xl bg-yellow-50 border border-yellow-100 text-yellow-700 flex items-center gap-4">
                                <span
                                    class="w-10 h-10 rounded-full bg-yellow-100 flex items-center justify-center text-yellow-600 font-bold shrink-0">!</span>
                                <p class="text-sm font-bold text-center">Please fill in all mandatory fields.</p>
                            </div>
                        <?php endif; ?>

                        <form id="contactInquiryForm" method="POST" action="#contact" class="space-y-5<?= $contact_status === 'success' ? ' hidden' : '' ?>">
                            <input type="hidden" name="contact_submit" value="1">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label
                                        class="pl-1 text-xs font-semibold tracking-wide text-slate-700">Full
                                        Name</label>
                                    <input type="text" name="name" required placeholder="John Doe"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-cyan-600 focus:bg-white focus:ring-4 focus:ring-cyan-600/10">
                                </div>
                                <div class="space-y-2">
                                    <label
                                        class="pl-1 text-xs font-semibold tracking-wide text-slate-700">Phone
                                        Number</label>
                                    <input type="tel" name="phone" required placeholder="+251 900 000 000"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-cyan-600 focus:bg-white focus:ring-4 focus:ring-cyan-600/10">
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="pl-1 text-xs font-semibold tracking-wide text-slate-700">Email
                                    Address <span class="font-normal text-slate-500">(Optional)</span></label>
                                <input type="email" name="email" placeholder="john@example.com"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-cyan-600 focus:bg-white focus:ring-4 focus:ring-cyan-600/10">
                            </div>

                            <div class="space-y-2">
                                <label class="pl-1 text-xs font-semibold tracking-wide text-slate-700">Your
                                    Message</label>
                                <textarea name="message" required rows="3" placeholder="I'm interested in..."
                                    class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-cyan-600 focus:bg-white focus:ring-4 focus:ring-cyan-600/10"></textarea>
                            </div>

                            <button type="submit"
                                class="group flex w-full items-center justify-center gap-3 rounded-xl bg-gradient-to-r from-slate-900 to-cyan-800 py-4 font-semibold text-white shadow-lg shadow-cyan-950/15 transition hover:-translate-y-0.5 hover:shadow-xl focus:outline-none focus:ring-4 focus:ring-cyan-700/20 active:translate-y-0">
                                <span class="text-sm">Send inquiry</span>
                                <svg class="h-5 w-5 transition-transform group-hover:translate-x-1" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="site-footer" class="site-public-footer block bg-gray-900 text-gray-300 py-10 sm:py-12 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-2 sm:gap-10 lg:grid-cols-4 lg:gap-12 mb-10 sm:mb-12">
                <!-- Brand -->
                <div class="order-1">
                    <div class="flex items-center gap-2 mb-6">
                        <?php if (!empty($siteBranding['logo_path'])): ?>
                            <?php render_site_brand($siteBranding, 'h-8 max-w-12 rounded-lg', ''); ?>
                        <?php else: ?>
                            <span class="site-footer-accent flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-lg font-bold"><?= htmlspecialchars(strtoupper(substr($siteBranding['site_name'], 0, 1))) ?></span>
                        <?php endif; ?>
                        <span class="site-brand-name font-serif text-2xl font-bold tracking-tight"><?= htmlspecialchars($siteBranding['site_name']) ?></span>
                    </div>
                    
                    <?php if ($siteBranding['social_links']): ?>
                        <div class="flex flex-wrap gap-3" aria-label="Social media">
                            <?php foreach ($siteBranding['social_links'] as $socialLink): ?>
                                <a href="<?= htmlspecialchars($socialLink['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
                                    aria-label="<?= htmlspecialchars($socialLink['platform'], ENT_QUOTES, 'UTF-8') ?>"
                                    title="<?= htmlspecialchars($socialLink['platform'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="site-footer-accent flex h-10 w-10 items-center justify-center rounded-full transition-colors">
                                    <?php render_social_platform_icon($socialLink['platform']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($siteBranding['phone_numbers']): ?>
                    <div class="order-3 lg:order-2">
                        <h5 class="text-white font-bold text-lg mb-6">Call Us</h5>
                        <ul class="space-y-4 text-sm">
                            <?php foreach ($siteBranding['phone_numbers'] as $contactPhone): ?>
                                <?php $dialablePhone = preg_replace('/[^0-9+]/', '', $contactPhone['phone']); ?>
                                <li class="flex items-start gap-3">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 0 1 2-2h3.3a1 1 0 0 1 .95.68l1.5 4.5a1 1 0 0 1-.5 1.21l-2.26 1.13a11.04 11.04 0 0 0 5.52 5.52l1.13-2.26a1 1 0 0 1 1.21-.5l4.5 1.5a1 1 0 0 1 .68.95V19a2 2 0 0 1-2 2h-1C9.72 21 3 14.28 3 6V5z" />
                                    </svg>
                                    <div>
                                        <?php if (trim($contactPhone['label']) !== ''): ?>
                                            <span class="mb-1 block font-semibold text-white"><?= htmlspecialchars($contactPhone['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <a href="tel:<?= htmlspecialchars($dialablePhone, ENT_QUOTES, 'UTF-8') ?>" class="transition-colors hover:text-brand-500">
                                            <?= htmlspecialchars($contactPhone['phone'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($siteBranding['office_addresses']): ?>
                    <div class="order-4 lg:order-3">
                        <h5 class="text-white font-bold text-lg mb-6">Our Addresses</h5>
                        <ul class="space-y-5">
                            <?php foreach ($siteBranding['office_addresses'] as $officeAddress): ?>
                                <li class="flex items-start gap-3 text-sm leading-6">
                                    <svg class="mt-1 h-5 w-5 shrink-0 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                                        <circle cx="12" cy="10" r="2.5" stroke-width="1.8" />
                                    </svg>
                                    <address class="not-italic">
                                        <?php if (trim($officeAddress['label']) !== ''): ?>
                                            <span class="mb-1 block font-semibold text-white"><?= htmlspecialchars($officeAddress['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <span><?= nl2br(htmlspecialchars($officeAddress['address'], ENT_QUOTES, 'UTF-8')) ?></span>
                                    </address>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Newsletter -->
                <div id="newsletter" class="order-2 lg:order-4">
                    <h5 class="text-white font-bold text-lg mb-6">Subscribe</h5>
                   
                    <?php if ($subscribe_msg): ?>
                        <div id="subscribe-alert"
                            class="mb-4 p-3 rounded-lg text-sm transition-opacity duration-500 <?php echo $subscribe_status === 'success' ? 'bg-green-500/20 text-green-400 border border-green-500/50' : 'bg-red-500/20 text-red-400 border border-red-500/50'; ?>">
                            <?php echo $subscribe_msg; ?>
                        </div>
                        <script>
                            setTimeout(() => {
                                const alert = document.getElementById('subscribe-alert');
                                if (alert) {
                                    alert.style.opacity = '0';
                                    setTimeout(() => alert.remove(), 500);
                                }
                            }, 4000);
                        </script>
                    <?php endif; ?>

                    <form class="flex items-stretch gap-2" method="POST" action="#newsletter">
                        <input type="email" name="email" placeholder="Your Email Address" required
                            class="min-w-0 flex-1 bg-gray-800 border border-gray-700 text-white text-sm rounded-lg focus:ring-brand-500 focus:border-brand-500 px-3 py-3 placeholder-gray-500">
                        <button type="submit" name="subscribe" aria-label="Subscribe"
                            class="site-footer-accent inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-lg transition-colors focus:outline-none focus:ring-4 focus:ring-current/30">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            <div class="border-t border-gray-800 pt-6 sm:pt-8 flex flex-col items-center gap-4 text-center">
                <p class="text-sm text-gray-500">Copyright&copy;
                    <?php echo date('Y'); ?> <?= htmlspecialchars($siteBranding['site_name']) ?>. Designed by
                    <a href="https://yared.infinityfreeapp.com/" target="_blank"
                        class="text-brand-500 font-bold hover:text-white hover:underline transition-all duration-300">Y-Global
                        System Solution</a>
                    All rights reserved.
                </p>
            </div>
        </div>
    </footer>

    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        // Init Swiper
        const swiper = new Swiper(".mySwiper", {
            loop: false,
            rewind: true,
            effect: "slide",
            speed: 700,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            pagination: {
                el: ".swiper-pagination",
                clickable: true,
            },
            navigation: {
                nextEl: ".swiper-button-next",
                prevEl: ".swiper-button-prev",
            },
        });

        const aboutDescription = document.getElementById('aboutDescription');
        const aboutReadMore = document.getElementById('aboutReadMore');
        const aboutReadMoreDialog = document.getElementById('aboutReadMoreDialog');
        if (aboutDescription && aboutReadMore) {
            const updateAboutReadMore = () => {
                const isLong = aboutDescription.scrollHeight > aboutDescription.clientHeight + 1;
                aboutReadMore.classList.toggle('hidden', !isLong);
            };
            aboutReadMore.addEventListener('click', () => {
                if (aboutReadMoreDialog instanceof HTMLDialogElement) {
                    aboutReadMoreDialog.showModal();
                    aboutReadMoreDialog.querySelectorAll('.about-image-carousel').forEach((carousel) => {
                        carousel.dispatchEvent(new Event('aboutdialogopen'));
                    });
                    aboutReadMore.setAttribute('aria-expanded', 'true');
                }
            });
            aboutReadMoreDialog?.addEventListener('close', () => aboutReadMore.setAttribute('aria-expanded', 'false'));
            document.querySelectorAll('#closeAboutDialog, [data-close-about-dialog]').forEach((button) => {
                button.addEventListener('click', () => aboutReadMoreDialog?.close());
            });
            aboutReadMoreDialog?.addEventListener('click', (event) => {
                if (event.target === aboutReadMoreDialog) aboutReadMoreDialog.close();
            });
            window.addEventListener('resize', updateAboutReadMore);
            updateAboutReadMore();
        }

        document.querySelectorAll('.about-image-carousel').forEach((carousel) => {
            const slides = [...carousel.querySelectorAll('[data-about-slide]')];
            if (slides.length < 2) return;
            const dots = [...carousel.querySelectorAll('[data-about-image-dot]')];
            const dialog = carousel.closest('dialog');
            const previousButton = carousel.querySelector('[data-about-image-prev]');
            const nextButton = carousel.querySelector('[data-about-image-next]');
            let activeIndex = 0;
            let timer;
            const stopAutoplay = () => {
                window.clearInterval(timer);
                timer = undefined;
            };
            const showSlide = (index) => {
                activeIndex = (index + slides.length) % slides.length;
                slides.forEach((slide, slideIndex) => {
                    const active = slideIndex === activeIndex;
                    slide.classList.toggle('opacity-100', active);
                    slide.classList.toggle('opacity-0', !active);
                    slide.classList.toggle('pointer-events-none', !active);
                    slide.setAttribute('aria-hidden', String(!active));
                });
                dots.forEach((dot, dotIndex) => dot.setAttribute('aria-current', String(dotIndex === activeIndex)));
            };
            const startAutoplay = () => {
                stopAutoplay();
                if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && (!dialog || dialog.open)) {
                    timer = window.setInterval(() => showSlide(activeIndex + 1), 6000);
                }
            };
            previousButton?.addEventListener('click', () => {
                showSlide(activeIndex - 1);
                startAutoplay();
            });
            nextButton?.addEventListener('click', () => {
                showSlide(activeIndex + 1);
                startAutoplay();
            });
            dots.forEach((dot) => dot.addEventListener('click', () => {
                showSlide(Number(dot.dataset.aboutImageDot));
                startAutoplay();
            }));
            carousel.addEventListener('mouseenter', stopAutoplay);
            carousel.addEventListener('mouseleave', startAutoplay);
            carousel.addEventListener('focusin', stopAutoplay);
            carousel.addEventListener('focusout', (event) => {
                if (!carousel.contains(event.relatedTarget)) startAutoplay();
            });
            if (dialog) {
                dialog.addEventListener('close', stopAutoplay);
                carousel.addEventListener('aboutdialogopen', startAutoplay);
            }
            showSlide(0);
            startAutoplay();
        });

        const aboutCardsTrack = document.getElementById('aboutCardsTrack');
        if (aboutCardsTrack) {
            const cardsNav = aboutCardsTrack.previousElementSibling;
            const previousCardsButton = cardsNav?.querySelector('[data-about-cards-prev]');
            const nextCardsButton = cardsNav?.querySelector('[data-about-cards-next]');
            const updateAboutCardsNav = () => {
                if (!previousCardsButton || !nextCardsButton || !cardsNav) return;
                const hasOverflow = aboutCardsTrack.scrollWidth > aboutCardsTrack.clientWidth + 1;
                cardsNav.classList.toggle('hidden', !hasOverflow);
                previousCardsButton.disabled = aboutCardsTrack.scrollLeft <= 1;
                nextCardsButton.disabled = aboutCardsTrack.scrollLeft + aboutCardsTrack.clientWidth >= aboutCardsTrack.scrollWidth - 1;
                previousCardsButton.classList.toggle('opacity-40', previousCardsButton.disabled);
                nextCardsButton.classList.toggle('opacity-40', nextCardsButton.disabled);
            };
            const scrollAboutCards = (direction) => {
                const card = aboutCardsTrack.querySelector('article');
                if (!card) return;
                const gap = Number.parseFloat(getComputedStyle(aboutCardsTrack).columnGap) || 0;
                aboutCardsTrack.scrollBy({ left: direction * (card.getBoundingClientRect().width + gap), behavior: 'smooth' });
            };
            previousCardsButton?.addEventListener('click', () => scrollAboutCards(-1));
            nextCardsButton?.addEventListener('click', () => scrollAboutCards(1));
            aboutCardsTrack.addEventListener('scroll', updateAboutCardsNav, { passive: true });
            window.addEventListener('resize', updateAboutCardsNav);
            updateAboutCardsNav();
        }

        const leadershipTrack = document.getElementById('aboutLeadershipTrack');
        if (leadershipTrack) {
            const leadershipSlides = [...leadershipTrack.querySelectorAll('[data-leadership-slide]')];
            const previousLeadershipButton = document.querySelector('[data-leadership-prev]');
            const nextLeadershipButton = document.querySelector('[data-leadership-next]');
            const leadershipCounter = document.querySelector('[data-leadership-count]');
            const updateLeadershipControls = () => {
                if (!leadershipSlides.length) return;
                const activeIndex = Math.min(
                    leadershipSlides.length - 1,
                    Math.max(0, Math.round(leadershipTrack.scrollLeft / leadershipTrack.clientWidth))
                );
                if (leadershipCounter) {
                    leadershipCounter.textContent = `${activeIndex + 1} / ${leadershipSlides.length}`;
                }
                if (previousLeadershipButton) {
                    previousLeadershipButton.disabled = activeIndex === 0;
                }
                if (nextLeadershipButton) {
                    nextLeadershipButton.disabled = activeIndex === leadershipSlides.length - 1;
                }
            };
            const goToLeadershipSlide = (direction) => {
                const activeIndex = Math.round(leadershipTrack.scrollLeft / leadershipTrack.clientWidth);
                const nextIndex = Math.min(leadershipSlides.length - 1, Math.max(0, activeIndex + direction));
                leadershipTrack.scrollTo({
                    left: nextIndex * leadershipTrack.clientWidth,
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                });
            };
            previousLeadershipButton?.addEventListener('click', () => goToLeadershipSlide(-1));
            nextLeadershipButton?.addEventListener('click', () => goToLeadershipSlide(1));
            leadershipTrack.addEventListener('scroll', updateLeadershipControls, { passive: true });
            window.addEventListener('resize', updateLeadershipControls);
            updateLeadershipControls();
        }

        const leadershipBioDialog = document.getElementById('leadershipBioDialog');
        const leadershipBioDialogTitle = document.getElementById('leadershipBioDialogTitle');
        const leadershipBioDialogRole = document.getElementById('leadershipBioDialogRole');
        const leadershipBioDialogContent = document.getElementById('leadershipBioDialogContent');
        const leadershipBioDialogImage = document.getElementById('leadershipBioDialogImage');
        const leadershipReadMoreButtons = [...document.querySelectorAll('[data-leadership-read-more]')];
        const updateLeadershipReadMore = () => {
            document.querySelectorAll('[data-leadership-bio]').forEach((bio) => {
                const button = bio.parentElement?.querySelector('[data-leadership-read-more]');
                if (button) button.classList.toggle('hidden', bio.scrollHeight <= bio.clientHeight + 1);
            });
        };
        leadershipReadMoreButtons.forEach((button) => {
            button.addEventListener('click', () => {
                if (!(leadershipBioDialog instanceof HTMLDialogElement)
                    || !leadershipBioDialogTitle
                    || !leadershipBioDialogRole
                    || !leadershipBioDialogContent
                    || !leadershipBioDialogImage) return;
                const slide = button.closest('[data-leadership-slide]');
                const fullBio = slide?.querySelector('[data-leadership-full-bio]');
                const image = slide?.querySelector('img');
                leadershipBioDialogTitle.textContent = slide?.querySelector('h3')?.textContent?.trim() || 'Leadership profile';
                leadershipBioDialogRole.textContent = slide?.querySelector('h3 + p')?.textContent?.trim() || '';
                leadershipBioDialogRole.classList.toggle('hidden', leadershipBioDialogRole.textContent === '');
                leadershipBioDialogContent.textContent = fullBio?.content.textContent?.trim() || '';
                leadershipBioDialogImage.src = image?.src || '';
                leadershipBioDialogImage.alt = image?.alt || '';
                leadershipBioDialogImage.classList.toggle('hidden', !image);
                button.setAttribute('aria-expanded', 'true');
                leadershipBioDialog.showModal();
            });
        });
        leadershipBioDialog?.addEventListener('close', () => {
            leadershipReadMoreButtons.forEach((button) => button.setAttribute('aria-expanded', 'false'));
        });
        document.querySelectorAll('[data-close-leadership-dialog]').forEach((button) => {
            button.addEventListener('click', () => leadershipBioDialog?.close());
        });
        leadershipBioDialog?.addEventListener('click', (event) => {
            if (event.target === leadershipBioDialog) leadershipBioDialog.close();
        });
        window.addEventListener('resize', updateLeadershipReadMore);
        updateLeadershipReadMore();

        // Sticky Header Shadow on Scroll
        window.addEventListener('scroll', function () {
            const header = document.getElementById('header');
            if (window.scrollY > 20) {
                header.classList.add('shadow-lg');
            } else {
                header.classList.remove('shadow-lg');
            }
        });

        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const headerElement = document.getElementById('header');

        // Helper to reset animations
        function resetAnimations() {
            // Simplified or removed to prevent JS errors
        }

        mobileMenuBtn.addEventListener('click', () => {
            const isHidden = mobileMenu.classList.contains('hidden');

            if (isHidden) {
                // Open
                mobileMenu.classList.remove('hidden');
                mobileMenu.classList.add('block');
                document.body.style.overflow = 'hidden'; // Prevent scrolling
                headerElement.classList.add('bg-white'); // Ensure header background is solid when menu is open

                mobileMenuBtn.innerHTML = `
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                 `;
            } else {
                closeMobileMenu();
            }
        });

        // Function to close mobile menu
        function closeMobileMenu() {
            mobileMenu.classList.add('hidden');
            mobileMenu.classList.remove('block');
            document.body.style.overflow = 'auto'; // Restore scrolling
            if (window.scrollY <= 50) headerElement.classList.remove('bg-white');

            mobileMenuBtn.innerHTML = `
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            `;
        }

        // Close mobile menu when any mobile link is clicked
        const mobileLinks = document.querySelectorAll('.mobile-link, #mobile-menu a');
        mobileLinks.forEach(link => {
            link.addEventListener('click', () => {
                // If it's an internal anchor link, close the menu
                const href = link.getAttribute('href');
                if (href && (href.startsWith('#') || href.includes('index.php#'))) {
                    closeMobileMenu();
                }
            });
        });

        // Close mobile menu when resizing to desktop
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768 && !mobileMenu.classList.contains('hidden')) {
                mobileMenu.classList.add('hidden');
                document.body.style.overflow = 'auto';
                mobileMenuBtn.innerHTML = `
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                 `;
            }
        });
    </script>
    <script>
        (() => {
            const button = document.getElementById('headerPhoneMenuButton');
            const menu = document.getElementById('headerPhoneMenu');
            if (!button || !menu) return;

            const closeMenu = () => {
                menu.classList.add('hidden');
                button.setAttribute('aria-expanded', 'false');
            };
            const toggleMenu = () => {
                const isOpen = button.getAttribute('aria-expanded') === 'true';
                menu.classList.toggle('hidden', isOpen);
                button.setAttribute('aria-expanded', String(!isOpen));
            };

            button.addEventListener('click', toggleMenu);
            document.addEventListener('click', event => {
                if (!button.contains(event.target) && !menu.contains(event.target)) closeMenu();
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
                    closeMenu();
                    button.focus();
                }
            });
        })();
    </script>
    <script>
        (() => {
            const dialog = document.getElementById('contactDialog');
            const openButton = document.getElementById('openContactForm');
            const closeButton = document.getElementById('closeContactForm');
            const form = document.getElementById('contactInquiryForm');
            const successMessage = document.getElementById('contactSuccessMessage');
            if (!dialog || !openButton || !closeButton) return;

            let successTimer;
            const resetSuccessState = () => {
                if (!successMessage) return;
                successMessage.classList.add('hidden');
                if (form) {
                    form.reset();
                    form.classList.remove('hidden');
                }
            };
            const openDialog = () => {
                dialog.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                if (successMessage && !successMessage.classList.contains('hidden')) {
                    closeButton.focus();
                } else {
                    dialog.querySelector('input[name="name"]').focus();
                }
            };
            const closeDialog = () => {
                dialog.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                if (successTimer) {
                    window.clearTimeout(successTimer);
                    successTimer = undefined;
                }
                resetSuccessState();
                openButton.focus();
            };

            openButton.addEventListener('click', openDialog);
            closeButton.addEventListener('click', closeDialog);
            dialog.addEventListener('click', event => {
                if (event.target === dialog) closeDialog();
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && !dialog.classList.contains('hidden')) closeDialog();
            });
            document.querySelectorAll('a[href="#contact"], a[href="index.php#contact"]').forEach(link => {
                link.addEventListener('click', event => {
                    event.preventDefault();
                    openDialog();
                });
            });
            if (<?= json_encode($contact_status !== '') ?>) {
                openDialog();
            }
            if (successMessage) {
                successTimer = window.setTimeout(() => {
                    resetSuccessState();
                    closeDialog();
                }, 3700);
            }
        })();
    </script>
    <script src="/house/assets/pwa-register.js" defer></script>
</body>

</html>