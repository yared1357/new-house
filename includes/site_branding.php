<?php
function get_site_branding(PDO $pdo): array
{
    $defaults = [
        'site_name' => 'LuxeEstate',
        'logo_path' => null,
        'header_background' => '#212450',
        'header_text' => '#ffffff',
        'footer_background' => '#111827',
        'footer_text' => '#d1d5db',
        'office_addresses' => [],
        'phone_numbers' => [],
        'social_links' => [],
    ];

    $stmt = $pdo->query(
        'SELECT site_name, logo_path, header_background, header_text, footer_background, footer_text
         FROM site_settings WHERE id = 1'
    );
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$settings) {
        return $defaults;
    }

    $settings = array_merge($defaults, $settings);
    foreach (['header_background', 'header_text', 'footer_background', 'footer_text'] as $field) {
        if (!is_string($settings[$field]) || !preg_match('/^#[0-9a-fA-F]{6}$/', $settings[$field])) {
            $settings[$field] = $defaults[$field];
        }
    }
    if (!is_string($settings['site_name']) || trim($settings['site_name']) === '') {
        $settings['site_name'] = $defaults['site_name'];
    }
    if (!is_string($settings['logo_path']) || !preg_match('#^assets/uploads/site-branding/logo_[a-f0-9]{32}\.(png|jpg|webp)$#', $settings['logo_path'])) {
        $settings['logo_path'] = null;
    }
    $settings['office_addresses'] = $pdo->query(
        'SELECT id, label, address FROM office_addresses ORDER BY id'
    )->fetchAll();
    $settings['phone_numbers'] = $pdo->query(
        'SELECT id, label, phone FROM phone_numbers ORDER BY id'
    )->fetchAll();
    $socialStmt = $pdo->query('SELECT id, platform, url FROM social_links ORDER BY platform, id');
    $settings['social_links'] = array_values(array_filter(
        $socialStmt->fetchAll(),
        static function (array $link): bool {
            $scheme = strtolower((string) parse_url($link['url'], PHP_URL_SCHEME));
            return filter_var($link['url'], FILTER_VALIDATE_URL) !== false
                && in_array($scheme, ['http', 'https'], true);
        }
    ));

    return $settings;
}

function render_site_brand(array $settings, string $imageClass, string $nameClass, string $pathPrefix = ''): void
{
    if (!empty($settings['logo_path'])) {
        ?>
        <img src="<?= htmlspecialchars($pathPrefix . $settings['logo_path'], ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars($settings['site_name'], ENT_QUOTES, 'UTF-8') ?>"
            class="<?= htmlspecialchars($imageClass, ENT_QUOTES, 'UTF-8') ?> object-contain">
        <?php
        return;
    }
    ?>
    <span class="<?= htmlspecialchars($nameClass, ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($settings['site_name'], ENT_QUOTES, 'UTF-8') ?>
    </span>
    <?php
}

