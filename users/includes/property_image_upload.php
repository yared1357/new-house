<?php

function save_property_image(array $file, string $imageType = 'cover'): string
{
    $directories = [
        'cover' => 'assets/images',
        'gallery' => 'assets/images/gallery',
    ];

    if (!isset($directories[$imageType])) {
        throw new InvalidArgumentException('Invalid property image type.');
    }

    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error !== UPLOAD_ERR_OK) {
        $message = match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The selected image is too large. Choose an image under 10 MB.',
            UPLOAD_ERR_PARTIAL => 'The image upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Please select a cover image before publishing.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded image. Check the upload folder permissions.',
            UPLOAD_ERR_EXTENSION => 'The server stopped the image upload. Please try another image.',
            default => 'The image could not be uploaded. Please try again.',
        };
        throw new RuntimeException($message);
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('The uploaded image could not be verified. Please choose it again.');
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false || $fileSize > 10 * 1024 * 1024) {
        throw new RuntimeException('Each property image must be smaller than 10 MB.');
    }

    $imageInfo = getimagesize($temporaryPath);
    $extensions = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    $imageFormat = $imageInfo[2] ?? null;
    if (!isset($extensions[$imageFormat])) {
        throw new RuntimeException('Choose a valid JPG, PNG, GIF, or WEBP image.');
    }

    $relativeDirectory = $directories[$imageType];
    $uploadDirectory = dirname(__DIR__, 2) . '/' . $relativeDirectory;
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The image upload folder could not be created.');
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException('The image upload folder is not writable by the web server.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$imageFormat];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . '/' . $filename)) {
        throw new RuntimeException('The server could not save the image. Please try again.');
    }

    return $relativeDirectory . '/' . $filename;
}

function remove_property_image_uploads(array $imagePaths): void
{
    $projectRoot = dirname(__DIR__, 2);
    foreach ($imagePaths as $imagePath) {
        if (
            is_string($imagePath) &&
            (str_starts_with($imagePath, 'assets/images/') || str_starts_with($imagePath, 'assets/images/gallery/'))
        ) {
            $absolutePath = $projectRoot . '/' . $imagePath;
            if (is_file($absolutePath) && !unlink($absolutePath)) {
                error_log('Could not remove failed property image upload: ' . $absolutePath);
            }
        }
    }
}
