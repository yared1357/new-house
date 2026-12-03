<?php
require_once 'admin/includes/db.php';
require_once 'includes/site_branding.php';
$siteBranding = get_site_branding($pdo);

$id = $_GET['id'] ?? null;
if (!$id) {
    die('<div style="text-align: center; padding: 50px; font-family: sans-serif;">Build ID missing. <a href="index.php">Go Home</a></div>');
}

$stmt = $pdo->prepare("SELECT p.*
                       FROM properties p
                       WHERE p.id = ? AND p.is_active = 1");
$stmt->execute([$id]);
$prop = $stmt->fetch();

if (!$prop) {
    die('<div style="text-align: center; padding: 50px; font-family: sans-serif;">Property not found or unavailable. <a href="index.php">Go Home</a></div>');
}

// Fetch Gallery Images
$stmt_g = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ?");
$stmt_g->execute([$id]);
$gallery = $stmt_g->fetchAll();
$imageCount = count($gallery) + 1;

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
    <meta name="theme-color" content="<?= htmlspecialchars($siteBranding['header_background'], ENT_QUOTES, 'UTF-8') ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($siteBranding['site_name'], ENT_QUOTES, 'UTF-8') ?>">
    <link rel="manifest" href="/house/manifest.php">
    <link rel="icon" type="image/png" sizes="192x192" href="/house/assets/pwa-icon-192.png">
    <link rel="apple-touch-icon" href="/house/assets/pwa-icon-192.png">
    <title><?php echo htmlspecialchars($prop['title']); ?> | <?= htmlspecialchars($siteBranding['site_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@200;300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background:
                radial-gradient(ellipse at top left, rgba(224, 242, 254, 0.6), transparent 34rem),
                #f8fafc;
        }

        .font-serif {
            font-family: 'Playfair Display', serif;
        }

        .details-gradient {
            background: linear-gradient(to right, #000, transparent);
        }

        .swiper {
            width: 100%;
            max-width: 1120px;
            height: min(62vh, 680px);
            min-height: 360px;
            border-radius: 1.75rem;
            overflow: hidden;
            background: #e9eef5;
            box-shadow: 0 28px 80px rgba(15, 23, 42, 0.14);
        }

        @media (min-width: 768px) {
            .swiper {
                height: min(68vh, 720px);
                min-height: 480px;
                border-radius: 2rem;
            }
        }

        .swiper-slide {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e9eef5;
        }

        .swiper-slide img {
            display: block;
            width: 100% !important;
            max-width: 100%;
            height: 100% !important;
            object-fit: contain !important;
            object-position: center center !important;
            background: #e9eef5;
        }

        .property-fact {
            min-height: 118px;
            border: 1px solid #e8edf4;
            border-radius: 1.25rem;
            background: rgba(255, 255, 255, 0.9);
            padding: 1.25rem;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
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
                height: 48svh;
                min-height: 260px;
                max-height: 460px;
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

            <div class="flex items-center gap-2 leading-none sm:gap-4">
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <span class="h-2 w-2 rounded-full <?= $prop['status'] === 'For Sale' ? 'bg-orange-500' : 'bg-emerald-500' ?>"></span>
                    <span class="text-[9px] font-black uppercase tracking-wider text-gray-900 sm:text-sm sm:tracking-widest">
                        <?= htmlspecialchars($prop['status']) ?>
                    </span>
                </div>
                <div class="h-4 w-px bg-gray-200"></div>
                <div class="rounded-full bg-gray-900 px-3 py-1.5 text-[9px] font-black uppercase tracking-wider text-white sm:px-5 sm:py-2 sm:text-xs sm:tracking-[0.2em]">
                    <?= htmlspecialchars($prop['category']) ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-28 pb-32 px-6">
        <div class="max-w-6xl mx-auto">

            <!-- Header Section -->
            <div class="mb-8 md:mb-10 mt-4 md:mt-2 rounded-3xl border border-white bg-white/80 p-4 shadow-sm backdrop-blur sm:p-5 md:p-8">
                <div class="flex items-center justify-between gap-3 md:gap-6">
                    <div class="min-w-0 flex-1">
                        <h1 class="truncate font-serif text-xl font-black leading-tight tracking-tight text-slate-950 sm:text-2xl md:text-3xl lg:text-4xl">
                            <?= htmlspecialchars($prop['title']) ?>
                        </h1>
                        <p class="mt-1 flex items-center gap-1.5 truncate text-xs font-medium text-slate-500 sm:mt-2 sm:gap-2 sm:text-sm md:text-base">
                            <svg class="h-4 w-4 shrink-0 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657 13.414 20.9a2 2 0 0 1-2.828 0l-4.243-4.243a8 8 0 1 1 11.314 0Z" />
                                <circle cx="12" cy="10" r="2.5" stroke-width="2" />
                            </svg>
                            <?= htmlspecialchars($prop['location']) ?>
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        <?php if (!empty($prop['property_type'])): ?>
                            <span class="hidden rounded-full border border-sky-100 bg-sky-50 px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-sky-700 sm:inline-flex">
                                <?= htmlspecialchars($prop['property_type']) ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($prop['is_new'])): ?>
                            <?php if (strtolower((string) $prop['property_type']) !== 'new'): ?>
                                <span class="rounded-full bg-sky-50 px-2.5 py-1.5 text-[9px] font-extrabold uppercase tracking-wider text-sky-700 sm:px-3 sm:text-[10px]">New</span>
                            <?php endif; ?>
                        <?php endif; ?>
                        <div class="whitespace-nowrap px-1 py-1 text-right text-slate-900 sm:px-2">
                            <span class="flex items-baseline justify-end gap-1 text-sm font-black tracking-tight sm:gap-1.5 sm:text-lg md:text-xl">
                                <span class="text-[9px] font-bold text-brand-600 sm:text-xs">ETB</span>
                                <?= htmlspecialchars(number_format($prop['price'])) ?>
                                <?php if (!empty($prop['price_suffix'])): ?>
                                    <span class="text-[9px] font-semibold text-slate-500 sm:text-xs"><?= htmlspecialchars($prop['price_suffix']) ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gallery Slider Section -->
            <div class="relative mb-8 flex justify-center">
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
                    <?php if ($imageCount > 1): ?>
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
                    <?php endif; ?>
                    <?php if ($imageCount > 1): ?>
                        <div class="absolute bottom-4 right-4 z-20 rounded-full border border-white/20 bg-slate-950/70 px-3 py-1.5 text-xs font-bold text-white backdrop-blur">
                            <span id="currentImage">1</span><span class="mx-1 text-white/50">/</span><?= $imageCount ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 items-start gap-8">

                <!-- Left: Content Deep Dive -->
                <div class="space-y-8">

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <!-- Location -->
                        <div class="property-fact flex flex-col justify-center">
                            <span class="mb-2 text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 md:text-[10px]">Location</span>
                            <span class="text-sm font-extrabold leading-tight text-slate-900 md:text-lg"
                                title="<?= htmlspecialchars($prop['location']) ?>">
                                <?= htmlspecialchars($prop['location']) ?>
                            </span>
                        </div>



                        <?php if (!empty($prop['beds']) && $prop['beds'] > 0): ?>
                            <!-- Beds -->
                            <div class="property-fact flex flex-col justify-center">
                                <span class="mb-2 text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 md:text-[10px]">Bedrooms</span>
                                <span class="text-2xl font-black leading-none text-brand-600 md:text-3xl"><?= htmlspecialchars($prop['beds']) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($prop['baths']) && $prop['baths'] > 0): ?>
                            <!-- Baths -->
                            <div class="property-fact flex flex-col justify-center">
                                <span class="mb-2 text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 md:text-[10px]">Bathrooms</span>
                                <span class="text-2xl font-black leading-none text-brand-600 md:text-3xl"><?= htmlspecialchars($prop['baths']) ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Area -->
                        <div class="property-fact flex flex-col justify-center">
                            <span class="mb-2 text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 md:text-[10px]">Area</span>
                            <span class="text-2xl font-black leading-none text-slate-900 md:text-3xl">
                                <?= htmlspecialchars($prop['sqft']) ?><span class="ml-1 text-xs font-bold text-slate-500">m<sup>2</sup></span>
                            </span>
                        </div>
                    </div>

                    <?php if (trim((string) ($prop['description'] ?? '')) !== ''): ?>
                        <!-- Description Area -->
                        <div class="rounded-3xl border border-slate-100 bg-white p-6 shadow-sm md:p-10">
                            <div class="mb-5 flex items-center gap-3">
                                <span class="h-10 w-1.5 rounded-full bg-brand-600"></span>
                                <div>
                                    <p class="text-[10px] font-black uppercase tracking-[0.22em] text-brand-600">Discover the property</p>
                                    <h2 class="mt-1 font-serif text-2xl font-black text-slate-950 md:text-3xl">Property overview</h2>
                                </div>
                            </div>
                            <div class="max-w-4xl text-base leading-8 text-slate-600 md:text-lg">
                                <?= nl2br(htmlspecialchars(trim((string) $prop['description']), ENT_QUOTES, 'UTF-8')) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

            </div>
        </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        const swiper = new Swiper(".mySwiper", {
            loop: <?= $imageCount > 1 ? 'true' : 'false' ?>,
            speed: 1000,
            autoplay: <?= $imageCount > 1 ? '{
                delay: 5000,
                disableOnInteraction: false,
            }' : 'false' ?>,
            navigation: {
                nextEl: ".next-el",
                prevEl: ".prev-el",
            },
            on: {
                slideChange: function () {
                    const currentImage = document.getElementById('currentImage');
                    if (currentImage) {
                        currentImage.textContent = String(this.realIndex + 1);
                    }
                },
            },
        });
    </script>
    <script src="/house/assets/pwa-register.js" defer></script>
</body>

</html>