function render_social_platform_icon(string $platform): void
{
    $platform = strtolower(trim($platform));
    ?>
    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <?php switch ($platform):
            case 'facebook': ?>
                <path d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.6 1.6-1.6h1.7V3.8c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H7.3v3h2.8v8h3.4z" />
                <?php break; case 'instagram': ?>
                <rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2" />
                <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2" />
                <circle cx="17.5" cy="6.8" r="1.2" />
                <?php break; case 'x': ?>
                <path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.8 5.7 22H2.5l7.3-8.4L1.8 2h6.5l4.5 6.7L18.9 2zm-1.1 18h1.7L7.3 3.9H5.5L17.8 20z" />
                <?php break; case 'linkedin': ?>
                <path d="M5.2 8.6a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM3.5 10h3.4v10.5H3.5V10zm5.4 0h3.3v1.4h.1c.5-.9 1.6-1.8 3.3-1.8 3.5 0 4.1 2.3 4.1 5.2v5.7h-3.4v-5c0-1.2 0-2.8-1.7-2.8s-2 1.3-2 2.7v5.1H8.9V10z" />
                <?php break; case 'youtube': ?>
                <path d="M23 7.1a3 3 0 0 0-2.1-2.2C19 4.4 12 4.4 12 4.4s-7 0-8.9.5A3 3 0 0 0 1 7.1a31 31 0 0 0-.5 4.9 31 31 0 0 0 .5 4.9 3 3 0 0 0 2.1 2.2c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.2 31 31 0 0 0 .5-4.9 31 31 0 0 0-.5-4.9zM9.8 15.4V8.6l5.9 3.4-5.9 3.4z" />
                <?php break; case 'tiktok': ?>
                <path d="M19.6 7.1a6.7 6.7 0 0 1-4.1-1.4v9.1a6.1 6.1 0 1 1-5.3-6.1v3.2a2.9 2.9 0 1 0 2.1 2.8V2h3.2c.2 2.3 1.8 4.2 4.1 4.6v.5z" />
                <?php break; case 'whatsapp': ?>
                <path d="M12 2a9.8 9.8 0 0 0-8.4 14.8L2.3 22l5.4-1.4A9.9 9.9 0 1 0 12 2zm0 17.9a8 8 0 0 1-4.1-1.1l-.3-.2-3.2.8.9-3.1-.2-.3A8 8 0 1 1 12 19.9zm4.4-6c-.2-.1-1.4-.7-1.6-.8s-.4-.1-.5.1-.6.8-.8.9-.3.2-.5.1a6.5 6.5 0 0 1-1.9-1.2 7.2 7.2 0 0 1-1.3-1.6c-.1-.2 0-.4.1-.5l.4-.4.2-.4v-.4l-.7-1.7c-.2-.4-.4-.4-.5-.4h-.5a1 1 0 0 0-.7.3 2.2 2.2 0 0 0-.7 1.6 3.8 3.8 0 0 0 .8 2 8.7 8.7 0 0 0 3.4 3.2c.5.2.9.4 1.2.5.5.2 1 .2 1.4.1.4-.1 1.4-.6 1.6-1.1s.2-1 .2-1.1-.2-.2-.4-.3z" />
                <?php break; case 'telegram': ?>
                <path d="M21.8 4.4 18.5 20c-.3 1.1-.9 1.4-1.8.9l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.4-5.1 9.2-8.3c.4-.4-.1-.6-.6-.2L6 13.5l-4.9-1.5c-1.1-.3-1.1-1 .2-1.5L20.4 3c.9-.3 1.7.2 1.4 1.4z" />
                <?php break; case 'snapchat': ?>
                <path d="M12 2c-3 0-4.8 2.2-4.8 5.2 0 .8.1 1.7.2 2.5-.4.2-1.1 0-1.6-.3-.4-.2-.8-.1-.9.3-.1.4.2.8.8 1.1.4.2 1 .4 1.5.5-.5 1.5-1.8 3-3.6 3.8-.5.2-.5.8 0 1 .7.3 1.4.4 2.1.5.3.8.7 1 1.7.9 1.1-.1 2.1-.5 3.1-.5s2 .4 3.1.5c1 .1 1.4-.1 1.7-.9.7-.1 1.4-.2 2.1-.5.5-.2.5-.8 0-1-1.8-.8-3.1-2.3-3.6-3.8.5-.1 1.1-.3 1.5-.5.6-.3.9-.7.8-1.1-.1-.4-.5-.5-.9-.3-.5.3-1.2.5-1.6.3.1-.8.2-1.7.2-2.5C16.8 4.2 15 2 12 2z" />
                <?php break; case 'pinterest': ?>
                <path d="M12 2a10 10 0 0 0-3.6 19.3c0-.8 0-1.8.2-2.7l1.3-5.5s-.3-.6-.3-1.5c0-1.4.8-2.4 1.8-2.4.8 0 1.2.6 1.2 1.4 0 .9-.6 2.2-.9 3.4-.3 1 .5 1.8 1.5 1.8 1.8 0 3.1-2.3 3.1-5 0-2.1-1.4-3.7-4-3.7-2.9 0-4.7 2.2-4.7 4.6 0 .8.2 1.4.6 1.9.2.2.2.3.1.6l-.2.8c-.1.3-.3.4-.6.3-1.3-.5-1.9-1.9-1.9-3.5 0-2.6 2.2-5.8 6.7-5.8 3.6 0 6 2.6 6 5.4 0 3.7-2 6.5-5 6.5-1 0-2-.6-2.3-1.2l-.7 2.8c-.2 1-.7 1.9-1.1 2.6A10 10 0 1 0 12 2z" />
                <?php default: ?>
                <circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.8" />
                <path d="M8 12h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
        <?php endswitch; ?>
    </svg>
    <?php
}

