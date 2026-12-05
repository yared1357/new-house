<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/admin_guard.php';
$currentAdmin = require_admin($pdo, true);

if (empty($_SESSION['about_csrf_token'])) {
    $_SESSION['about_csrf_token'] = bin2hex(random_bytes(32));
}

function save_about_upload($upload, string $prefix, string &$error): ?string
{
    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $temporaryFile = $upload['tmp_name'] ?? null;
    $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadError !== UPLOAD_ERR_OK) {
        $error = match ($uploadError) {
            UPLOAD_ERR_INI_SIZE => 'The image exceeds the server upload limit. Choose a smaller image.',
            UPLOAD_ERR_FORM_SIZE => 'Each About image must be 10 MB or smaller.',
            UPLOAD_ERR_PARTIAL => 'The image upload was interrupted. Please choose it again.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server upload temporary folder is unavailable. Contact the site administrator.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded image. Contact the site administrator.',
            UPLOAD_ERR_EXTENSION => 'The server stopped the image upload. Contact the site administrator.',
            default => 'The image upload failed. Please choose it again.',
        };
        return null;
    }
    if (!is_string($temporaryFile) || $temporaryFile === '' || !is_uploaded_file($temporaryFile)) {
        error_log('About image upload did not provide a valid PHP temporary upload file.');
        $error = 'The uploaded image could not be read by the server. Please choose it again.';
        return null;
    }
    if (($upload['size'] ?? 0) > 10 * 1024 * 1024) {
        $error = 'Each About image must be 10 MB or smaller.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($temporaryFile);
    $extensions = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime]) || getimagesize($temporaryFile) === false) {
        $error = 'Upload a valid PNG, JPEG, or WebP image.';
        return null;
    }

    $directory = dirname(__DIR__) . '/assets/uploads/about';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        $error = 'The About image directory could not be created.';
        return null;
    }
    if (!is_writable($directory)) {
        $error = 'The About image directory is not writable by the web server.';
        return null;
    }

    $filename = $prefix . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($temporaryFile, $directory . '/' . $filename)) {
        $error = 'The About image could not be saved.';
        return null;
    }

    return 'assets/uploads/about/' . $filename;
}

