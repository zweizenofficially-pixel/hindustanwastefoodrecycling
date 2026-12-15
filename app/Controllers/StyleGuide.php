<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

/** Design-system reference page. Not available in production. */
class StyleGuide extends BaseController
{
    public function index(): string
    {
        if (ENVIRONMENT === 'production') {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('pages/style_guide', [
            'seo' => ['title' => 'Style Guide | Hindustan Waste Food Recycling', 'robots' => 'noindex, nofollow'],
        ]);
    }
}
