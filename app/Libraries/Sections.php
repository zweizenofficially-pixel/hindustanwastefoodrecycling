<?php

namespace App\Libraries;

/**
 * Page section builder: the section types an admin can add to any page, their fields,
 * and the clean-up of posted values. Pages store their sections as JSON in
 * website_pages.sections_json; app/Views/components/sections/{type}.php renders each type.
 *
 * Field types: text, textarea, html (sanitized), url, image (path under public/), select,
 * toggle ('1'/'0'), color (#rrggbb or ''), lines (one value per line → array), items (repeater).
 */
class Sections
{
    public const SCENES = ['' => 'None', 'collection' => 'Collection truck', 'biogas' => 'Biogas digester', 'fertilizer' => 'Digestate to soil', 'industry' => 'Industry', 'network' => 'Multi-site network', 'cycle' => 'Resource cycle'];

    public const ICONS = ['' => 'None', 'truck' => 'Truck', 'recycle' => 'Recycle', 'flame' => 'Flame', 'sprout' => 'Sprout', 'factory' => 'Factory', 'check' => 'Check', 'phone' => 'Phone', 'mail' => 'Mail', 'pin' => 'Location pin', 'chat' => 'Chat', 'arrow' => 'Arrow', 'award' => 'Award', 'shield' => 'Shield', 'document' => 'Certificate', 'clock' => 'Clock', 'basket' => 'Food basket', 'map' => 'Map'];

    public const MOTIFS = ['' => 'None (use icon)', 'site' => 'Site / phone', 'plan' => 'Plan / calendar', 'segregate' => 'Segregate bins', 'process' => 'Processing', 'factory' => 'Factory', 'network' => 'Network', 'campus' => 'Campus', 'market' => 'Market', 'enquiry' => 'Enquiry', 'discuss' => 'Discussion', 'proposal' => 'Proposal', 'onboard' => 'Onboarding'];

    public const FORMS = ['collection' => 'Food waste collection form', 'industrial' => 'Industrial partnership form', 'contact' => 'General contact form'];

    /** Fields every section has (look and position). */
    public static function common(): array
    {
        return [
            'bg'            => ['type' => 'select', 'label' => 'Background', 'options' => ['white' => 'White', 'natural' => 'Light green', 'forest' => 'Forest green (white text)'], 'default' => 'white'],
            'spacing'       => ['type' => 'select', 'label' => 'Vertical spacing', 'options' => ['normal' => 'Normal', 'compact' => 'Compact', 'none' => 'No top padding'], 'default' => 'normal'],
            'anchor'        => ['type' => 'anchor', 'label' => 'Anchor ID (for #links)', 'help' => 'Letters, numbers and dashes, e.g. request'],
            'bg_color'      => ['type' => 'color', 'label' => 'Custom background colour'],
            'text_color'    => ['type' => 'color', 'label' => 'Custom text colour'],
            'heading_color' => ['type' => 'color', 'label' => 'Custom heading colour'],
        ];
    }

    /** type => [label, description, fields] */
    public static function types(): array
    {
        $heading = [
            'eyebrow' => ['type' => 'text', 'label' => 'Small label above heading'],
            'title'   => ['type' => 'text', 'label' => 'Heading (H2)'],
            'intro'   => ['type' => 'textarea', 'label' => 'Intro text'],
        ];
        $item = [
            'icon'      => ['type' => 'select', 'label' => 'Icon', 'options' => self::ICONS],
            'motif'     => ['type' => 'select', 'label' => 'Animated icon', 'options' => self::MOTIFS],
            'title'     => ['type' => 'text', 'label' => 'Title'],
            'text'      => ['type' => 'textarea', 'label' => 'Text'],
            'link'      => ['type' => 'url', 'label' => 'Link (optional)'],
            'link_text' => ['type' => 'text', 'label' => 'Link text'],
            'image'     => ['type' => 'image', 'label' => 'Photo (service cards only, replaces the icon)'],
            'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)'],
        ];
        $button = [
            'btn_label' => ['type' => 'text', 'label' => 'Button text'],
            'btn_link'  => ['type' => 'url', 'label' => 'Button link'],
        ];

