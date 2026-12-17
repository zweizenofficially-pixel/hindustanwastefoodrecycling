<?php

namespace App\Controllers\Admin;

use App\Libraries\Menus as MenuLib;
use App\Libraries\Sections;

/** Header menu, header button, logo, top bar and footer link columns. */
class Menus extends AdminController
{
    public function index()
    {
        helper('builder');
        $values = [];
        foreach (array_keys(MenuLib::fields()) as $key) {
            $values[$key] = MenuLib::get($key);
        }

        return $this->render('menus/index', ['values' => $values, 'ctx' => ['images' => Sections::imageChoices()]], 'Menus and header');
    }

    public function update()
    {
        $values = [];
        foreach (MenuLib::fields() as $key => $def) {
            $values[$key] = MenuLib::encode($def, $this->request->getPost($key));
        }
        $changed = $this->saveSettings('menus', $values);
        if ($changed) {
            self::log('menus_update', 'Changed: ' . implode(', ', $changed), 'settings');
        }

        return redirect()->to(site_url('admin/menus'))->with('success', $changed ? 'Menus saved. Changes are live on the website.' : 'No changes to save.');
    }
}
