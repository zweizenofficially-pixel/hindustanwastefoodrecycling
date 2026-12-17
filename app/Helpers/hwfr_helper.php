<?php

/**
 * Site-wide view helpers (adapted from kivotec's kivo_helper). Loaded via app/Config/Autoload.php.
 */
if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return service('settings')->get($key, $default);
    }
}

if (! function_exists('e')) {
    /** Escape for HTML output. */
    function e($value): string
    {
        return esc((string) ($value ?? ''));
    }
}

if (! function_exists('asset')) {
    /** Public asset URL with cache-busting based on file mtime. */
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = FCPATH . $path;

        return base_url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}

if (! function_exists('href')) {
    /** Site-relative path → absolute URL; leaves external, mailto, tel and # links untouched. */
    function href(string $path): string
    {
        if ($path === '' || preg_match('#^(https?:|mailto:|tel:|\#|//)#i', $path)) {
            return $path;
        }

        return site_url(ltrim($path, '/'));
    }
}

if (! function_exists('whatsapp_link')) {
    /** wa.me link with the configured prefilled message, or '' when no WhatsApp number is set. */
    function whatsapp_link(?string $text = null): string
    {
        $wa = preg_replace('/\D+/', '', (string) setting('whatsapp_number'));
        if ($wa === '') {
            return '';
        }

        return 'https://wa.me/' . $wa . '?text=' . rawurlencode($text ?? (string) setting('whatsapp_message', ''));
    }
}

if (! function_exists('phone_link')) {
    function phone_link(): string
    {
        $tel = preg_replace('/[^\d+]/', '', (string) setting('phone'));

        return $tel === '' ? '' : 'tel:' . $tel;
    }
}

if (! function_exists('json_ld')) {
    /** JSON-LD block that cannot be broken out of by stored strings (</script> is escaped). */
    function json_ld(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);

        return '<script type="application/ld+json">' . ($json ?: 'null') . '</script>';
    }
}

if (! function_exists('icon')) {
    /** Inline SVG icon (stroke icons, 24x24 grid), decorative by default. */
    function icon(string $name, string $class = 'icon'): string
    {
        static $paths = [
            'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
            'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'pin'      => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
            'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'truck'    => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="17.5" r="1.5"/><circle cx="17" cy="17.5" r="1.5"/>',
            'flame'    => '<path d="M12 3c1 3 5 5 5 10a5 5 0 0 1-10 0c0-2 1-3.5 2-4.5 0 2 1 3 2 3 0-3-1-5 1-8.5z"/>',
            'sprout'   => '<path d="M12 21v-8M12 13c0-4-3-6-7-6 0 4 3 6 7 6zM12 11c0-4 3-7 7-7 0 4-3 7-7 7z"/>',
            'factory'  => '<path d="M3 21V10l6 4V10l6 4V5h6v16z"/><path d="M7 17h2M12 17h2M17 17h2"/>',
            'check'    => '<path d="m5 12 4.5 4.5L19 7"/>',
            'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'chat'     => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 12h.01M12 12h.01M15.5 12h.01"/>',
            'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
            'send'     => '<path d="M4 12 20 4l-6 16-3-7z"/>',
            'recycle'  => '<path d="M7 19H4.5a1.5 1.5 0 0 1-1.3-2.2L6 12M9.5 6.5 11 4a1.5 1.5 0 0 1 2.6 0L16 8M17 19h2.5a1.5 1.5 0 0 0 1.3-2.2l-1.3-2.3M6 12l-1-3.5M6 12l3.5-1M16 8l1 3.5M16 8l-3.5 1M17 19l-3 2.5M17 19l-3-2.5"/>',
        ];
        if ($name === 'whatsapp') {
            return '<svg class="' . esc($class, 'attr') . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 12 12 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.8-1.2.2-.6.2-1.1.1-1.2l-.4-.3z"/></svg>';
        }

        return '<svg class="' . esc($class, 'attr') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
    }
}

if (! function_exists('nav_items')) {
    /** Menu links as [label, link, new tab]: header (default) or menu_footer_1 / menu_footer_2. */
    function nav_items(string $menu = 'menu_header'): array
    {
        // [label, link, new tab] from Admin > Menus and header
        return array_map(static fn ($r) => [$r['label'] ?? '', $r['link'] ?? '', ($r['new_tab'] ?? '0') === '1'], \App\Libraries\Menus::get($menu));
    }
}

if (! function_exists('tok')) {
    /** Replace {service_areas}, {company}, {phone}, {email} in admin-written text with the current settings ($html: text is HTML, so escape the values). */
    function tok($text, bool $html = false): string
    {
        $map = [
            '{service_areas}' => (string) setting('service_areas', 'Kolkata'),
            '{company}'       => (string) setting('company_name', 'Hindustan Waste Food Recycling'),
            '{phone}'         => (string) setting('phone', ''),
            '{email}'         => (string) setting('email', ''),
        ];

        return strtr((string) $text, $html ? array_map('esc', $map) : $map);
    }
}

if (! function_exists('component')) {
    /**
     * Render app/Views/components/{name}.php with only the data given.
     * Uses a fresh renderer so component variables never leak into (or wipe) the page's own view data.
     */
    function component(string $name, array $data = []): string
    {
        return single_service('renderer')->setData($data, 'raw')->render('components/' . $name, ['saveData' => false]);
    }
}
