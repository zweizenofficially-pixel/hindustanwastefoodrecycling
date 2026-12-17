<?php

namespace App\Libraries;

/**
 * Site-wide design settings (Admin > Theme): colours and typography for body, h1-h6, menu,
 * header, footer and buttons. Stored as theme_* rows in website_settings and output as a
 * <style> block after app.css, so an empty value keeps the stylesheet default.
 * Pages can override fonts and colours too (website_pages.design_json, same keys as PAGE_FIELDS).
 */
class Theme
{
    /** key => [label, CSS font stack, Google Fonts family:weights (null = self-hosted or system)] */
    public const FONTS = [
        ''                 => ['Default', '', null],
        'manrope'          => ['Manrope', '"Manrope", system-ui, sans-serif', null],
        'inter'            => ['Inter', '"Inter", system-ui, sans-serif', null],
        'system'           => ['System UI', 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif', null],
        'poppins'          => ['Poppins', '"Poppins", sans-serif', 'Poppins:wght@300;400;500;600;700;800'],
        'roboto'           => ['Roboto', '"Roboto", sans-serif', 'Roboto:wght@300;400;500;700'],
        'open-sans'        => ['Open Sans', '"Open Sans", sans-serif', 'Open Sans:wght@300;400;500;600;700;800'],
        'lato'             => ['Lato', '"Lato", sans-serif', 'Lato:wght@300;400;700;900'],
        'montserrat'       => ['Montserrat', '"Montserrat", sans-serif', 'Montserrat:wght@300;400;500;600;700;800'],
        'raleway'          => ['Raleway', '"Raleway", sans-serif', 'Raleway:wght@300;400;500;600;700;800'],
        'nunito'           => ['Nunito', '"Nunito", sans-serif', 'Nunito:wght@300;400;500;600;700;800'],
        'dm-sans'          => ['DM Sans', '"DM Sans", sans-serif', 'DM Sans:wght@300;400;500;600;700;800'],
        'work-sans'        => ['Work Sans', '"Work Sans", sans-serif', 'Work Sans:wght@300;400;500;600;700;800'],
        'rubik'            => ['Rubik', '"Rubik", sans-serif', 'Rubik:wght@300;400;500;600;700;800'],
        'mulish'           => ['Mulish', '"Mulish", sans-serif', 'Mulish:wght@300;400;500;600;700;800'],
        'source-sans-3'    => ['Source Sans 3', '"Source Sans 3", sans-serif', 'Source Sans 3:wght@300;400;500;600;700;800'],
        'noto-sans'        => ['Noto Sans', '"Noto Sans", sans-serif', 'Noto Sans:wght@300;400;500;600;700;800'],
        'hind'             => ['Hind', '"Hind", sans-serif', 'Hind:wght@300;400;500;600;700'],
        'oswald'           => ['Oswald', '"Oswald", sans-serif', 'Oswald:wght@300;400;500;600;700'],
        'playfair-display' => ['Playfair Display (serif)', '"Playfair Display", Georgia, serif', 'Playfair Display:wght@400;500;600;700;800'],
        'merriweather'     => ['Merriweather (serif)', '"Merriweather", Georgia, serif', 'Merriweather:wght@300;400;700;900'],
        'lora'             => ['Lora (serif)', '"Lora", Georgia, serif', 'Lora:wght@400;500;600;700'],
        'georgia'          => ['Georgia (serif)', 'Georgia, "Times New Roman", serif', null],
    ];

    public const WEIGHTS = ['' => 'Default', '300' => 'Light 300', '400' => 'Regular 400', '500' => 'Medium 500', '600' => 'Semibold 600', '700' => 'Bold 700', '800' => 'Extra bold 800', '900' => 'Black 900:wght@300;400;500;600;700;800'];

    /** Text elements with their own font settings: key => [label, CSS selector]. */
    public const ELEMENTS = [
        'body'    => ['Body text', 'body'],
        'h1'      => ['H1 heading', 'h1, .h1'],
        'h2'      => ['H2 heading', 'h2, .h2'],
        'h3'      => ['H3 heading', 'h3, .h3'],
        'h4'      => ['H4 heading', 'h4, .h4'],
        'h5'      => ['H5 heading', 'h5, .h5'],
        'h6'      => ['H6 heading', 'h6, .h6'],
        'nav'     => ['Menu links', '.site-nav .nav-link, .site-offcanvas .nav-link'],
        'topbar'  => ['Header top bar', '.topbar'],
        'eyebrow' => ['Small labels above headings', '.eyebrow'],
        'button'  => ['Buttons', '.btn'],
        'footer'  => ['Footer text', '.site-footer'],
        'footer_h'=> ['Footer column headings', '.site-footer h2'],
    ];

    /** Colour settings: key => [label, group, CSS variable or null (custom rule)] */
    public const COLORS = [
        'primary'          => ['Primary (forest green)', 'Brand colours', '--hw-forest'],
        'primary_dark'     => ['Primary dark (hero / top bar)', 'Brand colours', '--hw-forest-900'],
        'accent'           => ['Accent (eco green)', 'Brand colours', '--hw-eco'],
        'accent_dark'      => ['Accent dark (buttons, links)', 'Brand colours', '--hw-eco-600'],
        'dark'             => ['Dark (text, footer)', 'Brand colours', '--hw-charcoal'],
        'light_bg'         => ['Light section background', 'Brand colours', '--hw-natural'],
        'muted'            => ['Muted text', 'Brand colours', '--hw-muted'],
        'page_bg'          => ['Page background', 'Brand colours', null],
        'link'             => ['Links', 'Brand colours', null],
        'header_bg'        => ['Header background', 'Header and menu', null],
        'nav_hover_bg'     => ['Menu hover background', 'Header and menu', null],
        'nav_active_bg'    => ['Menu active background', 'Header and menu', null],
        'nav_active_color' => ['Menu active text', 'Header and menu', null],
        'topbar_bg'        => ['Top bar background', 'Header and menu', null],
        'hero_bg'          => ['Hero background', 'Hero banner', null],
        'hero_text'        => ['Hero text', 'Hero banner', null],
        'hero_heading'     => ['Hero heading', 'Hero banner', null],
        'btn_bg'           => ['Main button background', 'Buttons', null],
        'btn_text'         => ['Main button text', 'Buttons', null],
        'btn_hover_bg'     => ['Main button hover background', 'Buttons', null],
        'footer_bg'        => ['Footer background', 'Footer', null],
        'footer_link'      => ['Footer links', 'Footer', null],
        'footer_link_hover'=> ['Footer link hover', 'Footer', null],
    ];

    public const RADIUS = ['' => 'Default (pill)', 'rounded' => 'Rounded', 'square' => 'Square:wght@300;400;500;600;700;800'];

    /** Per-page overrides (Admin > Pages > design). */
    public const PAGE_FIELDS = [
        'heading_font' => ['font', 'Heading font:wght@300;400;500;600;700;800'],
        'body_font'    => ['font', 'Body font:wght@300;400;500;600;700;800'],
        'primary'      => ['color', 'Primary colour:wght@300;400;500;600;700;800'],
        'accent'       => ['color', 'Accent colour:wght@300;400;500;600;700;800'],
        'accent_dark'  => ['color', 'Button and link colour:wght@300;400;500;600;700;800'],
        'heading'      => ['color', 'Heading colour:wght@300;400;500;600;700;800'],
        'text'         => ['color', 'Text colour:wght@300;400;500;600;700;800'],
        'page_bg'      => ['color', 'Page background:wght@300;400;500;600;700;800'],
        'hero_bg'      => ['color', 'Hero background:wght@300;400;500;600;700;800'],
    ];

    /** Every theme_* setting key => type (font|size|weight|color|radius). */
    public static function keys(): array
    {
        $out = [];
        foreach (array_keys(self::ELEMENTS) as $el) {
            $out["theme_{$el}_font"]   = 'font';
            $out["theme_{$el}_size"]   = 'size';
            $out["theme_{$el}_size_m"] = 'size';
            $out["theme_{$el}_weight"] = 'weight';
            $out["theme_{$el}_color"]  = 'color';
        }
        foreach (array_keys(self::COLORS) as $c) {
            $out["theme_c_{$c}"] = 'color';
        }
        $out['theme_btn_radius'] = 'radius';

        return $out;
    }

    /** Clean one value; null when invalid. */
    public static function clean(string $type, string $v): ?string
    {
        $v = trim($v);
        if ($v === '') {
            return '';
        }

        return match ($type) {
            'font'   => isset(self::FONTS[$v]) ? $v : null,
            'weight' => isset(self::WEIGHTS[$v]) ? $v : null,
            'radius' => isset(self::RADIUS[$v]) ? $v : null,
            'color'  => preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtolower($v) : null,
            'size'   => preg_match('/^\d{1,3}(\.\d{1,3})?(px|rem|em|vw|%)$/', $v) ? $v : (preg_match('/^\d{1,3}(\.\d{1,2})?$/', $v) ? $v . 'px' : null),
            default  => null,
        };
    }

    /** CSS for the saved theme (and optional page overrides). */
    public static function css(array $page = []): string
    {
        $g   = static fn (string $k) => (string) setting($k, '');
        $css = '';

        $vars = [];
        foreach (self::COLORS as $key => [, , $var]) {
            if ($var && ($v = $g('theme_c_' . $key)) !== '') {
                $vars[] = $var . ':' . $v;
            }
        }
        if ($v = $g('theme_c_accent_dark')) {
            $vars[] = '--bs-link-color:' . $v;
        }
        if ($v = $g('theme_c_link')) {
            $vars[] = '--bs-link-color:' . $v;
        }
        if ($vars) {
            $css .= ':root{' . implode(';', $vars) . '}';
        }

        $rules = [
            'page_bg'           => 'body{background:%s}',
            'link'              => 'a:not(.btn):not(.nav-link){color:%s}',
            'header_bg'         => '.site-header{background:%s}',
            'nav_hover_bg'      => '.site-nav .nav-link:hover{background:%s}',
            'nav_active_bg'     => '.site-nav .nav-link.active{background:%s}',
            'nav_active_color'  => '.site-nav .nav-link.active,.site-offcanvas .nav-link.active{color:%s}',
            'topbar_bg'         => '.topbar{background:%s}',
            'hero_bg'           => '.hero{background:%1$s}.hero::before{background:linear-gradient(100deg,%1$sf5 0%%,%1$sd9 42%%,%1$s59 100%%)}',
            'hero_text'         => '.hero,.hero .lead,.hero-points{color:%s}',
            'hero_heading'      => '.hero h1{color:%s}',
            'btn_bg'            => '.btn-primary{--bs-btn-bg:%1$s;--bs-btn-border-color:%1$s;--bs-btn-disabled-bg:%1$s}',
            'btn_text'          => '.btn-primary{--bs-btn-color:%1$s;--bs-btn-hover-color:%1$s;--bs-btn-active-color:%1$s}',
            'btn_hover_bg'      => '.btn-primary{--bs-btn-hover-bg:%1$s;--bs-btn-hover-border-color:%1$s}',
            'footer_bg'         => '.site-footer{background:%s}',
            'footer_link'       => '.site-footer a{color:%s}',
            'footer_link_hover' => '.site-footer a:hover{color:%s}',
        ];
        foreach ($rules as $key => $rule) {
            if (($v = $g('theme_c_' . $key)) !== '') {
                $css .= sprintf($rule, $v);
            }
        }
        $radius = ['rounded' => '.6rem', 'square' => '0'][$g('theme_btn_radius')] ?? null;
        if ($radius !== null) {
            $css .= '.btn{--bs-btn-border-radius:' . $radius . '}';
        }

        $mobile = '';
        foreach (self::ELEMENTS as $el => [, $sel]) {
            $decl = [];
            if (($f = $g("theme_{$el}_font")) !== '' && isset(self::FONTS[$f])) {
                $decl[] = 'font-family:' . self::FONTS[$f][1];
                if ($el === 'body') {
                    $css .= ':root{--hw-font-body:' . self::FONTS[$f][1] . '}';
                } elseif ($el === 'h1') {
                    $css .= ':root{--hw-font-head:' . self::FONTS[$f][1] . '}';
                }
            }
            if (($v = $g("theme_{$el}_size")) !== '') {
                $decl[] = 'font-size:' . $v;
            }
            if (($v = $g("theme_{$el}_weight")) !== '') {
                $decl[] = 'font-weight:' . $v;
            }
            if (($v = $g("theme_{$el}_color")) !== '') {
                $decl[] = 'color:' . $v;
            }
            if ($decl) {
                $css .= $sel . '{' . implode(';', $decl) . '}';
            }
            if (($v = $g("theme_{$el}_size_m")) !== '') {
                $mobile .= $sel . '{font-size:' . $v . '}';
            }
        }
        if ($mobile !== '') {
            $css .= '@media (max-width:767.98px){' . $mobile . '}';
        }

        return str_replace(['<', '>'], '', $css . self::pageCss($page)); // values are validated on save; this only guards the <style> element
    }

    /** Per-page overrides, applied on top of the theme. */
    public static function pageCss(array $d): string
    {
        $css = '';
        $map = [
            'primary'     => ':root{--hw-forest:%s}',
            'accent'      => ':root{--hw-eco:%s}',
            'accent_dark' => ':root{--hw-eco-600:%1$s;--bs-link-color:%1$s}',
            'heading'     => 'h1,h2,h3,h4,h5,h6,.h1,.h2,.h3,.h4,.h5,.h6{color:%s}',
            'text'        => 'body{color:%s}',
            'page_bg'     => 'body{background:%s}',
            'hero_bg'     => '.hero{background:%1$s}.hero::before{background:linear-gradient(100deg,%1$sf5 0%%,%1$sd9 42%%,%1$s59 100%%)}',
        ];
        foreach ($map as $k => $rule) {
            if (preg_match('/^#[0-9a-f]{6}$/i', (string) ($d[$k] ?? ''))) {
                $css .= sprintf($rule, $d[$k]);
            }
        }
        if (isset(self::FONTS[$d['heading_font'] ?? '']) && ($d['heading_font'] ?? '') !== '') {
            $css .= ':root{--hw-font-head:' . self::FONTS[$d['heading_font']][1] . '}h1,h2,h3,h4,h5,h6,.h1,.h2,.h3,.h4,.h5,.h6{font-family:' . self::FONTS[$d['heading_font']][1] . '}';
        }
        if (isset(self::FONTS[$d['body_font'] ?? '']) && ($d['body_font'] ?? '') !== '') {
            $css .= ':root{--hw-font-body:' . self::FONTS[$d['body_font']][1] . '}body{font-family:' . self::FONTS[$d['body_font']][1] . '}';
        }

        return $css;
    }

    /** Google Fonts stylesheet URL for the fonts in use, or ''. */
    public static function fontsUrl(array $page = []): string
    {
        $used = [];
        foreach (array_keys(self::ELEMENTS) as $el) {
            $used[] = (string) setting("theme_{$el}_font", '');
        }
        $used[] = $page['heading_font'] ?? '';
        $used[] = $page['body_font'] ?? '';
        $families = [];
        foreach (array_unique($used) as $f) {
            if (! empty(self::FONTS[$f][2])) {
                $families[] = 'family=' . str_replace(' ', '+', self::FONTS[$f][2]); // only weights each family has, or Google rejects the request
            }
        }

        return $families ? 'https://fonts.googleapis.com/css2?' . implode('&', $families) . '&display=swap' : '';
    }
}