$defaults = [
    'about_title' => 'A Better Way to Find Your Next Home',
    'about_content' => 'We help people find a home that fits their needs. Contact our team to learn more about our properties and services.',
    'about_image' => 'assets/images/house.jpg',
    'about_title_color' => '#111827',
    'about_content_color' => '#111827',
    'about_alignment' => 'left',
    'about_title_font' => 'serif',
    'about_content_font' => 'sans',
    'about_title_size' => 36,
    'about_content_size' => 16,
    'about_title_bold' => 1,
    'about_title_italic' => 0,
    'about_content_bold' => 0,
    'about_content_italic' => 0,
];
$stmt = $pdo->query('SELECT about_title, about_content, about_image, about_title_color, about_content_color, about_alignment, about_title_font, about_content_font, about_title_size, about_content_size, about_title_bold, about_title_italic, about_content_bold, about_content_italic FROM site_settings WHERE id = 1');
$settings = array_merge($defaults, $stmt->fetch(PDO::FETCH_ASSOC) ?: []);
$aboutImages = $pdo->query('SELECT image_path FROM about_images ORDER BY sort_order, id')->fetchAll(PDO::FETCH_COLUMN);
if (!$aboutImages) {
    $aboutImages = [$settings['about_image'] ?: $defaults['about_image']];
}
$aboutCards = $pdo->query('SELECT id, title, content FROM about_info_cards ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
$aboutLeadership = $pdo->query('SELECT id, name, title, bio, image_path, image_side FROM about_leadership ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
if (!is_string($settings['about_content']) || trim($settings['about_content']) === '') {
    $settings['about_content'] = $defaults['about_content'];
}
$fontOptions = [
    'outfit' => ['label' => 'Outfit — modern', 'family' => '"Outfit", sans-serif'],
    'arial' => ['label' => 'Arial — clean', 'family' => 'Arial, sans-serif'],
    'georgia' => ['label' => 'Georgia — classic', 'family' => 'Georgia, serif'],
    'verdana' => ['label' => 'Verdana — readable', 'family' => 'Verdana, sans-serif'],
    'mono' => ['label' => 'Monospace — technical', 'family' => 'monospace'],
    'sans' => ['label' => 'Sans serif — legacy', 'family' => 'Arial, sans-serif'],
    'serif' => ['label' => 'Serif — legacy', 'family' => 'Georgia, serif'],
];
foreach (['about_title_font', 'about_content_font'] as $field) {
    if (!isset($fontOptions[$settings[$field]])) {
        $settings[$field] = $defaults[$field];
    }
}
foreach (['about_title_size' => [20, 56], 'about_content_size' => [12, 24]] as $field => [$minimum, $maximum]) {
    $size = filter_var($settings[$field], FILTER_VALIDATE_INT);
    $settings[$field] = $size !== false && $size >= $minimum && $size <= $maximum ? $size : $defaults[$field];
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $titleInput = $_POST['about_title'] ?? '';
    $contentInput = $_POST['about_content'] ?? '';
    $title = is_string($titleInput) ? trim($titleInput) : '';
    $content = is_string($contentInput) ? trim($contentInput) : '';
    $titleMatches = [];
    $contentMatches = [];
    $titleLength = preg_match_all('/./us', $title, $titleMatches);
    $contentLength = preg_match_all('/./us', $content, $contentMatches);
    $content = preg_replace('/(?:\r\n|\r|\n)[ \t]*(?:\r\n|\r|\n)+/', "\n", $content) ?? $content;
    $titleColor = $_POST['about_title_color'] ?? '';
    $contentColor = $_POST['about_content_color'] ?? '';
    $alignment = $_POST['about_alignment'] ?? '';
    $titleFont = $_POST['about_title_font'] ?? '';
    $contentFont = $_POST['about_content_font'] ?? '';
    $titleSize = filter_var($_POST['about_title_size'] ?? null, FILTER_VALIDATE_INT);
    $contentSize = filter_var($_POST['about_content_size'] ?? null, FILTER_VALIDATE_INT);
    $titleBold = ($_POST['about_title_bold'] ?? '') === '1' ? 1 : 0;
    $titleItalic = ($_POST['about_title_italic'] ?? '') === '1' ? 1 : 0;
    $contentBold = ($_POST['about_content_bold'] ?? '') === '1' ? 1 : 0;
    $contentItalic = ($_POST['about_content_italic'] ?? '') === '1' ? 1 : 0;
    if (!is_string($csrfToken) || !hash_equals($_SESSION['about_csrf_token'], $csrfToken)) {
        http_response_code(400);
        $error = 'The request could not be verified. Reload the page and try again.';
    } elseif ($title === '' || $titleLength === false || $titleLength > 160) {
        $error = 'Enter an About title of 1 to 160 characters.';
    } elseif ($content === '' || $contentLength === false || $contentLength > 10000) {
        $error = 'Enter About content of 1 to 10,000 characters.';
    } elseif (!is_string($titleColor) || !preg_match('/^#[0-9a-fA-F]{6}$/', $titleColor)
        || !is_string($contentColor) || !preg_match('/^#[0-9a-fA-F]{6}$/', $contentColor)) {
        $error = 'Choose valid colors for the About title and description.';
    } elseif (!is_string($alignment) || !in_array($alignment, ['left', 'center', 'right', 'justify'], true)) {
        $error = 'Choose a valid text alignment.';
    } elseif (!is_string($titleFont) || !isset($fontOptions[$titleFont])
        || !is_string($contentFont) || !isset($fontOptions[$contentFont])) {
        $error = 'Choose a valid font for the title and description.';
    } elseif ($titleSize === false || $titleSize < 20 || $titleSize > 56
        || $contentSize === false || $contentSize < 12 || $contentSize > 24) {
        $error = 'Choose a title size from 20–56 px and a description size from 12–24 px.';
    } else {
        $existingAboutImagePaths = $aboutImages;
        $submittedAboutImages = $_POST['about_existing_images'] ?? [];
        $selectedAboutImages = [];
        if (!is_array($submittedAboutImages) || count($submittedAboutImages) > 4) {
            $error = 'Keep up to 4 About images.';
        } else {
            foreach ($submittedAboutImages as $submittedImage) {
                if (!is_string($submittedImage)
                    || !in_array($submittedImage, $existingAboutImagePaths, true)
                    || (!preg_match('#^assets/uploads/about/about_[a-f0-9]{32}\.(png|jpg|webp)$#', $submittedImage)
                        && $submittedImage !== $defaults['about_image'])) {
                    $error = 'An About image selection is invalid. Reload the page and try again.';
                    break;
                }
                if (!in_array($submittedImage, $selectedAboutImages, true)) {
                    $selectedAboutImages[] = $submittedImage;
                }
            }
        }
        $newImagePaths = [];
        $cards = [];
        $leadership = [];
        $submittedCards = $_POST['about_cards'] ?? [];
        $submittedLeadership = $_POST['about_leadership'] ?? [];
        $aboutCards = [];
        foreach (is_array($submittedCards) ? $submittedCards : [] as $card) {
            if (is_array($card)) {
                $aboutCards[] = [
                    'title' => is_string($card['title'] ?? null) ? $card['title'] : '',
                    'content' => is_string($card['content'] ?? null) ? $card['content'] : '',
                ];
            }
        }
        $aboutLeadership = [];
        foreach (is_array($submittedLeadership) ? $submittedLeadership : [] as $person) {
            if (is_array($person)) {
                $aboutLeadership[] = [
                    'name' => is_string($person['name'] ?? null) ? $person['name'] : '',
                    'title' => is_string($person['title'] ?? null) ? $person['title'] : '',
                    'bio' => is_string($person['bio'] ?? null) ? $person['bio'] : '',
                    'image_path' => is_string($person['image'] ?? null) ? $person['image'] : '',
                    'image_side' => is_string($person['image_side'] ?? null) ? $person['image_side'] : 'left',
                    'remove_image' => ($person['remove_image'] ?? '') === '1',
                ];
            }
        }

        if (!is_array($submittedCards) || count($submittedCards) > 20) {
            $error = 'Add no more than 20 About cards.';
        } elseif (!is_array($submittedLeadership) || count($submittedLeadership) > 20) {
            $error = 'Add no more than 20 leadership profiles.';
        }

        foreach (is_array($submittedCards) ? $submittedCards : [] as $card) {
            if ($error !== '') {
                break;
            }
            if (!is_array($card) || !is_string($card['title'] ?? null) || !is_string($card['content'] ?? null)) {
                $error = 'Enter a valid title and content for each About card.';
                break;
            }
            $cardTitle = trim($card['title']);
            $cardContent = trim($card['content']);
            $cardContent = preg_replace('/(?:\r\n|\r|\n)[ \t]*(?:\r\n|\r|\n)+/', "\n", $cardContent) ?? $cardContent;
            $titleChars = preg_match_all('/./us', $cardTitle, $matches);
            $contentChars = preg_match_all('/./us', $cardContent, $matches);
            if ($cardTitle === '' && $cardContent === '') {
                continue;
            }
            if ($cardTitle === '' || $titleChars === false || $titleChars > 160
                || $cardContent === '' || $contentChars === false || $contentChars > 3000) {
                $error = 'Each About card needs a title (up to 160 characters) and content (up to 3,000 characters).';
                break;
            }
            $cards[] = ['title' => $cardTitle, 'content' => $cardContent];
        }

        foreach (is_array($submittedLeadership) ? $submittedLeadership : [] as $index => $person) {
            if ($error !== '') {
                break;
            }
            if (!is_array($person)) {
                $error = 'Enter valid information for each leadership profile.';
                break;
            }
            $name = is_string($person['name'] ?? null) ? trim($person['name']) : '';
            $role = is_string($person['title'] ?? null) ? trim($person['title']) : '';
            $bio = is_string($person['bio'] ?? null) ? trim($person['bio']) : '';
            $bio = preg_replace('/(?:\r\n|\r|\n)[ \t]*(?:\r\n|\r|\n)+/', "\n", $bio) ?? $bio;
            $image = is_string($person['image'] ?? null) ? trim($person['image']) : '';
            $imageSide = is_string($person['image_side'] ?? null) ? $person['image_side'] : 'left';
            if (!in_array($imageSide, ['left', 'right'], true)) {
                $error = 'Choose whether each leadership photo appears on the left or right.';
                break;
            }
            foreach ([[$name, 160], [$role, 160], [$bio, 3000]] as [$value, $maximum]) {
                $characters = preg_match_all('/./us', $value, $matches);
                if ($characters === false || $characters > $maximum) {
                    $error = 'Leadership names and titles must be 160 characters or fewer, and biographies 3,000 characters or fewer.';
                    break 2;
                }
            }
            if ($image !== '' && !preg_match('#^assets/uploads/about/(ceo|leader)_[a-f0-9]{32}\.(png|jpg|webp)$#', $image)) {
                $error = 'A leadership image reference is invalid. Reload the page and try again.';
                break;
            }
            $fileUpload = [];
            foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $fileField) {
                $fileUpload[$fileField] = $_FILES['leadership_images'][$fileField][$index] ?? ($fileField === 'error' ? UPLOAD_ERR_NO_FILE : '');
            }
            $newLeaderImage = save_about_upload($fileUpload, 'leader_', $error);
            if ($newLeaderImage !== null) {
                $newImagePaths[] = $newLeaderImage;
                $image = $newLeaderImage;
            } elseif (($person['remove_image'] ?? '') === '1') {
                $image = '';
            }
            if ($error !== '') {
                break;
            }
            if ($name !== '' || $role !== '' || $bio !== '' || $image !== '') {
                $leadership[] = ['name' => $name, 'title' => $role, 'bio' => $bio, 'image_path' => $image, 'image_side' => $imageSide];
            }
        }

        $aboutImageUploads = $_FILES['about_images'] ?? null;
        $uploadCount = 0;
        if (is_array($aboutImageUploads) && is_array($aboutImageUploads['error'] ?? null)) {
            foreach ($aboutImageUploads['error'] as $uploadError) {
                if ($uploadError !== UPLOAD_ERR_NO_FILE) {
                    $uploadCount++;
                }
            }
        } elseif ($aboutImageUploads !== null) {
            $error = 'The About image upload could not be read. Please choose the images again.';
        }
        if ($error === '' && count($selectedAboutImages) + $uploadCount > 4) {
            $error = 'Choose no more than 4 About images in total.';
        }
        if ($error === '' && is_array($aboutImageUploads) && is_array($aboutImageUploads['error'] ?? null)) {
            foreach ($aboutImageUploads['error'] as $index => $uploadError) {
                if ($uploadError === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $singleUpload = [];
                foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $fileField) {
                    $singleUpload[$fileField] = $aboutImageUploads[$fileField][$index] ?? null;
                }
                $uploadedAboutImage = save_about_upload($singleUpload, 'about_', $error);
                if ($uploadedAboutImage !== null) {
                    $newImagePaths[] = $uploadedAboutImage;
                    $selectedAboutImages[] = $uploadedAboutImage;
                }
                if ($error !== '') {
                    break;
                }
            }
        }
        if (!$selectedAboutImages) {
            $selectedAboutImages[] = $defaults['about_image'];
        }
        $imagePath = $selectedAboutImages[0];
        $aboutImages = $selectedAboutImages;

        if ($error === '') {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO site_settings (id, about_title, about_content, about_image, about_title_color, about_content_color, about_alignment, about_title_font, about_content_font, about_title_size, about_content_size, about_title_bold, about_title_italic, about_content_bold, about_content_italic)
                     VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        about_title = VALUES(about_title),
                        about_content = VALUES(about_content),
                        about_image = VALUES(about_image),
                        about_title_color = VALUES(about_title_color),
                        about_content_color = VALUES(about_content_color),
                        about_alignment = VALUES(about_alignment),
                        about_title_font = VALUES(about_title_font),
                        about_content_font = VALUES(about_content_font),
                        about_title_size = VALUES(about_title_size),
                        about_content_size = VALUES(about_content_size),
                        about_title_bold = VALUES(about_title_bold),
                        about_title_italic = VALUES(about_title_italic),
                        about_content_bold = VALUES(about_content_bold),
                        about_content_italic = VALUES(about_content_italic)'
                );
                $stmt->execute([
                    $title, $content, $imagePath, $titleColor, $contentColor, $alignment,
                    $titleFont, $contentFont, $titleSize, $contentSize, $titleBold, $titleItalic,
                    $contentBold, $contentItalic,
                ]);
                $pdo->exec('DELETE FROM about_info_cards');
                $cardStatement = $pdo->prepare('INSERT INTO about_info_cards (title, content, sort_order) VALUES (?, ?, ?)');
                foreach ($cards as $position => $card) {
                    $cardStatement->execute([$card['title'], $card['content'], $position]);
                }
                $pdo->exec('DELETE FROM about_leadership');
                $leaderStatement = $pdo->prepare('INSERT INTO about_leadership (name, title, bio, image_path, image_side, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
                foreach ($leadership as $position => $person) {
                    $leaderStatement->execute([$person['name'], $person['title'], $person['bio'], $person['image_path'] ?: null, $person['image_side'], $position]);
                }
                $pdo->exec('DELETE FROM about_images');
                $aboutImageStatement = $pdo->prepare('INSERT INTO about_images (image_path, sort_order) VALUES (?, ?)');
                foreach ($selectedAboutImages as $position => $aboutImagePath) {
                    $aboutImageStatement->execute([$aboutImagePath, $position]);
                }
                $pdo->commit();

                foreach (array_unique(array_merge($existingAboutImagePaths, [$settings['about_image']])) as $oldAboutImagePath) {
                    if ($oldAboutImagePath && !in_array($oldAboutImagePath, $selectedAboutImages, true)
                        && preg_match('#^assets/uploads/about/about_[a-f0-9]{32}\.(png|jpg|webp)$#', $oldAboutImagePath)) {
                        $oldImage = dirname(__DIR__) . '/' . $oldAboutImagePath;
                        if (is_file($oldImage) && !unlink($oldImage)) {
                            error_log('Unable to remove an unused About image: ' . $oldImage);
                        }
                    }
                }
                $retainedLeaderImages = array_filter(array_column($leadership, 'image_path'));
                foreach (array_column($aboutLeadership, 'image_path') as $oldLeaderImagePath) {
                    if ($oldLeaderImagePath && !in_array($oldLeaderImagePath, $retainedLeaderImages, true)
                        && preg_match('#^assets/uploads/about/(ceo|leader)_[a-f0-9]{32}\.(png|jpg|webp)$#', $oldLeaderImagePath)) {
                        $oldLeaderImage = dirname(__DIR__) . '/' . $oldLeaderImagePath;
                        if (is_file($oldLeaderImage) && !unlink($oldLeaderImage)) {
                            error_log('Unable to remove an unused leadership image: ' . $oldLeaderImage);
                        }
                    }
                }

                header('Location: about.php?msg=saved');
                exit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($newImagePaths as $newPath) {
                    $newImage = dirname(__DIR__) . '/' . $newPath;
                    if (is_file($newImage) && !unlink($newImage)) {
                        error_log('Unable to remove an unreferenced About image: ' . $newImage);
                    }
                }
                error_log('About section update failed: ' . $e->getMessage());
                $error = 'The About section could not be saved. Please try again.';
            }
        }

        if ($error !== '') {
            foreach ($newImagePaths as $newPath) {
                $newImage = dirname(__DIR__) . '/' . $newPath;
                if (is_file($newImage) && !unlink($newImage)) {
                    error_log('Unable to remove an unreferenced About image: ' . $newImage);
                }
            }
            if (isset($existingAboutImagePaths, $selectedAboutImages)) {
                $aboutImages = array_values(array_filter(
                    $selectedAboutImages,
                    static fn ($path): bool => !in_array($path, $newImagePaths, true)
                ));
                if (!$aboutImages) {
                    $aboutImages = $existingAboutImagePaths ?: [$defaults['about_image']];
                }
            }
        }
    }

    $settings['about_title'] = $title;
    $settings['about_content'] = $content;
    $settings['about_title_color'] = is_string($titleColor) && preg_match('/^#[0-9a-fA-F]{6}$/', $titleColor) ? $titleColor : $settings['about_title_color'];
    $settings['about_content_color'] = is_string($contentColor) && preg_match('/^#[0-9a-fA-F]{6}$/', $contentColor) ? $contentColor : $settings['about_content_color'];
    $settings['about_alignment'] = is_string($alignment) && in_array($alignment, ['left', 'center', 'right'], true) ? $alignment : $settings['about_alignment'];
    $settings['about_title_font'] = is_string($titleFont) && isset($fontOptions[$titleFont]) ? $titleFont : $settings['about_title_font'];
    $settings['about_content_font'] = is_string($contentFont) && isset($fontOptions[$contentFont]) ? $contentFont : $settings['about_content_font'];
    $settings['about_title_size'] = $titleSize !== false && $titleSize >= 20 && $titleSize <= 56 ? $titleSize : $settings['about_title_size'];
    $settings['about_content_size'] = $contentSize !== false && $contentSize >= 12 && $contentSize <= 24 ? $contentSize : $settings['about_content_size'];
    $settings['about_title_bold'] = $titleBold;
    $settings['about_title_italic'] = $titleItalic;
    $settings['about_content_bold'] = $contentBold;
    $settings['about_content_italic'] = $contentItalic;
    if ($error === '' && isset($imagePath)) {
        $settings['about_image'] = $imagePath;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Section | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .about-entry .entry-close-label { display: none; }
        .about-entry[open] .entry-open-label { display: none; }
        .about-entry[open] .entry-close-label { display: inline; }
    </style>
</head>
<body class="flex min-h-screen bg-slate-50">
    <?php include 'includes/sidebar.php'; ?>
    <main class="flex min-h-screen min-w-0 flex-1 flex-col pt-16 md:ml-64 md:pt-0">
        <header class="sticky top-16 z-30 flex h-20 shrink-0 items-center justify-between border-b border-gray-100 bg-white/80 p-4 backdrop-blur md:top-0 md:px-8">
            <h1 class="text-xl font-bold text-gray-900">About Section</h1>
        </header>
        <div class="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-8">
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">About section saved successfully.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['about_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="MAX_FILE_SIZE" value="10485760">
                <details class="group rounded-xl border border-slate-200">
                    <summary class="cursor-pointer list-none px-5 py-4 font-bold text-slate-900 marker:hidden">
                        <span class="flex items-center justify-between gap-3">
                            <span>Main About Content & Design</span>
                            <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 transition group-open:border-blue-200 group-open:bg-blue-50 group-open:text-blue-700">
                                <span class="group-open:hidden">Expand</span><span class="hidden group-open:inline">Collapse</span>
                                <svg class="h-4 w-4 transition-transform group-open:rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" /></svg>
                            </span>
                        </span>
                    </summary>
                    <div class="space-y-6 border-t border-slate-100 p-5">
                <label class="block text-sm font-semibold text-slate-700">Section title
                    <input name="about_title" maxlength="160" required value="<?= htmlspecialchars($settings['about_title'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                </label>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">Title color
                        <input name="about_title_color" type="color" required value="<?= htmlspecialchars($settings['about_title_color'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block h-12 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-2">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">Text alignment
                        <select name="about_alignment" required class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                            <?php foreach (['left' => 'Left', 'center' => 'Center', 'right' => 'Right', 'justify' => 'Justify'] as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $settings['about_alignment'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <?php foreach ([
                        'about_title_font' => ['label' => 'Title font', 'sample' => $settings['about_title']],
                        'about_content_font' => ['label' => 'Description font', 'sample' => 'The quick brown fox jumps over the lazy dog.'],
                    ] as $field => $fontField): ?>
                        <label class="block text-sm font-semibold text-slate-700"><?= $fontField['label'] ?>
                            <select name="<?= $field ?>" data-font-select="<?= $field ?>" required class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                                <?php foreach ($fontOptions as $value => $fontOption): ?>
                                    <option value="<?= $value ?>" data-family="<?= htmlspecialchars($fontOption['family'], ENT_QUOTES, 'UTF-8') ?>" <?= $settings[$field] === $value ? 'selected' : '' ?>><?= $fontOption['label'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span data-font-preview="<?= $field ?>" class="mt-2 block rounded-lg bg-slate-50 p-3 text-lg font-normal"><?= htmlspecialchars($fontField['sample'], ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">
                        Title size <output data-size-output="about_title_size"><?= (int) $settings['about_title_size'] ?> px</output>
                        <input type="range" name="about_title_size" min="20" max="56" step="1" value="<?= (int) $settings['about_title_size'] ?>" data-size-input class="mt-3 block w-full accent-blue-600">
                        <span class="mt-1 flex justify-between text-xs font-normal text-slate-400"><span>Small</span><span>Large</span></span>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Description size <output data-size-output="about_content_size"><?= (int) $settings['about_content_size'] ?> px</output>
                        <input type="range" name="about_content_size" min="12" max="24" step="1" value="<?= (int) $settings['about_content_size'] ?>" data-size-input class="mt-3 block w-full accent-blue-600">
                        <span class="mt-1 flex justify-between text-xs font-normal text-slate-400"><span>Small</span><span>Large</span></span>
                    </label>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <?php foreach ([
                        'about_title_bold' => 'Bold title',
                        'about_title_italic' => 'Italic title',
                        'about_content_bold' => 'Bold description',
                        'about_content_italic' => 'Italic description',
                    ] as $field => $label): ?>
                        <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="<?= $field ?>" value="1" <?= (int) $settings[$field] === 1 ? 'checked' : '' ?> class="rounded border-slate-300">
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <label class="block text-sm font-semibold text-slate-700">Section content
                    <textarea name="about_content" rows="8" maxlength="10000" required class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"><?= htmlspecialchars($settings['about_content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>
                <label class="block text-sm font-semibold text-slate-700">Description color
                    <input name="about_content_color" type="color" required value="<?= htmlspecialchars($settings['about_content_color'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block h-12 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-2">
                </label>
                <div>
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700" for="about_images">About section images <span class="font-normal text-slate-500">(up to 4 images; PNG, JPEG, or WebP; 10 MB each)</span></label>
                            <p class="mt-1 text-xs text-slate-500">The homepage shows these as a carousel. Keep or remove existing images, then add more.</p>
                        </div>
                    </div>
                    <div id="about-image-list" class="mt-4 grid gap-3 sm:grid-cols-2">
                        <?php foreach ($aboutImages as $imageIndex => $aboutImagePath): ?>
                            <div class="about-image-item flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                <input type="hidden" name="about_existing_images[]" value="<?= htmlspecialchars((string) $aboutImagePath, ENT_QUOTES, 'UTF-8') ?>">
                                <img src="../<?= htmlspecialchars((string) $aboutImagePath, ENT_QUOTES, 'UTF-8') ?>" alt="About image <?= $imageIndex + 1 ?>" class="h-16 w-20 shrink-0 rounded-lg bg-white object-contain">
                                <span class="min-w-0 flex-1 text-xs font-medium text-slate-600">Image <?= $imageIndex + 1 ?><?= $imageIndex === 0 ? ' · First slide' : '' ?></span>
                                <button type="button" data-remove-about-image aria-label="Delete About image <?= $imageIndex + 1 ?>" title="Delete image" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 transition hover:border-red-300 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-4 focus:ring-red-100">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18m-2 0-.9 14H5.9L5 6m4 0V4h6v2m-5 4v6m4-6v6" /></svg>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <label for="about_images" class="mt-4 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-blue-200 bg-blue-50/60 px-5 py-6 text-center transition hover:border-blue-400 hover:bg-blue-50">
                        <span class="text-sm font-bold text-blue-800">Choose additional images</span>
                        <span class="mt-1 text-xs text-slate-500">Select multiple images at once</span>
                        <input id="about_images" name="about_images[]" type="file" multiple accept="image/png,image/jpeg,image/webp" class="sr-only">
                    </label>
                    <div id="about-upload-preview" class="mt-3 grid gap-3 sm:grid-cols-2" aria-live="polite"></div>
                    <button type="button" id="clear-about-uploads" class="mt-2 hidden rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Clear selected uploads</button>
                    <p id="about-image-count" class="mt-2 text-xs text-slate-500" aria-live="polite">Maximum 4 images total. Remove an existing image above to make room.</p>
                </div>
                    </div>
                </details>
                <details class="group rounded-xl border border-slate-200">
                    <summary class="cursor-pointer list-none px-5 py-4 font-bold text-slate-900 marker:hidden">
                        <span class="flex items-center justify-between gap-3">
                            <span>Vision, Mission, Values & Other Cards</span>
                            <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 transition group-open:border-blue-200 group-open:bg-blue-50 group-open:text-blue-700">
                                <span class="group-open:hidden">Expand</span><span class="hidden group-open:inline">Collapse</span>
                                <svg class="h-4 w-4 transition-transform group-open:rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" /></svg>
                            </span>
                        </span>
                    </summary>
                    <div class="space-y-4 border-t border-slate-100 p-5">
                        <p class="text-sm text-slate-500">Add a Vision, Mission, Values, or any other titled information card. Write the title and description yourself; Amharic and other languages are supported. Empty cards are hidden.</p>
                        <div id="about-cards-list" class="space-y-4">
                            <?php foreach ($aboutCards ?: [['title' => '', 'content' => '']] as $rowIndex => $card): ?>
                                <?php $cardTitle = trim((string) ($card['title'] ?? '')); ?>
                                <details class="about-entry about-card-row group rounded-xl border border-slate-200 bg-white">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 font-semibold text-slate-800 marker:hidden">
                                        <span class="row-title min-w-0 break-words"><?= htmlspecialchars($cardTitle !== '' ? $cardTitle : 'New information card', ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 transition group-open:border-blue-200 group-open:bg-blue-50 group-open:text-blue-700">
                                            <span class="entry-open-label">Open</span><span class="entry-close-label">Close</span>
                                        </span>
                                    </summary>
                                    <div class="space-y-4 border-t border-slate-100 p-4">
                                        <label class="block text-sm font-semibold text-slate-700">Card title
                                            <input name="about_cards[<?= $rowIndex ?>][title]" maxlength="160" placeholder="e.g. Vision, Mission, Values, or Goal" value="<?= htmlspecialchars((string) ($card['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                                        </label>
                                        <label class="block text-sm font-semibold text-slate-700">Content
                                            <textarea name="about_cards[<?= $rowIndex ?>][content]" rows="4" maxlength="3000" placeholder="Write the information for this card." class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"><?= htmlspecialchars((string) ($card['content'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                        </label>
                                        <div class="flex justify-end">
                                            <button type="button" data-remove-row class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700 transition hover:border-red-300 hover:bg-red-100">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3m-9 0h12" /></svg>
                                                Remove card
                                            </button>
                                        </div>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" data-add-row="about-card-template" data-target="about-cards-list" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-blue-300 bg-blue-50 px-4 py-3 text-sm font-bold text-blue-700 transition hover:border-blue-400 hover:bg-blue-100">
                            <span class="text-lg leading-none">+</span> Add information card
                        </button>
                    </div>
                </details>
                <details class="group rounded-xl border border-slate-200">
                    <summary class="cursor-pointer list-none px-5 py-4 font-bold text-slate-900 marker:hidden">
                        <span class="flex items-center justify-between gap-3">
                            <span>Leadership Profiles — CEO, Co-Founder & Other Profiles</span>
                            <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 transition group-open:border-blue-200 group-open:bg-blue-50 group-open:text-blue-700">
                                <span class="group-open:hidden">Expand</span><span class="hidden group-open:inline">Collapse</span>
                                <svg class="h-4 w-4 transition-transform group-open:rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" /></svg>
                            </span>
                        </span>
                    </summary>
                    <div class="space-y-4 border-t border-slate-100 p-5">
                        <p class="text-sm text-slate-500">Add a CEO, co-founder, or any other leadership profile. Each profile is optional.</p>
                        <div id="leadership-list" class="space-y-4">
                            <?php foreach ($aboutLeadership ?: [['name' => '', 'title' => '', 'bio' => '', 'image_path' => '']] as $rowIndex => $person): ?>
                                <?php $personName = trim((string) ($person['name'] ?? '')); ?>
                                <details class="about-entry leadership-row group rounded-xl border border-slate-200 bg-white">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 font-semibold text-slate-800 marker:hidden">
                                        <span class="row-title min-w-0 break-words"><?= htmlspecialchars($personName !== '' ? $personName : 'New leadership profile', ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 transition group-open:border-blue-200 group-open:bg-blue-50 group-open:text-blue-700">
                                            <span class="entry-open-label">Open</span><span class="entry-close-label">Close</span>
                                        </span>
                                    </summary>
                                    <div class="space-y-4 border-t border-slate-100 p-4">
                                    <input type="hidden" name="about_leadership[<?= $rowIndex ?>][image]" value="<?= htmlspecialchars((string) ($person['image_path'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <label class="block text-sm font-semibold text-slate-700">Photo position
                                        <select name="about_leadership[<?= $rowIndex ?>][image_side]" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                                            <option value="left" <?= ($person['image_side'] ?? 'left') === 'left' ? 'selected' : '' ?>>Left of profile text</option>
                                            <option value="right" <?= ($person['image_side'] ?? 'left') === 'right' ? 'selected' : '' ?>>Right of profile text</option>
                                        </select>
                                    </label>
                                    <?php if (!empty($person['image_path'])): ?>
                                        <img src="../<?= htmlspecialchars($person['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Current leadership profile photo" class="mb-3 h-24 w-24 rounded-2xl border border-slate-200 object-cover">
                                        <label class="mb-3 flex items-center gap-2 text-sm text-slate-600">
                                            <input type="checkbox" name="about_leadership[<?= $rowIndex ?>][remove_image]" value="1" <?= !empty($person['remove_image']) ? 'checked' : '' ?> class="rounded border-slate-300">
                                            Remove photo
                                        </label>
                                    <?php endif; ?>
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <label class="block text-sm font-semibold text-slate-700">Name
                                            <input name="about_leadership[<?= $rowIndex ?>][name]" maxlength="160" value="<?= htmlspecialchars((string) ($person['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                                        </label>
                                        <label class="block text-sm font-semibold text-slate-700">Your title or role <span class="font-normal text-slate-400">(optional)</span>
                                            <input name="about_leadership[<?= $rowIndex ?>][title]" maxlength="160" value="<?= htmlspecialchars((string) ($person['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. CEO, Co-founder, or any title" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                                        </label>
                                    </div>
                                    <label class="mt-4 block text-sm font-semibold text-slate-700">Biography
                                        <textarea name="about_leadership[<?= $rowIndex ?>][bio]" rows="4" maxlength="3000" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"><?= htmlspecialchars((string) ($person['bio'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                    </label>
                                    <label class="mt-4 block text-sm font-semibold text-slate-700">Photo <span class="font-normal text-slate-500">(optional; PNG, JPEG, or WebP; up to 5 MB)</span>
                                        <input type="file" name="leadership_images[<?= $rowIndex ?>]" accept="image/png,image/jpeg,image/webp" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                                    </label>
                                    <div class="flex justify-end">
                                        <button type="button" data-remove-row class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700 transition hover:border-red-300 hover:bg-red-100">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3m-9 0h12" /></svg>
                                            Remove profile
                                        </button>
                                    </div>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" data-add-row="leadership-template" data-target="leadership-list" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-blue-300 bg-blue-50 px-4 py-3 text-sm font-bold text-blue-700 transition hover:border-blue-400 hover:bg-blue-100">
                            <span class="text-lg leading-none">+</span> Add leadership profile
                        </button>
                    </div>
                </details>
                <div class="flex justify-end border-t border-slate-100 pt-5">
                    <button type="submit" class="rounded-xl bg-blue-600 px-6 py-3 font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">Save About Section</button>
                </div>
            </form>
        </div>
        <?php include 'includes/footer.php'; ?>
    </main>
</body>
<template id="about-card-template">
    <details class="about-entry about-card-row group rounded-xl border border-slate-200 bg-white">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 font-semibold text-slate-800 marker:hidden">
            <span class="row-title min-w-0 break-words">New information card</span>
            <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 transition group-open:border-blue-200 group-open:bg-blue-50 group-open:text-blue-700">
                <span class="entry-open-label">Open</span><span class="entry-close-label">Close</span>
            </span>
        </summary>
        <div class="space-y-4 border-t border-slate-100 p-4">
            <label class="block text-sm font-semibold text-slate-700">Card title<input name="about_cards[__INDEX__][title]" maxlength="160" placeholder="e.g. Vision, Mission, Values, or Goal" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="block text-sm font-semibold text-slate-700">Content<textarea name="about_cards[__INDEX__][content]" rows="4" maxlength="3000" placeholder="Write the information for this card." class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></textarea></label>
            <div class="flex justify-end"><button type="button" data-remove-row class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3m-9 0h12" /></svg>Remove card</button></div>
        </div>
    </details>
</template>
<template id="leadership-template">
    <details class="about-entry leadership-row group rounded-xl border border-slate-200 bg-white">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 font-semibold text-slate-800 marker:hidden">
            <span class="row-title min-w-0 break-words">New leadership profile</span>
            <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 transition group-open:border-blue-200 group-open:bg-blue-50 group-open:text-blue-700">
                <span class="entry-open-label">Open</span><span class="entry-close-label">Close</span>
            </span>
        </summary>
        <div class="space-y-4 border-t border-slate-100 p-4">
            <input type="hidden" name="about_leadership[__INDEX__][image]" value="">
            <label class="block text-sm font-semibold text-slate-700">Photo position
                <select name="about_leadership[__INDEX__][image_side]" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                    <option value="left" selected>Left of profile text</option>
                    <option value="right">Right of profile text</option>
                </select>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-slate-700">Name<input name="about_leadership[__INDEX__][name]" maxlength="160" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
                <label class="block text-sm font-semibold text-slate-700">Your title or role <span class="font-normal text-slate-400">(optional)</span><input name="about_leadership[__INDEX__][title]" maxlength="160" placeholder="e.g. CEO, Co-founder, or any title" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            </div>
            <label class="block text-sm font-semibold text-slate-700">Biography<textarea name="about_leadership[__INDEX__][bio]" rows="4" maxlength="3000" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></textarea></label>
            <label class="block text-sm font-semibold text-slate-700">Photo <span class="font-normal text-slate-500">(optional; PNG, JPEG, or WebP; up to 5 MB)</span><input type="file" name="leadership_images[__INDEX__]" accept="image/png,image/jpeg,image/webp" class="mt-1 block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"></label>
            <div class="flex justify-end"><button type="button" data-remove-row class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3m-9 0h12" /></svg>Remove profile</button></div>
        </div>
    </details>
</template>
<script>
    let nextRowIndex = Math.max(
        ...[...document.querySelectorAll('[name^="about_cards["], [name^="about_leadership["]')]
            .map((field) => Number(field.name.match(/\[(\d+)\]/)?.[1] ?? -1) + 1),
        0
    );
    document.querySelectorAll('[data-add-row]').forEach((button) => {
        button.addEventListener('click', () => {
            const template = document.getElementById(button.dataset.addRow);
            const target = document.getElementById(button.dataset.target);
            target.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextRowIndex++)));
        });
    });
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-row]');
        if (button) button.closest('.about-card-row, .leadership-row').remove();
    });
    document.addEventListener('input', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLInputElement)) return;
        const row = field.closest('.about-card-row, .leadership-row');
        const title = row?.querySelector('.row-title');
        if (!row || !title) return;
        const fallback = row.classList.contains('about-card-row') ? 'New information card' : 'New leadership profile';
        title.textContent = field.value.trim() || fallback;
    });
    const aboutImageInput = document.getElementById('about_images');
    const aboutUploadPreview = document.getElementById('about-upload-preview');
    const clearAboutUploads = document.getElementById('clear-about-uploads');
    const aboutImageCount = document.getElementById('about-image-count');
    const aboutForm = aboutImageInput.closest('form');
    let aboutPreviewUrls = [];
    const updateAboutImageCount = () => {
        const total = document.querySelectorAll('#about-image-list .about-image-item').length + aboutImageInput.files.length;
        const oversizedImage = [...aboutImageInput.files].some((file) => file.size > 10 * 1024 * 1024);
        aboutImageCount.textContent = oversizedImage
            ? 'Each image must be 10 MB or smaller. Remove any larger selected image.'
            : total > 4
            ? `You selected ${total} images. Keep the total at 4 or fewer.`
            : `${total} of 4 images selected. Remove an existing image above to make room.`;
        aboutImageCount.classList.toggle('text-red-700', total > 4 || oversizedImage);
        aboutImageCount.classList.toggle('text-slate-500', total <= 4 && !oversizedImage);
        return { total, oversizedImage };
    };
    const renderAboutUploadPreview = () => {
        aboutPreviewUrls.forEach((url) => URL.revokeObjectURL(url));
        aboutPreviewUrls = [];
        aboutUploadPreview.replaceChildren();
        [...aboutImageInput.files].forEach((file, index) => {
            const item = document.createElement('div');
            item.className = 'flex items-center gap-3 rounded-xl border border-blue-100 bg-white p-3';
            const image = document.createElement('img');
            const previewUrl = URL.createObjectURL(file);
            aboutPreviewUrls.push(previewUrl);
            image.src = previewUrl;
            image.alt = `Selected About image ${index + 1}`;
            image.className = 'h-16 w-20 shrink-0 rounded-lg bg-slate-50 object-contain';
            const name = document.createElement('span');
            name.className = 'min-w-0 flex-1 break-all text-xs font-medium text-slate-600';
            name.textContent = file.name;
            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.dataset.removeAboutUpload = String(index);
            removeButton.setAttribute('aria-label', `Delete selected image ${index + 1}`);
            removeButton.title = 'Delete image';
            removeButton.className = 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 transition hover:border-red-300 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-4 focus:ring-red-100';
            removeButton.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18m-2 0-.9 14H5.9L5 6m4 0V4h6v2m-5 4v6m4-6v6" /></svg>';
            item.append(image, name, removeButton);
            aboutUploadPreview.append(item);
        });
        clearAboutUploads.classList.toggle('hidden', aboutImageInput.files.length === 0);
        updateAboutImageCount();
    };
    aboutImageInput.addEventListener('change', renderAboutUploadPreview);
    clearAboutUploads.addEventListener('click', () => {
        aboutImageInput.value = '';
        renderAboutUploadPreview();
    });
    aboutForm.addEventListener('submit', (event) => {
        const { total, oversizedImage } = updateAboutImageCount();
        if (total > 4 || oversizedImage) {
            event.preventDefault();
            aboutImageCount.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
    document.addEventListener('click', (event) => {
        const uploadButton = event.target.closest('[data-remove-about-upload]');
        if (uploadButton) {
            const files = [...aboutImageInput.files];
            files.splice(Number(uploadButton.dataset.removeAboutUpload), 1);
            const transfer = new DataTransfer();
            files.forEach((file) => transfer.items.add(file));
            aboutImageInput.files = transfer.files;
            renderAboutUploadPreview();
            return;
        }
        const button = event.target.closest('[data-remove-about-image]');
        if (button) {
            button.closest('.about-image-item').remove();
            updateAboutImageCount();
        }
    });
    updateAboutImageCount();

    document.querySelectorAll('[data-size-input]').forEach((input) => {
        const output = document.querySelector(`[data-size-output="${input.name}"]`);
        const update = () => { output.value = `${input.value} px`; output.textContent = `${input.value} px`; };
        input.addEventListener('input', update);
        update();
    });

    document.querySelectorAll('[data-font-select]').forEach((select) => {
        const preview = document.querySelector(`[data-font-preview="${select.name}"]`);
        const update = () => {
            preview.style.fontFamily = select.selectedOptions[0].dataset.family;
        };
        select.addEventListener('change', update);
        update();
    });
</script>
</html>
