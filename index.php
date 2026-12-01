<!DOCTYPE html>
<?php
require_once 'admin/includes/db.php';
require_once 'includes/site_branding.php';
session_start();

$siteBranding = get_site_branding($pdo);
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

        .hero-gradient {
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8) 0%, rgba(0, 0, 0, 0.2) 50%, rgba(0, 0, 0, 0.4) 100%);
        }

        .swiper-slide {
            transition: transform 10s ease;
        }

        .swiper-slide-active {
            transform: scale(1.05);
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
    </style>
</head>

<body class="bg-mesh font-sans text-gray-800 antialiased selection:bg-brand-500 selection:text-white">

    <!-- Mobile Bottom Navigation (App Style) -->
    <div class="md:hidden fixed bottom-0 left-0 right-0 z-[100]" id="mobile-bottom-nav">
        <div
            class="bg-brand-600 border-t border-brand-500 shadow-[0_-8px_30px_rgba(0,0,0,0.1)] p-3 pb-6 flex justify-around items-center">
            <a href="index.php"
                class="mobile-nav-link flex flex-col items-center justify-center w-14 h-14 text-white border border-white/20 bg-white/30 rounded-2xl transition-all active:scale-95 relative">
                <svg class="w-5 h-5 mb-0.5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 3L4 9v12h5v-7h6v7h5V9l-8-6z" />
                </svg>
                <span class="text-[8px] font-black uppercase tracking-tighter whitespace-nowrap">Home</span>
            </a>

            <a href="#about"
                class="mobile-nav-link flex flex-col items-center justify-center w-14 h-14 text-white border border-white/10 bg-white/10 rounded-2xl transition-all active:scale-95">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-[8px] font-black uppercase tracking-tighter whitespace-nowrap">About</span>
            </a>
            <a href="#contact"
                class="mobile-nav-link flex flex-col items-center justify-center w-14 h-14 text-white border border-white/10 bg-white/10 rounded-2xl transition-all active:scale-95">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <span class="text-[8px] font-black uppercase tracking-tighter whitespace-nowrap">Contact</span>
            </a>
        </div>
    </div>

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
                <nav class="hidden md:flex items-center gap-1 bg-gray-50 p-1.5 rounded-full border border-gray-100">
                    <a href="index.php"
                        class="px-6 py-2.5 rounded-full text-brand-600 bg-white shadow-sm font-black text-xs uppercase tracking-widest transition-all">Home</a>
                    <a href="#properties"
                        class="px-6 py-2.5 rounded-full text-brand-600 bg-white shadow-sm font-black text-xs uppercase tracking-widest transition-all">Properties</a>
                    <a href="#about"
                        class="px-6 py-2.5 rounded-full text-brand-600 bg-white shadow-sm font-black text-xs uppercase tracking-widest transition-all">About</a>
                    <a href="#contact"
                        class="px-6 py-2.5 rounded-full text-brand-600 bg-white shadow-sm font-black text-xs uppercase tracking-widest transition-all">Contact</a>
                </nav>

                <!-- Public navigation action -->
                <div class="flex items-center space-x-4">
                    <?php if ($companyPhone !== ''): ?>
                        <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $companyPhone), ENT_QUOTES, 'UTF-8') ?>"
                            class="flex h-10 w-10 items-center justify-center rounded-full border border-emerald-100 bg-emerald-50 text-emerald-700 shadow-sm transition hover:bg-emerald-100 focus:outline-none focus:ring-4 focus:ring-emerald-200"
                            aria-label="Call <?= htmlspecialchars($companyPhone, ENT_QUOTES, 'UTF-8') ?>" title="Call us">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5.75A2.75 2.75 0 0 1 5.75 3h2.1a1 1 0 0 1 .97.76l1.05 4.18a1 1 0 0 1-.5 1.12l-1.53.92a11.05 11.05 0 0 0 6.18 6.18l.92-1.53a1 1 0 0 1 1.12-.5l4.18 1.05a1 1 0 0 1 .76.97v2.1A2.75 2.75 0 0 1 18.25 21h-.5C10.16 21 3 13.84 3 5.75z" />
                            </svg>
                        </a>
                    <?php endif; ?>
                    <div class="md:hidden">
                        <a href="#properties"
                            class="flex flex-row items-center gap-2 py-2 px-4 bg-brand-50 rounded-xl text-brand-600 active:scale-95 transition-all border border-brand-100 whitespace-nowrap">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span class="text-[10px] font-black uppercase tracking-widest leading-none">Houses</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section with Slider -->
    <div class="relative h-[50vh] md:h-screen w-full overflow-hidden">
        <!-- Swiper -->
        <div class="swiper mySwiper h-full w-full">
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
            <div class="swiper-pagination"></div>
            <div class="swiper-button-next text-white hover:text-brand-400 transition-colors"></div>
            <div class="swiper-button-prev text-white hover:text-brand-400 transition-colors"></div>
        </div>
    </div>



    <!-- Dynamic Search Section -->
    <section class="relative z-30 -mt-16 px-4">
        <div class="max-w-[95%] mx-auto">
            <div class="bg-white/95 backdrop-blur-xl rounded-[2.5rem] shadow-2xl p-3 md:p-6 border border-white/20">
                <?php
                // Fetch dynamic filter options from DB
                $locations = $pdo->query("SELECT DISTINCT location FROM properties WHERE user_id IS NULL ORDER BY location ASC")->fetchAll(PDO::FETCH_COLUMN);
                $categories = $pdo->query("SELECT DISTINCT category FROM properties WHERE user_id IS NULL AND category IS NOT NULL ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
                $styles = $pdo->query("SELECT DISTINCT property_type FROM properties WHERE user_id IS NULL AND property_type IS NOT NULL ORDER BY property_type ASC")->fetchAll(PDO::FETCH_COLUMN);
                ?>
                <form id="searchForm" method="GET" action="index.php#properties" class="flex flex-col gap-2 md:gap-3">

                    <?php if (isset($_GET['view'])): ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($_GET['view']) ?>">
                    <?php endif; ?>

                    <div class="grid grid-cols-6 lg:grid-cols-4 gap-2 md:gap-3">
                        <!-- Location -->
                        <div
                            class="col-span-3 lg:col-span-1 relative group bg-gray-50 rounded-2xl border border-gray-100 hover:border-brand-200 transition-all">
                            <select name="location" onchange="this.form.submit()"
                                class="w-full bg-transparent border-none text-gray-900 text-[12px] md:text-[13px] font-bold focus:ring-0 cursor-pointer appearance-none px-4 py-2 md:py-3 pr-8 truncate">
                                <option value="">Locations</option>
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?= htmlspecialchars($loc) ?>" <?= ($_GET['location'] ?? '') == $loc ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($loc) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div
                                class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none text-gray-400 group-hover:text-brand-500 transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Category -->
                        <div
                            class="col-span-3 lg:col-span-1 relative group bg-gray-50 rounded-2xl border border-gray-100 hover:border-brand-200 transition-all">
                            <select name="category" onchange="this.form.submit()"
                                class="w-full bg-transparent border-none text-gray-900 text-[12px] md:text-[13px] font-bold focus:ring-0 cursor-pointer appearance-none px-4 py-2 md:py-3 pr-8 truncate">
                                <option value="">Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= ($_GET['category'] ?? '') == $cat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div
                                class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none text-gray-400 group-hover:text-brand-500 transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Style -->
                        <div
                            class="col-span-2 lg:col-span-1 relative group bg-gray-50 rounded-2xl border border-gray-100 hover:border-brand-200 transition-all">
                            <select name="property_type" onchange="this.form.submit()"
                                class="w-full bg-transparent border-none text-gray-900 text-[12px] md:text-[13px] font-bold focus:ring-0 cursor-pointer appearance-none px-4 py-2 md:py-3 pr-8 truncate">
                                <option value="">Style</option>
                                <?php foreach ($styles as $style): ?>
                                    <option value="<?= htmlspecialchars($style) ?>" <?= ($_GET['property_type'] ?? '') == $style ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($style) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div
                                class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none text-gray-400 group-hover:text-brand-500 transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Status -->
                        <div
                            class="col-span-2 lg:col-span-1 relative group bg-gray-50 rounded-2xl border border-gray-100 hover:border-brand-200 transition-all">
                            <select name="status" onchange="this.form.submit()"
                                class="w-full bg-transparent border-none text-gray-900 text-[12px] md:text-[13px] font-bold focus:ring-0 cursor-pointer appearance-none px-4 py-2 md:py-3 pr-8 truncate">
                                <option value="">Status</option>
                                <option value="For Sale" <?= ($_GET['status'] ?? '') == 'For Sale' ? 'selected' : '' ?>>For
                                    Sale</option>
                                <option value="For Rent" <?= ($_GET['status'] ?? '') == 'For Rent' ? 'selected' : '' ?>>For
                                    Rent</option>
                            </select>
                            <div
                                class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none text-gray-400 group-hover:text-brand-500 transition-colors">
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
                $sql = "SELECT p.*, 
                               a.email as owner_email,
                               a.phone as owner_phone,
                               a.whatsapp as owner_whatsapp,
                               a.telegram as owner_telegram
                        FROM properties p 
                        LEFT JOIN admins a ON a.id = 1
                        WHERE p.is_active = 1 AND p.user_id IS NULL";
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

                            <!-- Contact Info (Always Visible) -->
                            <div class="mt-4 sm:mt-6 pt-4 sm:pt-6 border-t border-gray-100">
                                <div class="flex justify-center gap-2 sm:gap-3">
                                    <?php if (!empty($prop['owner_phone'])): ?>
                                        <a href="tel:<?= str_replace([' ', '-', '(', ')'], '', $prop['owner_phone']) ?>"
                                            title="Call"
                                            class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-brand-50 text-brand-600 hover:bg-brand-600 hover:text-white rounded-xl transition-all duration-300 border border-brand-100/50 flex-shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                            </svg>
                                        </a>
                                    <?php endif; ?>

                                    <a href="mailto:<?= $prop['owner_email'] ?>?subject=Inquiry: <?= urlencode($prop['title']) ?>"
                                        title="Email"
                                        class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white rounded-xl transition-all duration-300 border border-blue-100/50 flex-shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                    </a>

                                    <?php if (!empty($prop['owner_whatsapp'])):
                                        $wa_link = (strpos($prop['owner_whatsapp'], 'http') === 0) ? $prop['owner_whatsapp'] : 'https://wa.me/' . str_replace(['+', ' ', '-', '(', ')'], '', $prop['owner_whatsapp']);
                                        ?>
                                        <a href="<?= $wa_link ?>" target="_blank" title="WhatsApp"
                                            class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-green-50 text-green-600 hover:bg-green-600 hover:text-white rounded-xl transition-all duration-300 border border-green-100/50 flex-shrink-0">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.435-9.89 9.886-.001 2.225.68 4.391 1.968 6.158l-.983 3.591 3.505-.919zM17.401 14.382c-.31-.155-1.829-.903-2.112-1.006-.282-.103-.488-.155-.694.155-.205.31-.796 1.006-.976 1.212-.18.206-.361.232-.671.077-.31-.155-1.308-.482-2.491-1.537-.919-.82-1.54-1.832-1.72-2.142-.18-.31-.019-.477.136-.631.139-.139.31-.361.464-.541.155-.181.206-.31.31-.515.103-.206.052-.387-.026-.541-.077-.155-.694-1.676-.951-2.293-.25-.609-.504-.526-.693-.536l-.587-.01c-.206 0-.541.077-.824.387-.282.31-1.08 1.057-1.08 2.578 0 1.52 1.107 2.99 1.262 3.196.155.206 2.178 3.325 5.276 4.662.737.318 1.313.508 1.761.649.741.235 1.415.201 1.947.122.593-.088 1.829-.748 2.086-1.47.257-.721.257-1.34.181-1.47-.077-.13-.284-.206-.593-.361z" />
                                            </svg>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (!empty($prop['owner_telegram'])):
                                        $tg_link = (strpos($prop['owner_telegram'], 'http') === 0) ? $prop['owner_telegram'] : 'https://t.me/' . str_replace(['@'], '', $prop['owner_telegram']);
                                        ?>
                                        <a href="<?= $tg_link ?>" target="_blank" title="Telegram"
                                            class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white rounded-xl transition-all duration-300 border border-sky-100/50 flex-shrink-0">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M20.665 3.717l-17.73 6.837c-1.213.486-1.205 1.161-.222 1.462l4.552 1.42 1.566 4.802c.188.518.093.722.613.722.4 0 .584-.183.805-.403l2.215-2.152 4.607 3.403c.848.467 1.457.227 1.668-.785l3.024-14.25c.309-1.239-.473-1.8-1.282-1.432z" />
                                            </svg>
                                        </a>
                                    <?php endif; ?>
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
    <section id="about" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-16 items-center">
                <div class="relative">
                    <div
                        class="absolute -top-4 -left-4 w-72 h-72 bg-brand-100 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob pointer-events-none">
                    </div>
                    <div
                        class="absolute -bottom-4 -right-4 w-72 h-72 bg-purple-100 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob animation-delay-2000 pointer-events-none">
                    </div>
                    <img src="assets/images/house.jpg" alt="Interior" class="relative rounded-2xl shadow-2xl z-10">

                </div>
                <div>

                    <h2 class="text-xl md:text-4xl font-serif font-bold text-gray-900 mt-2 mb-6 whitespace-nowrap">
                        A Better Way to Find Your Next Home</h2>
                    <p class="text-black mb-8 leading-relaxed">
                        At <?= htmlspecialchars($siteBranding['site_name']) ?>, we don't just sell houses; we curate lifestyles. With nearly two decades of
                        expertise in the international luxury market, we've dedicated ourselves to connecting visionary
                        individuals with extraordinary spaces that inspire.
                    </p>

                    <!-- Company service steps -->
                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            <div
                                class="h-10 w-10 rounded-full bg-brand-50 flex items-center justify-center text-brand-600 font-bold flex-shrink-0">
                                1</div>
                            <div>
                                <h4 class="font-bold text-gray-900">Explore Properties</h4>
                                <p class="text-sm text-black">Browse homes selected and managed by our company.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div
                                class="h-10 w-10 rounded-full bg-brand-50 flex items-center justify-center text-brand-600 font-bold flex-shrink-0">
                                2</div>
                            <div>
                                <h4 class="font-bold text-gray-900">Talk With Our Team</h4>
                                <p class="text-sm text-black">Ask questions or tell us what you are looking for.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div
                                class="h-10 w-10 rounded-full bg-brand-50 flex items-center justify-center text-brand-600 font-bold flex-shrink-0">
                                3</div>
                            <div>
                                <h4 class="font-bold text-gray-900">Arrange a Viewing</h4>
                                <p class="text-sm text-black">Our team will help coordinate the next steps.</p>
                            </div>
                        </div>
                    </div>


                    <!-- Action Buttons -->
                    <div class="mt-10">
                        <a href="#contact"
                            class="inline-flex items-center gap-2 bg-brand-600 text-white px-8 py-4 rounded-full font-bold hover:bg-brand-700 transition-all shadow-lg shadow-brand-500/20 transform hover:-translate-y-1">
                            Contact Our Team
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    </div>

                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            <div
                                class="flex-shrink-0 w-12 h-12 rounded-full bg-brand-50 flex items-center justify-center text-brand-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900 text-lg">Trusted By Thousands</h4>
                                <p class="text-black text-sm mt-1">Our reputation is built on trust and
                                    integrity.
                                </p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <div
                                class="flex-shrink-0 w-12 h-12 rounded-full bg-brand-50 flex items-center justify-center text-brand-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900 text-lg">Wide Range of Properties</h4>
                                <p class="text-black text-sm mt-1">From cozy cottages to luxury villas, we have
                                    it
                                    all.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <div
                                class="flex-shrink-0 w-12 h-12 rounded-full bg-brand-50 flex items-center justify-center text-brand-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900 text-lg">Financing Made Easy</h4>
                                <p class="text-black text-sm mt-1">We help you navigate the complex world of
                                    mortgages.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Floating contact action -->
    <div id="contact" class="fixed bottom-24 right-5 z-[110] sm:bottom-8 sm:right-8">
        <button type="button" id="openContactForm"
            class="flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-slate-800 to-cyan-700 text-white shadow-xl shadow-slate-900/30 transition hover:scale-105 hover:shadow-2xl focus:outline-none focus:ring-4 focus:ring-cyan-200"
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
                            <p class="mb-1 text-[10px] font-semibold uppercase tracking-[0.22em] text-cyan-200">Property inquiry</p>
                            <h2 id="contactDialogTitle" class="font-serif text-2xl font-semibold tracking-tight sm:text-3xl">Let’s find your place</h2>
                            <p class="mt-1 text-sm text-slate-200">Tell us what you’re looking for. Our team will be in touch.</p>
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
                                    Address</label>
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
    <footer id="site-footer" class="site-public-footer hidden md:block bg-gray-900 text-gray-300 py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-12">
                <!-- Brand -->
                <div>
                    <div class="flex items-center gap-2 mb-6">
                        <?php if (!empty($siteBranding['logo_path'])): ?>
                            <?php render_site_brand($siteBranding, 'h-8 max-w-12', ''); ?>
                        <?php else: ?>
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-lg font-bold text-white"><?= htmlspecialchars(strtoupper(substr($siteBranding['site_name'], 0, 1))) ?></span>
                        <?php endif; ?>
                        <span class="site-brand-name font-serif text-2xl font-bold tracking-tight"><?= htmlspecialchars($siteBranding['site_name']) ?></span>
                    </div>
                    
                    <?php if ($siteBranding['social_links']): ?>
                        <div class="flex flex-wrap gap-3" aria-label="Social media">
                            <?php foreach ($siteBranding['social_links'] as $socialLink): ?>
                                <a href="<?= htmlspecialchars($socialLink['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
                                    aria-label="<?= htmlspecialchars($socialLink['platform'], ENT_QUOTES, 'UTF-8') ?>"
                                    title="<?= htmlspecialchars($socialLink['platform'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-800 text-white transition-colors hover:bg-brand-600">
                                    <?php render_social_platform_icon($socialLink['platform']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($siteBranding['phone_numbers']): ?>
                    <div>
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
                    <div>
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
                <div id="newsletter">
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
                            class="inline-flex h-12 w-12 shrink-0 items-center justify-center bg-brand-600 hover:bg-brand-700 text-white rounded-lg transition-colors focus:outline-none focus:ring-4 focus:ring-brand-500/30">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            <div class="border-t border-gray-800 pt-8 flex flex-col items-center gap-4 text-center">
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
            loop: true,
            effect: "fade",
            speed: 1000,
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
</body>

</html>