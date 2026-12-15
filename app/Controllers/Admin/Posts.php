<?php

namespace App\Controllers\Admin;

use App\Libraries\HtmlSanitizer;
use App\Models\BlogCategoryModel;
use App\Models\BlogPostModel;
use App\Models\MediaModel;

/**
 * Blog posts: create, edit, delete. Content HTML is sanitised on save.
 * Publishing (or unpublishing) a post needs the blog.publish permission; without it posts stay drafts.
 */
class Posts extends AdminController
{
    public function index()
    {
        $model  = new BlogPostModel();
        $status = (string) $this->request->getGet('status');
        if (in_array($status, ['draft', 'published', 'unpublished'], true)) {
            $model->where('blog_posts.status', $status);
        }
        $rows = $model->select('blog_posts.id, blog_posts.title, blog_posts.slug, blog_posts.status, blog_posts.published_at, blog_posts.updated_at, c.name AS category, a.name AS author')
            ->join('blog_categories c', 'c.id = blog_posts.category_id', 'left')
            ->join('admins a', 'a.id = blog_posts.author_id', 'left')
            ->orderBy('blog_posts.updated_at', 'DESC')->paginate(25);

        return $this->render('posts/index', ['posts' => $rows, 'pager' => $model->pager, 'status' => $status], 'Blog posts');
    }

    public function create()
    {
        return $this->form(['id' => null, 'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '', 'category_id' => null, 'featured_image_id' => null,
            'meta_title' => '', 'meta_description' => '', 'status' => 'draft', 'published_at' => null], 'New post');
    }

    public function edit(int $id)
    {
        $post = (new BlogPostModel())->find($id) ?? throw $this->notFound();

        return $this->form($post, 'Edit post');
    }

    public function store()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        (new BlogPostModel())->find($id) ?? throw $this->notFound();

        return $this->save($id);
    }

    public function delete(int $id)
    {
        $post = (new BlogPostModel())->find($id) ?? throw $this->notFound();
        if ($post['status'] === 'published' && ! $this->can('blog.publish')) {
            return redirect()->back()->with('error', 'Only users who can publish may delete a published post.');
        }
        (new BlogPostModel())->delete($id);
        self::log('post_delete', 'Deleted post "' . $post['title'] . '"', 'blog_post', $id);

        return redirect()->to(site_url('admin/posts'))->with('success', 'Post deleted.');
    }

    private function form(array $post, string $title)
    {
        $images = [];
        foreach ((new MediaModel())->select('id, original_name, alt_text')->orderBy('id', 'DESC')->findAll(300) as $m) {
            $images[$m['id']] = $m['alt_text'] ?: $m['original_name'];
        }

        return $this->render('posts/form', [
            'post'       => $post,
            'categories' => array_column((new BlogCategoryModel())->orderBy('name')->findAll(), 'name', 'id'),
            'images'     => $images,
            'canPublish' => $this->can('blog.publish'),
        ], $title);
    }

    private function save(?int $id)
    {
        $model    = new BlogPostModel();
        $existing = $id ? $model->find($id) : null;
        $title    = trim((string) $this->request->getPost('title'));
        $status   = (string) $this->request->getPost('status');
        $date     = trim((string) $this->request->getPost('published_at'));

        // Without blog.publish the status cannot change away from (or to) published.
        if (! $this->can('blog.publish')) {
            $status = $existing['status'] ?? 'draft';
            $status = $status === 'published' ? 'published' : 'draft';
        }

        $data = [
            'title'             => $title,
            'slug'              => url_title(trim((string) $this->request->getPost('slug')) ?: $title, '-', true),
            'excerpt'           => mb_substr(trim((string) $this->request->getPost('excerpt')), 0, 500) ?: null,
            'content'           => HtmlSanitizer::clean((string) $this->request->getPost('content')),
            'category_id'       => (int) $this->request->getPost('category_id') ?: null,
            'featured_image_id' => (int) $this->request->getPost('featured_image_id') ?: null,
            'meta_title'        => mb_substr(trim((string) $this->request->getPost('meta_title')), 0, 190) ?: null,
            'meta_description'  => mb_substr(trim((string) $this->request->getPost('meta_description')), 0, 320) ?: null,
            'status'            => $status,
        ];
        $errors = [];
        if ($data['category_id'] && ! (new BlogCategoryModel())->find($data['category_id'])) {
            $errors[] = 'Choose a valid category.';
        }
        if ($data['featured_image_id'] && ! (new MediaModel())->find($data['featured_image_id'])) {
            $errors[] = 'Choose a featured image from the media library.';
        }
        if ($status === 'published' && strip_tags($data['content']) === '') {
            $errors[] = 'A published post needs content.';
        }
        if ($date !== '' && strtotime($date) === false) {
            $errors[] = 'The publish date is not valid.';
        }
        if ($errors) {
            return $this->invalid($errors);
        }
        // Publish date: as entered, else keep the existing one, else now when publishing.
        $data['published_at'] = $date !== '' ? date('Y-m-d H:i:s', strtotime($date))
            : ($existing['published_at'] ?? ($status === 'published' ? date('Y-m-d H:i:s') : null));

        if ($id === null) {
            $data['author_id'] = $this->adminId();
            $ok                = $model->insert($data);
            $id                = $ok ? (int) $model->getInsertID() : null;
        } else {
            $ok = $model->update($id, $data + ['id' => $id]);
        }
        if (! $ok) {
            return $this->invalid($model->errors());
        }
        self::log('post_save', 'Saved post "' . $title . '" (' . $status . ')', 'blog_post', $id);

        return redirect()->to(site_url('admin/posts/' . $id . '/edit'))->with('success', 'Post saved' . ($status === 'published' ? ' and published.' : ' as ' . $status . '.'));
    }
}
