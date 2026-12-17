<?php

namespace App\Controllers\Admin;

use App\Libraries\Theme as ThemeLib;
use App\Models\SettingModel;

/** Site-wide fonts and colours (body, h1-h6, menu, header, footer, buttons). */
class Theme extends AdminController
{
    public function index()
    {
        helper('builder');

        return $this->render('theme/index', ['values' => array_column((new SettingModel())->like('key', 'theme_', 'after')->findAll(), 'value', 'key')], 'Theme: fonts and colours');
    }

    public function update()
    {
        if ($this->request->getPost('reset') === '1') {
            (new SettingModel())->like('key', 'theme_', 'after')->delete();
            service('settings')->flush();
            self::log('theme_reset', 'Reset the theme to the default design', 'settings');

            return redirect()->to(site_url('admin/theme'))->with('success', 'Theme reset to the default design.');
        }

        $values = [];
        $errors = [];
        foreach (ThemeLib::keys() as $key => $type) {
            $clean = ThemeLib::clean($type, (string) $this->request->getPost($key));
            if ($clean === null) {
                $hint     = ['size' => 'use a size like 18px or 1.2rem.', 'color' => 'use a colour like #14532d.'][$type] ?? 'choose a valid option.';
                $errors[] = 'Check “' . str_replace(['theme_c_', 'theme_', '_'], ['', '', ' '], $key) . '”: ' . $hint;
                continue;
            }
            $values[$key] = $clean;
        }
        if ($errors) {
            return $this->invalid($errors);
        }
        $changed = $this->saveSettings('theme', $values);
        if ($changed) {
            self::log('theme_update', 'Changed: ' . implode(', ', $changed), 'settings');
        }

        return redirect()->to(site_url('admin/theme'))->with('success', $changed ? 'Theme saved. Changes are live on the website.' : 'No changes to save.');
    }
}