        return [
            'slider' => ['label' => 'Image slider', 'description' => 'Full-width slides with photo, heading, text and buttons. On the home page the first slide holds the main heading (H1).', 'fields' => [
                'seconds'  => ['type' => 'select', 'label' => 'Change slide every', 'options' => ['5' => '5 seconds', '7' => '7 seconds', '10' => '10 seconds', '0' => 'Only when clicked'], 'default' => '7'],
                'whatsapp' => ['type' => 'toggle', 'label' => 'Show WhatsApp button', 'default' => '1'],
                'items'    => ['type' => 'items', 'label' => 'Slides', 'fields' => [
                    'image'      => ['type' => 'image', 'label' => 'Photo'],
                    'image_alt'  => ['type' => 'text', 'label' => 'Photo description (alt text)'],
                    'eyebrow'    => ['type' => 'text', 'label' => 'Small label above heading'],
                    'title'      => ['type' => 'text', 'label' => 'Heading'],
                    'text'       => ['type' => 'textarea', 'label' => 'Description'],
                    'btn1_label' => ['type' => 'text', 'label' => 'Button 1 text'],
                    'btn1_link'  => ['type' => 'url', 'label' => 'Button 1 link'],
                    'btn2_label' => ['type' => 'text', 'label' => 'Button 2 text'],
                    'btn2_link'  => ['type' => 'url', 'label' => 'Button 2 link'],
                ]],
            ]],
            'hero' => ['label' => 'Hero banner', 'description' => 'Big page header with H1, text, buttons and image.', 'fields' => [
                'variant'    => ['type' => 'select', 'label' => 'Style', 'options' => ['inner' => 'Page header with breadcrumb', 'home' => 'Large home banner'], 'default' => 'inner'],
                'eyebrow'    => ['type' => 'text', 'label' => 'Small label above heading'],
                'title'      => ['type' => 'text', 'label' => 'Main heading (H1)'],
                'text'       => ['type' => 'textarea', 'label' => 'Intro text'],
                'image'      => ['type' => 'image', 'label' => 'Image'],
                'image_alt'  => ['type' => 'text', 'label' => 'Image description (alt text)'],
                'scene'      => ['type' => 'select', 'label' => 'Animated illustration', 'options' => self::SCENES],
                'btn1_label' => ['type' => 'text', 'label' => 'Button 1 text'],
                'btn1_link'  => ['type' => 'url', 'label' => 'Button 1 link'],
                'btn2_label' => ['type' => 'text', 'label' => 'Button 2 text'],
                'btn2_link'  => ['type' => 'url', 'label' => 'Button 2 link'],
                'whatsapp'   => ['type' => 'toggle', 'label' => 'Show WhatsApp button', 'default' => '0'],
                'points'     => ['type' => 'lines', 'label' => 'Tick points (one per line)'],
                'flow_card'  => ['type' => 'toggle', 'label' => 'Show “Collect → Biogas → Soil” card (home style)', 'default' => '0'],
            ]],
            'stats' => ['label' => 'Key figures', 'description' => 'Counting numbers. Use only confirmed figures.', 'fields' => [
                'items' => ['type' => 'items', 'label' => 'Figures', 'fields' => [
                    'value' => ['type' => 'text', 'label' => 'Number (e.g. 500+)'],
                    'label' => ['type' => 'text', 'label' => 'Label'],
                ]],
            ]],
            'cards' => ['label' => 'Cards / tiles / steps', 'description' => 'Heading with a grid of cards, tiles or process steps.', 'fields' => $heading + [
                'center'     => ['type' => 'toggle', 'label' => 'Centre the heading', 'default' => '0'],
                'style'      => ['type' => 'select', 'label' => 'Card style', 'options' => ['service' => 'Service cards', 'tile' => 'Tiles', 'flow' => 'Process steps'], 'default' => 'service'],
                'columns'    => ['type' => 'select', 'label' => 'Cards per row (desktop)', 'options' => ['2' => '2', '3' => '3', '4' => '4'], 'default' => '3'],
                'flow_nodes' => ['type' => 'lines', 'label' => 'Animated process line (one “icon|Label” per line, optional)', 'help' => 'Example: truck|Collection'],
                'items'      => ['type' => 'items', 'label' => 'Cards', 'fields' => $item],
                'note'       => ['type' => 'textarea', 'label' => 'Note box below the cards'],
            ]],
            'split' => ['label' => 'Text with image / form', 'description' => 'Two columns: text, list or steps beside an image, illustration, form or tiles.', 'fields' => $heading + [
                'body'       => ['type' => 'html', 'label' => 'Body text'],
                'bullets'    => ['type' => 'lines', 'label' => 'Tick list (one per line)'],
                'list_style' => ['type' => 'select', 'label' => 'Items shown in the text column as', 'options' => ['none' => 'Do not show items here', 'steps' => 'Numbered steps', 'motif_list' => 'Short list with animated icons', 'link_tiles' => 'Link tiles'], 'default' => 'none'],
                'items'      => ['type' => 'items', 'label' => 'Items (steps, list or tiles)', 'fields' => $item],
                'note'       => ['type' => 'textarea', 'label' => 'Note box'],
            ] + $button + [
                'btn_style'  => ['type' => 'select', 'label' => 'Button style', 'options' => ['primary' => 'Solid', 'outline' => 'Outline'], 'default' => 'primary'],
                'text_scene' => ['type' => 'select', 'label' => 'Illustration under the text', 'options' => self::SCENES],
                'aside'      => ['type' => 'select', 'label' => 'Other column shows', 'options' => ['image' => 'Image', 'scene' => 'Animated illustration', 'form' => 'Enquiry form', 'tiles' => 'Items as tiles', 'none' => 'Nothing (full-width text)'], 'default' => 'image'],
                'side'       => ['type' => 'select', 'label' => 'Other column position', 'options' => ['right' => 'Right', 'left' => 'Left'], 'default' => 'right'],
                'width'      => ['type' => 'select', 'label' => 'Other column width', 'options' => ['5' => 'Narrow', '6' => 'Half', '7' => 'Wide'], 'default' => '6'],
                'image'      => ['type' => 'image', 'label' => 'Image'],
                'image_alt'  => ['type' => 'text', 'label' => 'Image description (alt text)'],
                'scene'      => ['type' => 'select', 'label' => 'Animated illustration', 'options' => self::SCENES],
                'form'       => ['type' => 'select', 'label' => 'Form', 'options' => self::FORMS, 'default' => 'collection'],
                'form_title' => ['type' => 'text', 'label' => 'Form heading'],
                'form_intro' => ['type' => 'textarea', 'label' => 'Form intro'],
            ]],
            'columns' => ['label' => 'Text columns', 'description' => 'Two or three short blocks of text side by side.', 'fields' => [
                'items' => ['type' => 'items', 'label' => 'Columns', 'fields' => [
                    'eyebrow'   => ['type' => 'text', 'label' => 'Small label'],
                    'title'     => ['type' => 'text', 'label' => 'Heading'],
                    'text'      => ['type' => 'textarea', 'label' => 'Text'],
                    'link'      => ['type' => 'url', 'label' => 'Link'],
                    'link_text' => ['type' => 'text', 'label' => 'Link text'],
                ]],
            ]],
            'contact_cards' => ['label' => 'Contact details', 'description' => 'Phone, WhatsApp, email and address from Settings.', 'fields' => []],
            'faq' => ['label' => 'FAQ', 'description' => 'Questions and answers (accordion).', 'fields' => $heading + [
                'items' => ['type' => 'items', 'label' => 'Questions', 'fields' => [
                    'q' => ['type' => 'text', 'label' => 'Question'],
                    'a' => ['type' => 'textarea', 'label' => 'Answer'],
                ]],
            ]],
            'gallery' => ['label' => 'Image gallery', 'description' => 'Grid of images with captions, category buttons and a larger preview on click.', 'fields' => $heading + [
                'columns' => ['type' => 'select', 'label' => 'Images per row', 'options' => ['2' => '2', '3' => '3', '4' => '4'], 'default' => '3'],
                'items'   => ['type' => 'items', 'label' => 'Images', 'fields' => [
                    'image'       => ['type' => 'image', 'label' => 'Image'],
                    'alt'         => ['type' => 'text', 'label' => 'Description (alt text)'],
                    'caption'     => ['type' => 'text', 'label' => 'Caption'],
                    'category'    => ['type' => 'text', 'label' => 'Category (used for the filter buttons)'],
                    'credit'      => ['type' => 'text', 'label' => 'Photo credit'],
                    'credit_link' => ['type' => 'url', 'label' => 'Photo credit link'],
                ]],
                'note'    => ['type' => 'textarea', 'label' => 'Note box below the images'],
            ] + $button],
            'social' => ['label' => 'Social connect', 'description' => 'Follow-us links to your social pages and WhatsApp, taken from Settings > Contact & social.', 'fields' => $heading + [
                'center'   => ['type' => 'toggle', 'label' => 'Centre the heading', 'default' => '1'],
                'style'    => ['type' => 'select', 'label' => 'Style', 'options' => ['cards' => 'Cards with names', 'icons' => 'Round icons only'], 'default' => 'cards'],
                'whatsapp' => ['type' => 'toggle', 'label' => 'Include WhatsApp', 'default' => '1'],
            ]],
            'testimonials' => ['label' => 'Testimonials', 'description' => 'Quotes from real customers. Add only genuine quotes you have permission to publish; the section stays hidden until it has one.', 'fields' => $heading + [
                'center' => ['type' => 'toggle', 'label' => 'Centre the heading', 'default' => '1'],
                'items'  => ['type' => 'items', 'label' => 'Testimonials', 'fields' => [
                    'quote'        => ['type' => 'textarea', 'label' => 'Quote (their exact words)'],
                    'name'         => ['type' => 'text', 'label' => 'Name'],
                    'role'         => ['type' => 'text', 'label' => 'Role (e.g. Kitchen manager)'],
                    'organization' => ['type' => 'text', 'label' => 'Organisation'],
                    'photo'        => ['type' => 'image', 'label' => 'Photo or logo (optional)'],
                ]],
            ]],
            'logos' => ['label' => 'Logo strip', 'description' => 'Logos of clients, partners or memberships. Add only organisations you really work with.', 'fields' => $heading + [
                'center' => ['type' => 'toggle', 'label' => 'Centre the heading', 'default' => '1'],
                'items'  => ['type' => 'items', 'label' => 'Logos', 'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Logo'],
                    'name'  => ['type' => 'text', 'label' => 'Organisation name (alt text)'],
                    'link'  => ['type' => 'url', 'label' => 'Link (optional)'],
                ]],
            ]],
            'rich_text' => ['label' => 'Free text', 'description' => 'Heading and formatted text.', 'fields' => [
                'eyebrow' => ['type' => 'text', 'label' => 'Small label above heading'],
                'title'   => ['type' => 'text', 'label' => 'Heading (H2)'],
                'body'    => ['type' => 'html', 'label' => 'Text'],
            ]],
            'cta' => ['label' => 'Call to action band', 'description' => 'Dark band with a heading and buttons.', 'fields' => [
                'eyebrow'  => ['type' => 'text', 'label' => 'Small label', 'default' => 'Get started'],
                'title'    => ['type' => 'text', 'label' => 'Heading'],
                'text'     => ['type' => 'textarea', 'label' => 'Text'],
            ] + $button + [
                'whatsapp' => ['type' => 'toggle', 'label' => 'Show WhatsApp button', 'default' => '1'],
            ]],
        ];
    }

    /** A blank section of a type with default values. */
    public static function blank(string $type): array
    {
        $out = ['type' => $type, 'visible' => '1'];
        foreach (self::fieldsOf($type) as $key => $def) {
            $out[$key] = $def['default'] ?? (in_array($def['type'], ['items', 'lines'], true) ? [] : '');
        }

        return $out;
    }

    public static function fieldsOf(string $type): array
    {
        return (self::types()[$type]['fields'] ?? []) + self::common();
    }

    /** Clean a posted list of sections (keys are row ids, in display order). */
    public static function normalize($posted): array
    {
        $out = [];
        foreach (is_array($posted) ? $posted : [] as $row) {
            $type = is_array($row) ? (string) ($row['type'] ?? '') : '';
            if (! isset(self::types()[$type])) {
                continue;
            }
            $s = ['type' => $type, 'visible' => empty($row['visible']) ? '0' : '1'];
            foreach (self::fieldsOf($type) as $key => $def) {
                $s[$key] = self::clean($def, $row[$key] ?? null);
            }
            $out[] = $s;
        }

        return $out;
    }

    /** Clean one value for its field definition. */
    public static function clean(array $def, $value)
    {
        $str = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';

        switch ($def['type']) {
            case 'textarea':
                return mb_substr($str, 0, 5000);
            case 'html':
                return HtmlSanitizer::clean(self::textToHtml(mb_substr($str, 0, 50000)));
            case 'url':
                return self::url($str);
            case 'image':
                return self::image($str);
            case 'anchor':
                return substr(preg_replace('/[^a-z0-9-]/i', '', $str), 0, 60);
            case 'select':
                $opts = $def['options'] ?? [];

                return array_key_exists($str, $opts) ? $str : (string) ($def['default'] ?? array_key_first($opts));
            case 'toggle':
                return $str === '1' ? '1' : '0';
            case 'color':
                return self::color($str);
            case 'lines':
                return array_values(array_filter(array_map(static fn ($l) => mb_substr(trim(strip_tags($l)), 0, 300), explode("\n", $str)), 'strlen'));
            case 'items':
                $rows = [];
                foreach (is_array($value) ? $value : [] as $r) {
                    if (! is_array($r)) {
                        continue;
                    }
                    $item = [];
                    foreach ($def['fields'] as $k => $sd) {
                        $item[$k] = self::clean($sd, $r[$k] ?? null);
                    }
                    if (implode('', array_map('strval', $item)) !== '') {
                        $rows[] = $item;
                    }
                }

                return array_slice($rows, 0, 60);
            default: // text
                return mb_substr(strip_tags($str), 0, 500);
        }
    }

    /**
     * Admin text → HTML: blank lines become paragraphs and single newlines <br>, while
     * block HTML (lists, tables, headings) is left alone. Inverse of htmlToText().
     */
    public static function textToHtml(string $v): string
    {
        if ($v === '') {
            return '';
        }
        $out = [];
        foreach (preg_split('/\n\s*\n/', $v) as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }
            $out[] = preg_match('#^<(p|ul|ol|h[2-4]|blockquote|table|hr)\b#i', $block) ? $block : '<p>' . nl2br($block, false) . '</p>';
        }

        return implode("\n", $out);
    }

    /** Stored HTML shown in the admin textarea: simple paragraphs become plain text blocks. */
    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<br\s*/?>\n?#i', "\n", $html);

        return trim(preg_replace(['#<p>#i', '#</p>\s*#i'], ['', "\n\n"], $html));
    }

    /** Internal path, #anchor, https/http, mailto or tel link; anything else (javascript: etc.) is dropped. */
    public static function url(string $v): string
    {
        $v = mb_substr(trim($v), 0, 500);
        if ($v === '' || preg_match('#^(https?://[^\s<>"]+|mailto:[^\s<>"]+|tel:[+\d\s()-]+|\#[\w-]*)$#i', $v)) {
            return $v;
        }

        return preg_match('#^/?[\w\-./]*(\?[\w=&%.\-]*)?(\#[\w-]*)?$#', $v) && ! str_contains($v, '..') ? ltrim($v, '/') : '';
    }

    /** Image path under public/ (media library or bundled assets). */
    public static function image(string $v): string
    {
        $v = ltrim(trim($v), '/');

        return preg_match('#^[\w\-./]+\.(jpe?g|png|webp|gif)$#i', $v) && ! str_contains($v, '..') ? $v : '';
    }

    public static function color(string $v): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtolower($v) : '';
    }

    /** Decode a page's stored sections. */
    public static function decode(?string $json): array
    {
        $data = json_decode((string) $json, true);

        return is_array($data) ? $data : [];
    }

    /** Images the admin can choose: media library + bundled photos. path => label */
    public static function imageChoices(): array
    {
        $out = [];
        foreach ((new \App\Models\MediaModel())->select('path, original_name, alt_text')->orderBy('id', 'DESC')->findAll(500) as $m) {
            $out[$m['path']] = 'Media: ' . ($m['alt_text'] ?: $m['original_name']);
        }
        foreach (glob(FCPATH . 'assets/images/photos/*.jpg') ?: [] as $f) {
            $out['assets/images/photos/' . basename($f)] = 'Photo: ' . basename($f);
        }

        return $out;
    }

    /** Render a page's visible sections. */
    public static function render(array $sections, array $page): string
    {
        $html = '';
        foreach (array_values($sections) as $i => $s) {
            if (($s['visible'] ?? '1') !== '1' || ! isset(self::types()[$s['type'] ?? ''])) {
                continue;
            }
            $s += self::blank($s['type']);
            $html .= component('sections/' . $s['type'], ['s' => $s, 'page' => $page, 'attrs' => self::attrs($s)]);
        }

        return $html;
    }

    /** id/class/style attributes for a section's outer element. $base replaces the standard section classes (hero, cta). */
    public static function attrs(array $s, ?string $base = null): string
    {
        $class = [$base ?? 'section', 'sec-' . $s['type']];
        if ($base === null) {
            $class[] = ['natural' => 'section-natural', 'forest' => 'section-forest on-dark'][$s['bg']] ?? '';
            $class[] = ['compact' => 'section-compact', 'none' => 'pt-0'][$s['spacing']] ?? '';
        }
        $style   = [];
        foreach (['bg_color' => 'bg', 'text_color' => 'text', 'heading_color' => 'heading'] as $k => $name) {
            if (self::color((string) ($s[$k] ?? '')) !== '') {
                $style[] = '--sec-' . $name . ':' . $s[$k];
                $class[] = 'sec-has-' . $name;
            }
        }
        $id = ($s['anchor'] ?? '') !== '' ? ' id="' . esc($s['anchor'], 'attr') . '"' : '';

        return $id . ' class="' . esc(implode(' ', array_filter($class)), 'attr') . '"' . ($style ? ' style="' . esc(implode(';', $style), 'attr') . '"' : '');
    }
}
