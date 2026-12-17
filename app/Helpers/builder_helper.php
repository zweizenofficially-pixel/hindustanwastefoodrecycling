<?php

/**
 * Admin form fields for the page builder, theme and menu screens (load with helper('builder')).
 * Every control is generated from a field definition (see App\Libraries\Sections).
 */

use App\Libraries\Sections;

if (! function_exists('bf_field')) {
    /** One labelled control. $name is the full input name, e.g. sections[abc][title]. */
    function bf_field(string $key, array $def, string $name, $value, array $ctx = []): string
    {
        $id    = 'f' . substr(md5($name), 0, 10);
        $label = '<label class="form-label small fw-semibold" for="' . $id . '">' . esc($def['label']) . '</label>';
        $help  = empty($def['help']) ? '' : '<div class="form-text">' . esc($def['help']) . '</div>';
        $attr  = 'class="form-control form-control-sm" id="' . $id . '" name="' . esc($name, 'attr') . '"';
        $wide  = in_array($def['type'], ['textarea', 'html', 'lines', 'items'], true) || in_array($key, ['title'], true);
        $col   = $def['col'] ?? ($wide ? 'col-12' : 'col-md-6 col-xl-4');

        switch ($def['type']) {
            case 'textarea':
                $control = '<textarea ' . $attr . ' rows="3">' . esc((string) $value) . '</textarea>';
                break;
            case 'html':
                $control = '<textarea ' . $attr . ' rows="6">' . esc(Sections::htmlToText((string) $value)) . '</textarea>';
                $help    = '<div class="form-text">Leave an empty line between paragraphs. Simple HTML such as &lt;strong&gt;, &lt;a href&gt; and lists also works.</div>';
                break;
            case 'lines':
                $control = '<textarea ' . $attr . ' rows="4">' . esc(implode("\n", (array) $value)) . '</textarea>';
                break;
            case 'select':
                $control = '<select class="form-select form-select-sm" id="' . $id . '" name="' . esc($name, 'attr') . '">';
                foreach ($def['options'] as $k => $l) {
                    $control .= '<option value="' . esc((string) $k, 'attr') . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . esc($l) . '</option>';
                }
                $control .= '</select>';
                break;
            case 'toggle':
                return '<div class="' . $col . '"><input type="hidden" name="' . esc($name, 'attr') . '" value="0"><div class="form-check form-switch mt-md-4"><input class="form-check-input" type="checkbox" role="switch" id="' . $id . '" name="' . esc($name, 'attr') . '" value="1"' . ((string) $value === '1' ? ' checked' : '') . '><label class="form-check-label small" for="' . $id . '">' . esc($def['label']) . '</label></div></div>';
            case 'color':
                $control = '<div class="input-group input-group-sm color-field"><input type="color" class="form-control form-control-color" value="' . esc($value ?: '#ffffff', 'attr') . '" aria-label="Pick colour" data-color-pick><input type="text" ' . $attr . ' value="' . esc((string) $value, 'attr') . '" placeholder="Default" pattern="#[0-9a-fA-F]{6}" data-color-text><button class="btn btn-outline-secondary" type="button" data-color-clear title="Use default">×</button></div>';
                break;
            case 'image':
                $choices = $ctx['images'] ?? [];
                if ($value !== '' && ! isset($choices[$value])) {
                    $choices = [$value => $value] + $choices;
                }
                $control = '<div class="d-flex gap-2 align-items-start image-field"><img class="image-field-preview' . ($value === '' ? ' d-none' : '') . '" src="' . ($value === '' ? '' : esc(base_url($value), 'attr')) . '" alt="" data-image-preview><div class="flex-grow-1"><select class="form-select form-select-sm" id="' . $id . '" name="' . esc($name, 'attr') . '" data-image-select data-base="' . esc(base_url(), 'attr') . '"><option value="">No image</option>';
                foreach ($choices as $path => $l) {
                    $control .= '<option value="' . esc($path, 'attr') . '"' . ($path === $value ? ' selected' : '') . '>' . esc($l) . '</option>';
                }
                $control .= '</select><label class="btn btn-sm btn-outline-secondary mt-1 mb-0">Upload new image<input type="file" class="d-none" accept="image/jpeg,image/png,image/webp" data-image-upload="' . esc(site_url('admin/media'), 'attr') . '"></label><span class="small text-danger ms-2" data-upload-msg></span></div></div>';
                break;
            case 'items':
                return '<div class="col-12">' . bf_items($def, $name, (array) $value, $ctx) . '</div>';
            case 'url':
                $control = '<input type="text" ' . $attr . ' value="' . esc((string) $value, 'attr') . '" list="page-links" placeholder="page-slug, #anchor or https://…">';
                break;
            default:
                $control = '<input type="text" ' . $attr . ' value="' . esc((string) $value, 'attr') . '">';
        }

        return '<div class="' . $col . '">' . $label . $control . $help . '</div>';
    }
}

