<?php

namespace App\Controllers;

use App\Models\ClickEventModel;

/** POST track/click: counts WhatsApp, phone and email link clicks (type and page path only, no personal data). */
class Track extends BaseController
{
    public function click()
    {
        $type = (string) $this->request->getPost('type');
        $page = (string) parse_url((string) $this->request->getPost('page'), PHP_URL_PATH);

        if (in_array($type, ['whatsapp', 'phone', 'email'], true)) {
            (new ClickEventModel())->insert(['type' => $type, 'page' => mb_substr($page, 0, 190) ?: null, 'created_at' => date('Y-m-d H:i:s')]);
        }

        return $this->response->setStatusCode(204);
    }
}
