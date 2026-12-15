<?php

namespace App\Controllers\Admin;

use App\Models\BlogCategoryModel;
use App\Models\BlogPostModel;

/** Blog categories: list, add, edit, delete (posts in a deleted category become uncategorised). */
class Categories extends AdminController
{
    public function index()
    {
        $cats = (new BlogCategoryModel())->select('blog_categories.*, (SELECT COUNT(*) FROM blog_posts p WHERE p.category_id = blog_categories.id AND p.deleted_at IS NULL) AS posts')
            ->orderBy('sort_order')->orderBy('name')->findAll();

        return $this->render('categories/index', ['categories' => $cats], 'Blog categories');
    }

    public function store()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        (new BlogCategoryModel())->find($id) ?? throw $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id)
    {
        $cat = (new BlogCategoryModel())->find($id) ?? throw $this->notFound();
        (new BlogPostModel())->where('category_id', $id)->set('category_id', null)->update();
        (new BlogCategoryModel())->delete($id);
        self::log('category_delete', 'Deleted category "' . $cat['name'] . '"', 'blog_category', $id);

        return redirect()->to(site_url('admin/categories'))->with('success', 'Category deleted.');
    }

    private function save(?int $id)
    {
        $model = new BlogCategoryModel();
        $name  = trim((string) $this->request->getPost('name'));
        $data  = [
            'name'             => $name,
            'slug'             => url_title(trim((string) $this->request->getPost('slug')) ?: $name, '-', true),
            'description'      => trim((string) $this->request->getPost('description')) ?: null,
            'meta_title'       => mb_substr(trim((string) $this->request->getPost('meta_title')), 0, 190) ?: null,
            'meta_description' => mb_substr(trim((string) $this->request->getPost('meta_description')), 0, 320) ?: null,
            'sort_order'       => (int) $this->request->getPost('sort_order'),
        ];
        $ok = $id === null ? $model->insert($data) : $model->update($id, $data + ['id' => $id]);
        if (! $ok) {
            return $this->invalid($model->errors());
        }
        $id ??= (int) $model->getInsertID();
        self::log('category_save', 'Saved category "' . $name . '"', 'blog_category', $id);

        return redirect()->to(site_url('admin/categories'))->with('success', 'Category "' . $name . '" saved.');
    }
}