function render_site_branding_styles(array $settings): void
{
    ?>
    <style>
        :root {
            --site-header-background: <?= htmlspecialchars($settings['header_background'], ENT_QUOTES, 'UTF-8') ?>;
            --site-header-text: <?= htmlspecialchars($settings['header_text'], ENT_QUOTES, 'UTF-8') ?>;
            --site-footer-background: <?= htmlspecialchars($settings['footer_background'], ENT_QUOTES, 'UTF-8') ?>;
            --site-footer-text: <?= htmlspecialchars($settings['footer_text'], ENT_QUOTES, 'UTF-8') ?>;
        }
        .site-public-header {
            background-color: var(--site-header-background) !important;
            color: var(--site-header-text) !important;
        }
        .site-public-header a,
        .site-public-header .site-brand-name {
            color: var(--site-header-text) !important;
        }
        .site-public-header .site-public-nav {
            background-color: transparent;
            border-color: transparent;
        }
        .site-public-header .site-public-nav a {
            background-color: transparent !important;
            box-shadow: none !important;
            color: var(--site-header-text) !important;
        }
        .site-public-header .site-public-nav a:hover,
        .site-public-header .site-public-nav a:focus-visible {
            background-color: rgba(127, 127, 127, 0.14) !important;
        }
        .site-public-header .site-public-nav a:focus-visible {
            outline: 2px solid currentColor;
            outline-offset: 2px;
        }
        .site-property-search {
            background-color: var(--site-header-background) !important;
            border-color: color-mix(in srgb, var(--site-header-text) 24%, var(--site-header-background)) !important;
            color: var(--site-header-text) !important;
        }
        .site-property-search .site-property-search-filter {
            background-color: color-mix(in srgb, var(--site-header-text) 8%, var(--site-header-background)) !important;
            border-color: color-mix(in srgb, var(--site-header-text) 28%, var(--site-header-background)) !important;
        }
        .site-property-search select {
            color: var(--site-header-text) !important;
        }
        .site-property-search select option {
            background-color: var(--site-header-background);
            color: var(--site-header-text);
        }
        .site-property-search .site-property-search-arrow {
            color: var(--site-header-text) !important;
        }
        .site-property-search .site-property-search-filter:focus-within {
            border-color: var(--site-header-text) !important;
        }
        .site-public-header a.site-header-phone {
            border-color: color-mix(in srgb, var(--site-header-text) 24%, transparent) !important;
            background-color: color-mix(in srgb, var(--site-header-text) 10%, transparent) !important;
            color: var(--site-header-text) !important;
        }
        .site-public-header a.site-header-phone:hover,
        .site-public-header a.site-header-phone:focus-visible {
            background-color: color-mix(in srgb, var(--site-header-text) 18%, transparent) !important;
        }
        .site-public-header a.site-header-phone svg {
            color: var(--site-header-text) !important;
        }
        .site-public-header button.site-header-phone {
            border-color: color-mix(in srgb, var(--site-header-text) 24%, transparent) !important;
            background-color: color-mix(in srgb, var(--site-header-text) 10%, transparent) !important;
            color: var(--site-header-text) !important;
        }
        .site-public-header button.site-header-phone:hover,
        .site-public-header button.site-header-phone:focus-visible {
            background-color: color-mix(in srgb, var(--site-header-text) 18%, transparent) !important;
        }
        .site-public-header button.site-header-phone svg {
            color: var(--site-header-text) !important;
        }
        .site-public-header .site-header-phone-menu {
            background-color: var(--site-header-background);
            border-color: color-mix(in srgb, var(--site-header-text) 24%, var(--site-header-background));
            color: var(--site-header-text);
        }
        .site-public-header .site-header-phone-menu a {
            color: var(--site-header-text) !important;
        }
        .site-public-header .site-header-phone-menu a:hover,
        .site-public-header .site-header-phone-menu a:focus-visible {
            background-color: color-mix(in srgb, var(--site-header-text) 12%, var(--site-header-background));
        }
        @supports not (background-color: color-mix(in srgb, black, transparent)) {
            .site-public-header a.site-header-phone {
                border-color: var(--site-header-text) !important;
                background-color: transparent !important;
            }
            .site-public-header button.site-header-phone {
                border-color: var(--site-header-text) !important;
                background-color: transparent !important;
            }
        }
        .site-public-footer,
        .site-public-footer *:not(input):not(button) {
            color: var(--site-footer-text) !important;
        }
        .site-public-footer {
            background-color: var(--site-footer-background) !important;
            border-color: color-mix(in srgb, var(--site-footer-text) 24%, var(--site-footer-background)) !important;
        }
        .site-public-footer input,
        .site-public-footer button {
            color: var(--site-footer-text) !important;
        }
        .site-public-footer :is(input, textarea, select) {
            background-color: color-mix(in srgb, var(--site-footer-text) 8%, var(--site-footer-background)) !important;
            border-color: color-mix(in srgb, var(--site-footer-text) 30%, var(--site-footer-background)) !important;
            color: var(--site-footer-text) !important;
        }
        .site-public-footer :is(input, textarea, select)::placeholder {
            color: var(--site-footer-text) !important;
            opacity: 1;
        }
        .site-public-footer .site-footer-accent {
            background-color: color-mix(in srgb, var(--site-footer-background) 82%, var(--site-footer-text)) !important;
        }
        .site-public-footer .site-footer-accent:hover,
        .site-public-footer .site-footer-accent:focus-visible {
            background-color: color-mix(in srgb, var(--site-footer-background) 72%, var(--site-footer-text)) !important;
        }
        .site-public-footer :is(a, button, input, textarea, select):focus-visible {
            outline: 2px solid var(--site-footer-text);
            outline-offset: 3px;
        }
        .site-public-footer hr,
        .site-public-footer [class*="border-t"],
        .site-public-footer [class*="border-b"] {
            border-color: color-mix(in srgb, var(--site-footer-text) 24%, var(--site-footer-background)) !important;
        }
        .site-public-footer #subscribe-alert {
            background-color: color-mix(in srgb, var(--site-footer-text) 10%, var(--site-footer-background)) !important;
            border-color: color-mix(in srgb, var(--site-footer-text) 32%, var(--site-footer-background)) !important;
        }
        @media (max-width: 639px) {
            .site-public-footer {
                text-align: left;
            }
            .site-public-footer .grid > * {
                min-width: 0;
            }
            .site-public-footer .site-brand-name {
                max-width: 7.5rem;
                font-size: 1.05rem;
                line-height: 1.25;
            }
            .site-public-footer h5 {
                margin-bottom: 1rem;
                font-size: 1rem;
                line-height: 1.25;
            }
            .site-public-footer [aria-label="Social media"] {
                justify-content: flex-start;
            }
            .site-public-footer #newsletter form {
                width: 100%;
                gap: 0.375rem;
            }
            .site-public-footer #newsletter input {
                min-height: 3rem;
                width: 100%;
                padding-left: 0.625rem;
                padding-right: 0.625rem;
                font-size: 0.75rem;
            }
            .site-public-footer #newsletter button {
                width: 2.75rem;
            }
            .site-public-footer li {
                min-width: 0;
            }
            .site-public-footer address {
                max-width: 100%;
                overflow-wrap: anywhere;
            }
        }
    </style>
    <?php
}
