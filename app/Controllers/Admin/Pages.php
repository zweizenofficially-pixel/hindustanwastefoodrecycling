<?php

namespace App\Controllers\Admin;

use App\Models\MediaModel;
use App\Models\PageModel;

/**
 * Website pages: heading, intro text, SEO metadata, share image and status.
 * Page layouts and section copy live in the page templates; the intro text replaces the hero paragraph.
 */
class Pages extends AdminController
{
    /** These pages must stay published (the home page and the main service pages). */
    private const ALWAYS_PUBLISHED = ['home'];

    public function index()
    {
        return $this->render('pages/index', ['pages' => (new PageModel())->orderBy('sort_order')->orderBy('id')->findAll()], 'Pages');
    }

    public function edit(int $id)
    {
        $page = (new PageModel())->find($id) ?? throw $this->notFound();

        return $this->render('pages/edit', ['page' => $page, 'media' => $this->images()], 'Edit page: ' . $page['title']);
    }

    public function update(int $id)
    {
        $model = new PageModel();
        $page  = $model->find($id) ?? throw $this->notFound();
        $data  = [
            'title'            => trim((string) $this->request->getPost('title')),
            'h1'               => trim((string) $this->request->getPost('h1')) ?: null,
            'content'          => trim((string) $this->request->getPost('content')) ?: null,
            'meta_title'       => trim((string) $this->request->getPost('meta_title')) ?: null,
            'meta_description' => trim((string) $this->request->getPost('meta_description')) ?: null,
            'og_image_id'      => (int) $this->request->getPost('og_image_id') ?: null,
            'status'           => (string) $this->request->getPost('status'),
            'updated_by'       => $this->adminId(),
        ];
        if (in_array($page['slug'], self::ALWAYS_PUBLISHED, true)) {
            $data['status'] = 'published';
        }

        $errors = [];
        foreach (['h1' => 190, 'meta_title' => 190, 'meta_description' => 320, 'content' => 600] as $field => $max) {
            if (mb_strlen((string) $data[$field]) > $max) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be at most {$max} characters.";
            }
        }
        if ($data['og_image_id'] && ! (new MediaModel())->find($data['og_image_id'])) {
            $errors[] = 'Choose an image from the media library.';
        }
        if ($errors || ! $model->update($id, $data)) {
            return $this->invalid($errors ?: $model->errors());
        }
        self::log('page_update', 'Updated page "' . $data['title'] . '"', 'page', $id);

        return redirect()->to(site_url('admin/pages'))->with('success', 'Page "' . $data['title'] . '" saved.');
    }

    /** id => label for image pickers. */
    protected function images(): array
    {
        $out = [];
        foreach ((new MediaModel())->select('id, original_name, alt_text')->orderBy('id', 'DESC')->findAll(300) as $m) {
            $out[$m['id']] = $m['alt_text'] ?: $m['original_name'];
        }

        return $out;
    }
}
