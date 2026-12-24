<?php

namespace App\Controllers\Admin;

use App\Controllers\Pages as PublicPages;
use App\Libraries\Sections;
use App\Libraries\Theme;
use App\Models\MediaModel;
use App\Models\PageModel;

/**
 * Website pages: SEO metadata, share image, status, per-page design (fonts, colours) and the
 * page builder (sections that can be added, edited, reordered, hidden and deleted).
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

        helper('builder');

        return $this->render('pages/edit', [
            'page'     => $page,
            'media'    => $this->images(),
            'builder'  => in_array($page['slug'], PublicPages::BUILDER, true),
            'sections' => Sections::decode($page['sections_json']),
            'design'   => json_decode((string) $page['design_json'], true) ?: [],
            'ctx'      => ['images' => Sections::imageChoices()],
        ], 'Edit page: ' . $page['title']);
    }

    public function update(int $id)
    {
        $model = new PageModel();
        $page  = $model->find($id) ?? throw $this->notFound();
        $data  = [
            'title'            => trim((string) $this->request->getPost('title')),
            'meta_title'       => trim((string) $this->request->getPost('meta_title')) ?: null,
            'meta_description' => trim((string) $this->request->getPost('meta_description')) ?: null,
            'og_image_id'      => (int) $this->request->getPost('og_image_id') ?: null,
            'status'           => (string) $this->request->getPost('status'),
            'updated_by'       => $this->adminId(),
        ];
        // Only a post from the builder form replaces sections, so a partial post can't wipe a page.
        if (in_array($page['slug'], PublicPages::BUILDER, true) && $this->request->getPost('builder') === '1') {
            $sections              = Sections::normalize($this->request->getPost('sections'));
            $data['sections_json'] = json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            // Keep the H1 column in step with the hero or first slide, for search and listings.
            foreach ($sections as $sec) {
                $h1 = $sec['type'] === 'slider' ? ($sec['items'][0]['title'] ?? '') : ($sec['type'] === 'hero' ? $sec['title'] : '');
                if ($h1 !== '') {
                    $data['h1'] = mb_substr($h1, 0, 190);
                    break;
                }
            }
        }
        $design = [];
        foreach (Theme::PAGE_FIELDS as $key => [$type]) {
            $v = Theme::clean($type, (string) $this->request->getPost('design_' . $key));
            if ($v) {
                $design[$key] = $v;
            }
        }
        $data['design_json'] = $design ? json_encode($design) : null;
        if (in_array($page['slug'], self::ALWAYS_PUBLISHED, true)) {
            $data['status'] = 'published';
        }

        $errors = [];
        foreach (['meta_title' => 190, 'meta_description' => 320] as $field => $max) {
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

        return redirect()->to(site_url('admin/pages/' . $id . '/edit'))->with('success', 'Page "' . $data['title'] . '" saved.');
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
