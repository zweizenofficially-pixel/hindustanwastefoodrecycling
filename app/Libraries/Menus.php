<?php

namespace App\Libraries;

/** Header and footer menus and header options (Admin > Menus & header), stored in website_settings. */
class Menus
{
    public const LINK_FIELDS = [
        'label'   => ['type' => 'text', 'label' => 'Text'],
        'link'    => ['type' => 'url', 'label' => 'Link'],
        'new_tab' => ['type' => 'toggle', 'label' => 'Open in new tab'],
    ];

    /** key => field definition with the launch value as default. */
    public static function fields(): array
    {
        $links = static fn (string $label, array $rows) => ['type' => 'items', 'label' => $label, 'fields' => self::LINK_FIELDS, 'default' => array_map(static fn ($r) => ['label' => $r[0], 'link' => $r[1], 'new_tab' => '0'], $rows)];

        return [
            'menu_header'          => $links('Header menu links', [['About', 'about-us'], ['Collection', 'food-waste-collection'], ['Biogas', 'food-waste-to-biogas'], ['Agriculture', 'organic-fertilizer-agriculture'], ['Partnerships', 'industrial-commercial-partnerships'], ['Gallery', 'gallery'], ['Knowledge Centre', 'knowledge-centre'], ['Contact', 'contact-us']]),
            'header_cta_label'     => ['type' => 'text', 'label' => 'Header button text', 'default' => 'Request Collection', 'help' => 'Leave empty to hide the button.'],
            'header_cta_link'      => ['type' => 'url', 'label' => 'Header button link', 'default' => 'food-waste-collection#request'],
            'header_logo'          => ['type' => 'image', 'label' => 'Logo (leave empty for the standard logo)', 'default' => ''],
            'header_logo_height'   => ['type' => 'select', 'label' => 'Logo height', 'options' => ['' => 'Default', '40' => '40 px', '48' => '48 px', '56' => '56 px', '64' => '64 px', '72' => '72 px', '80' => '80 px'], 'default' => ''],
            'topbar_show'          => ['type' => 'toggle', 'label' => 'Show the top bar above the header', 'default' => '1'],
            'topbar_text'          => ['type' => 'text', 'label' => 'Top bar text', 'default' => 'Food waste collection and recycling for businesses in {service_areas}'],
            'footer_col1_title'    => ['type' => 'text', 'label' => 'Footer column 1 heading', 'default' => 'Services'],
            'menu_footer_1'        => $links('Footer column 1 links', [['Food Waste Collection', 'food-waste-collection'], ['Food Waste to Biogas', 'food-waste-to-biogas'], ['Organic Fertilizer', 'organic-fertilizer-agriculture'], ['Partnerships', 'industrial-commercial-partnerships']]),
            'footer_col2_title'    => ['type' => 'text', 'label' => 'Footer column 2 heading', 'default' => 'Company'],
            'menu_footer_2'        => $links('Footer column 2 links', [['About Us', 'about-us'], ['Gallery & photo credits', 'gallery'], ['Knowledge Centre', 'knowledge-centre'], ['Contact Us', 'contact-us']]),
            'footer_bottom_text'   => ['type' => 'text', 'label' => 'Footer bottom line (right side)', 'default' => 'Pan-India service subject to operational availability'],
        ];
    }

    /** Current value of a menu setting (decoded lists), falling back to the launch default. */
    public static function get(string $key)
    {
        $def = self::fields()[$key];
        $raw = service('settings')->all()[$key] ?? null; // not setting(): an empty value is a choice here (e.g. no header button)
        if ($def['type'] === 'items') {
            $rows = json_decode((string) $raw, true);

            return is_array($rows) ? $rows : $def['default'];
        }

        return $raw === null ? $def['default'] : (string) $raw;
    }

    /** Value to store for a posted field. */
    public static function encode(array $def, $posted): string
    {
        $v = Sections::clean($def, $posted);

        return is_array($v) ? json_encode(array_values($v), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $v;
    }
}