if (! function_exists('bf_items')) {
    /** Repeater: rows that can be added, moved and removed. New rows come from the <template>. */
    function bf_items(array $def, string $name, array $rows, array $ctx = []): string
    {
        $row = static function (string $rid, array $v) use ($def, $name, $ctx): string {
            $html = '<div class="item-row" data-row><div class="item-tools"><span class="small text-muted item-label">' . esc($v['title'] ?? $v['label'] ?? $v['q'] ?? $v['caption'] ?? '') . '</span>'
                . '<span class="btn-group btn-group-sm"><button type="button" class="btn btn-outline-secondary" data-move="up" title="Move up">↑</button><button type="button" class="btn btn-outline-secondary" data-move="down" title="Move down">↓</button><button type="button" class="btn btn-outline-danger" data-remove title="Remove">Remove</button></span></div><div class="row g-2">';
            foreach ($def['fields'] as $k => $sd) {
                $html .= bf_field($k, $sd + ['col' => in_array($sd['type'], ['textarea'], true) ? 'col-12' : 'col-md-6 col-xl-4'], $name . '[' . $rid . '][' . $k . ']', $v[$k] ?? ($sd['type'] === 'lines' ? [] : ''), $ctx);
            }

            return $html . '</div></div>';
        };

        $out = '<fieldset class="items-box"><legend class="small fw-semibold">' . esc($def['label']) . '</legend><div data-items>';
        foreach (array_values($rows) as $i => $v) {
            $out .= $row('r' . $i, (array) $v);
        }
        $out .= '</div><template data-item-tpl>' . $row('__I__', []) . '</template>';

        return $out . '<button type="button" class="btn btn-sm btn-outline-primary mt-2" data-add-item>+ Add ' . esc(strtolower(rtrim($def['label'], 's'))) . '</button></fieldset>';
    }
}

if (! function_exists('bf_section')) {
    /** One section card in the page builder. */
    function bf_section(string $uid, array $s, array $ctx = []): string
    {
        $type  = $s['type'];
        $info  = Sections::types()[$type];
        $s    += Sections::blank($type);
        $base  = 'sections[' . $uid . ']';
        $title = $s['title'] ?? '';
        // Tools sit outside <details>: a closed details element does not render its content.
        $out   = '<div class="sec-card' . ($s['visible'] === '1' ? '' : ' is-hidden') . '" data-row>'
            . '<span class="sec-tools"><span class="form-check form-switch m-0"><input type="hidden" name="' . $base . '[visible]" value="0"><input class="form-check-input" type="checkbox" role="switch" name="' . $base . '[visible]" value="1" title="Show on the website" data-visible' . ($s['visible'] === '1' ? ' checked' : '') . '></span>'
            . '<span class="btn-group btn-group-sm"><button type="button" class="btn btn-outline-secondary" data-move="up" title="Move up">↑</button><button type="button" class="btn btn-outline-secondary" data-move="down" title="Move down">↓</button><button type="button" class="btn btn-outline-secondary" data-duplicate title="Duplicate">Copy</button><button type="button" class="btn btn-outline-danger" data-remove title="Delete section">Delete</button></span></span>'
            . '<details class="sec-details"' . ($ctx['open'] ?? false ? ' open' : '') . '><summary><span class="sec-type">' . esc($info['label']) . '</span><span class="sec-title">' . esc($title) . '</span></summary>'
            . '<div class="sec-body-admin"><input type="hidden" name="' . $base . '[type]" value="' . esc($type, 'attr') . '"><p class="small text-muted mb-3">' . esc($info['description']) . '</p><div class="row g-3">';
        foreach ($info['fields'] as $k => $def) {
            $out .= bf_field($k, $def, $base . '[' . $k . ']', $s[$k], $ctx);
        }
        $out .= '</div><details class="mt-3 design-box"><summary class="small fw-semibold">Section design (background, colours, spacing, anchor)</summary><div class="row g-3 mt-1">';
        foreach (Sections::common() as $k => $def) {
            $out .= bf_field($k, $def, $base . '[' . $k . ']', $s[$k], $ctx);
        }

        return $out . '</div></details></div></details></div>';
    }
}
