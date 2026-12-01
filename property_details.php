<?php
require_once 'admin/includes/db.php';
require_once 'includes/site_branding.php';
$siteBranding = get_site_branding($pdo);

$id = $_GET['id'] ?? null;
if (!$id) {
    die('<div style="text-align: center; padding: 50px; font-family: sans-serif;">Build ID missing. <a href="index.php">Go Home</a></div>');
}

$stmt = $pdo->prepare("SELECT p.*,
                               a.email as owner_email,
                               a.phone as owner_phone,
                               ? as owner_name
                       FROM properties p
                       LEFT JOIN admins a ON a.id = 1
                       WHERE p.id = ? AND p.is_active = 1 AND p.user_id IS NULL");
$stmt->execute([$siteBranding['site_name'], $id]);
$prop = $stmt->fetch();

if (!$prop) {
    die('<div style="text-align: center; padding: 50px; font-family: sans-serif;">Property not found or unavailable. <a href="index.php">Go Home</a></div>');
}

// Fetch Gallery Images
$stmt_g = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ?");
$stmt_g->execute([$id]);
$gallery = $stmt_g->fetchAll();

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];

    if (!empty($name) && !empty($email) && !empty($message)) {
        try {
            $stmt_inq = $pdo->prepare("INSERT INTO inquiries (property_id, name, email, message) VALUES (?, ?, ?, ?)");
            $stmt_inq->execute([$id, $name, $email, $message]);
            $msg = "Enquiry Submitted. We'll be in touch.";
            $msg_type = "success";
        } catch (PDOException $e) {
            $msg = "Error: " . $e->getMessage();
            $msg_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($prop['title']); ?> | <?= htmlspecialchars($siteBranding['site_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@200;300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: #fafafa;
        }

        .font-serif {
            font-family: 'Playfair Display', serif;
        }

        .details-gradient {
            background: linear-gradient(to right, #000, transparent);
        }

        .swiper {
            width: 100%;
            max-width: 960px;
            height: 40vh;
            border-radius: 1.5rem;
            overflow: hidden;
            background: #f3f4f6;
        }

        @media (min-width: 768px) {
            .swiper {
                height: 560px;
                border-radius: 2rem;
            }
        }

        .swiper-slide {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3f4f6;
        }

        .swiper-slide img {
            display: block;
            width: 100% !important;
            max-width: 100%;
            height: 100% !important;
            object-fit: contain !important;
            object-position: center center !important;
            background: transparent;
        }

        .gallery-nav {
            position: absolute;
            top: 50%;
            z-index: 20;
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 9999px;
            background: rgba(15, 23, 42, 0.72);
            color: #ffffff;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.18);
            backdrop-filter: blur(8px);
            transform: translateY(-50%);
            transition: background 180ms ease, transform 180ms ease, box-shadow 180ms ease;
        }

        .gallery-nav:hover {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.24);
            transform: translateY(-50%) scale(1.05);
        }

        .gallery-nav:focus-visible {
            outline: 3px solid #38bdf8;
            outline-offset: 3px;
        }

        .gallery-nav-prev {
            left: 16px;
        }

        .gallery-nav-next {
            right: 16px;
        }

        @media (max-width: 767px) {
            .swiper {
                height: 42svh;
                max-height: 380px;
                border-radius: 1.25rem;
            }

            .gallery-nav {
                width: 38px;
                height: 38px;
            }

            .gallery-nav-prev {
                left: 10px;
            }

            .gallery-nav-next {
                right: 10px;
            }
        }

        .custom-bullet {
            width: 12px;
            height: 12px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            display: inline-block;
            margin: 0 5px;
            cursor: pointer;
            transition: 0.3s;
        }

        .custom-bullet-active {
            background: white;
            width: 30px;
            border-radius: 10px;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
    </style>
</head>

<body class="text-gray-900 leading-relaxed">

    <!-- Compact Navigation -->
    <?php
    session_start();
    $back_link = 'index.php'; // Default for guests
    if (isset($_SESSION['admin_id'])) {
        $back_link = 'admin/manage_properties.php';
    }
    ?>
    <nav class="fixed top-0 md:top-6 left-0 right-0 z-[100] px-0 md:px-6">
        <div
            class="max-w-7xl mx-auto flex justify-between items-center bg-white/90 md:bg-white/80 backdrop-blur-xl md:rounded-full shadow-lg md:shadow-2xl border-b md:border border-gray-100 p-3 md:p-3 px-6">
            <a href="<?= $back_link ?>" class="inline-flex items-center gap-2 text-gray-900 group">
                <div
                    class="w-8 h-8 md:w-10 md:h-10 rounded-full bg-gray-50 flex items-center justify-center border border-gray-100 group-hover:bg-brand-600 group-hover:text-white transition-all">
                    <svg class="w-4 h-4 md:w-5 md:h-5 transition-transform group-hover:-translate-x-1" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                    </svg>
                </div>
                <span class="font-black text-[10px] md:text-xs tracking-[0.2em] uppercase whitespace-nowrap">Go
                    Back</span>
            </a>

            <div class="flex items-center gap-2 md:gap-4 leading-none">
                <!-- Status Badge -->
                <div class="flex items-center gap-1.5 md:gap-2">
                    <span
                        class="w-2 h-2 rounded-full <?= $prop['status'] === 'For Sale' ? 'bg-orange-500' : 'bg-emerald-500' ?> animate-pulse"></span>
                    <span
                        class="font-black text-[10px] md:text-sm uppercase tracking-widest text-gray-900"><?= htmlspecialchars($prop['status']) ?></span>
                </div>

                <div class="h-4 w-px bg-gray-200"></div>

                <!-- Category Badge -->
                <div
                    class="bg-gray-900 text-white px-4 md:px-6 py-1.5 md:py-2 rounded-xl md:rounded-full font-black text-[10px] md:text-xs tracking-[0.2em] uppercase">
                    <?= htmlspecialchars($prop['category']) ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-28 pb-32 px-6">
        <div class="max-w-7xl mx-auto">

            <!-- Header Section -->
            <div class="mb-10 md:mb-16 mt-6 md:mt-0">
                <div class="flex flex-col gap-6 md:gap-8">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <h1
                            class="text-xl md:text-3xl lg:text-4xl font-serif font-black text-gray-900 leading-tight tracking-tight">
                            <?php echo htmlspecialchars($prop['title']); ?>
                        </h1>

                        <div class="flex flex-wrap items-center gap-2 md:gap-3 shrink-0">
                            <!-- Property Type Badge -->
                            <span
                                class="inline-flex items-center px-5 py-3 rounded-xl bg-brand-50 text-brand-600 text-[10px] md:text-xs font-black uppercase tracking-widest border border-brand-100/50 shadow-sm whitespace-nowrap">
                                <?= htmlspecialchars($prop['property_type'] ?: 'Luxury Estate') ?>
                            </span>

                            <!-- Price Badge -->
                            <div
                                class="inline-flex items-center px-5 py-3 rounded-xl bg-gray-900 text-white border border-gray-800 shadow-sm whitespace-nowrap">
                                <span class="text-[10px] md:text-sm font-black flex items-center tracking-widest">
                                    <span class="text-[9px] text-brand-400 mr-1 italic">ETB</span>
                                    <?= htmlspecialchars(number_format($prop['price'])) ?>
                                    <?php if (!empty($prop['price_suffix'])): ?>
                                        <span
                                            class="text-[9px] text-gray-400 font-bold uppercase ml-1.5"><?= htmlspecialchars($prop['price_suffix']) ?></span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Gallery Slider Section -->
            <div class="relative mb-20 group flex justify-center">
                <div class="swiper mySwiper">
                    <div class="swiper-wrapper">
                        <!-- Main Image -->
                        <div class="swiper-slide">
                            <img src="<?php echo htmlspecialchars($prop['image']); ?>" alt="Main view">
                        </div>
                        <!-- Gallery Images -->
                        <?php foreach ($gallery as $img): ?>
                            <div class="swiper-slide">
                                <img src="<?php echo htmlspecialchars($img['image_path']); ?>" alt="Detail view">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <!-- Navigation -->
                    <button type="button" class="prev-el gallery-nav gallery-nav-prev"
                        aria-label="Previous property image">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <button type="button" class="next-el gallery-nav gallery-nav-next"
                        aria-label="Next property image">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-1 gap-16 items-start">

                <!-- Left: Content Deep Dive -->
                <div class="lg:col-span-1 space-y-20">

                    <!--
                                Modern Stats Grid -->
                    <div
                        class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-6 md:gap-10 border-b border-gray-100 pb-12">
                        <!-- Location -->
                        <div class="flex flex-col">
                            <span
                                class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-3">Location</span>
                            <span class="text-sm md:text-lg font-black text-gray-900 leading-tight"
                                title="<?= htmlspecialchars($prop['location']) ?>">
                                <?= htmlspecialchars($prop['location']) ?>
                            </span>
                        </div>



                        <?php if (!empty($prop['beds']) && $prop['beds'] > 0): ?>
                            <!-- Beds -->
                            <div class="md:border-l md:border-gray-100 md:pl-10 flex flex-col">
                                <span
                                    class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1">Beds</span>
                                <span
                                    class="text-2xl md:text-3xl font-black text-brand-600 leading-none my-1"><?= $prop['beds'] ?></span>
                                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest">Total</span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($prop['baths']) && $prop['baths'] > 0): ?>
                            <!-- Baths -->
                            <div class="md:border-l md:border-gray-100 md:pl-10 flex flex-col">
                                <span
                                    class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1">Baths</span>
                                <span
                                    class="text-2xl md:text-3xl font-black text-brand-600 leading-none my-1"><?= $prop['baths'] ?></span>
                                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest">Total</span>
                            </div>
                        <?php endif; ?>

                        <!-- Area -->
                        <div class="md:border-l md:border-gray-100 md:pl-10 flex flex-col">
                            <span
                                class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-1">Area
                                Size</span>
                            <span
                                class="text-2xl md:text-3xl font-black text-gray-900 leading-none my-1"><?= htmlspecialchars($prop['sqft']) ?></span>
                            <span
                                class="text-[9px] font-bold text-gray-400 uppercase tracking-widest leading-none">M<sup>2</sup>
                                Total</span>
                        </div>
                    </div>

                    <!-- Description Area -->
                    <div class="space-y-6">
                        <h2
                            class="text-2xl md:text-4xl font-serif font-black text-gray-900 border-b-2 border-brand-600 inline-block pb-2">
                            Property Overview</h2>
                        <div class="text-base md:text-2xl text-gray-600 leading-relaxed font-light">
                            <?= !empty($prop['description']) ? nl2br(htmlspecialchars($prop['description'])) : 'This property represents the pinnacle of international design standards, offering seamless transitions between indoor and outdoor spaces, curated finishes, and an ambiance of unparalleled refinement.' ?>
                        </div>
                    </div>

                    <!-- Contact Owner Section -->
                    <div
                        class="bg-gray-900 rounded-2xl p-4 md:p-5 text-white shadow-lg relative overflow-hidden">

                        <div class="relative z-10 flex items-center justify-between gap-4">
                            <h3 class="text-base font-bold md:text-lg">Contact</h3>
                            <div class="flex items-center gap-2">
                                <?php if (!empty($prop['owner_phone'])): ?>
                                    <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $prop['owner_phone'])) ?>"
                                        aria-label="Call <?= htmlspecialchars($prop['owner_phone']) ?>"
                                        title="Call"
                                        class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-white transition hover:bg-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-400/30">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 5a2 2 0 012-2h3.28a1 1 0 011.9 1.4l1.13 2.26a1 1 0 01-.5 1.21l-2.26 1.13a11.04 11.04 0 005.52 5.52l1.13-2.26a1 1 0 011.21-.5l2.26 1.13A2 2 0 0121 19v1a2 2 0 01-2 2h-1C9.72 22 2 14.28 2 6V5z" />
                                        </svg>
                                    </a>
                                <?php endif; ?>

                                <?php if (!empty($prop['owner_email'])): ?>
                                <a href="mailto:<?= htmlspecialchars($prop['owner_email']) ?>?subject=<?= rawurlencode('Inquiry: ' . $prop['title']) ?>"
                                    aria-label="Email <?= htmlspecialchars($prop['owner_email']) ?>"
                                    title="Email"
                                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        const swiper = new Swiper(".mySwiper", {
            loop: true,
            speed: 1000,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            navigation: {
                nextEl: ".next-el",
                prevEl: ".prev-el",
            },
        });
    </script>
</body>

</html>