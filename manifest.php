<?php
header('Content-Type: application/manifest+json');
header('Cache-Control: no-cache');

require_once 'admin/includes/db.php';
require_once 'includes/site_branding.php';

$siteBranding = get_site_branding($pdo);
$name = trim((string) $siteBranding['site_name']) ?: 'Real Estate';
$themeColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $siteBranding['header_background'])
    ? $siteBranding['header_background']
    : '#1d269a';

echo json_encode([
    'name' => $name,
    'short_name' => mb_substr($name, 0, 12),
    'description' => $name . ' real estate properties and services',
    'start_url' => '/house/index.php',
    'scope' => '/house/',
    'display' => 'standalone',
    'orientation' => 'portrait-primary',
    'background_color' => '#ffffff',
    'theme_color' => $themeColor,
    'icons' => [
        [
            'src' => '/house/assets/pwa-icon-192.png',
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => '/house/assets/pwa-icon-512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => '/house/assets/pwa-icon-512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'maskable',
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
