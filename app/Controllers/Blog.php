<?php

namespace App\Controllers;

use App\Libraries\Sections;
use App\Models\BlogCategoryModel;
use App\Models\BlogPostModel;
use App\Models\PageModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Knowledge Centre: published posts only. */
class Blog extends BaseController
{
    private const PER_PAGE = 9;

    public function index(): string
    {
        return $this->listing(null);
    }

    public function category(string $slug): string
    {
        $category = (new BlogCategoryModel())->where('slug', $slug)->first();
        if ($category === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->listing($category);
    }

    public function show(string $slug): string
    {
        $post = $this->published()->where('blog_posts.slug', $slug)->first();
        if ($post === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $related = $this->published()->where('blog_posts.id !=', $post['id'])
            ->where('blog_posts.category_id', $post['category_id'])->findAll(3);

        return view('blog/show', [
            'post'    => $post,
            'related' => $related,
            'seo'     => [
                'title'       => $post['meta_title'] ?: $post['title'] . ' | Knowledge Centre',
                'description' => $post['meta_description'] ?: $post['excerpt'],
                'canonical'   => site_url('knowledge-centre/' . $post['slug']),
                'image'       => $post['featured_path'] ?? null,
                'og_type'     => 'article',
                'schema'      => [array_filter([
                    '@type'            => 'Article',
                    'headline'         => mb_substr($post['title'], 0, 110),
                    'description'      => $post['meta_description'] ?: ($post['excerpt'] ?: null),
                    'image'            => empty($post['featured_path']) ? null : base_url($post['featured_path']),
                    'datePublished'    => date(DATE_ATOM, strtotime($post['published_at'])),
                    'dateModified'     => date(DATE_ATOM, strtotime($post['updated_at'] ?? $post['published_at'])),
                    'author'           => ['@id' => site_url() . '#organization'],
                    'publisher'        => ['@id' => site_url() . '#organization'],
                    'mainEntityOfPage' => site_url('knowledge-centre/' . $post['slug']),
                    'articleSection'   => $post['category_name'] ?? null,
                ])],
            ],
        ]);
    }

    private function listing(?array $category): string
    {
        $page  = (new PageModel())->where(['slug' => 'knowledge-centre', 'status' => 'published'])->first();
        $model = $this->published();
        if ($category) {
            $model->where('blog_posts.category_id', $category['id']);
        }
        $posts = $model->paginate(self::PER_PAGE);

        $seo = Pages::seo($page ?? ['title' => 'Knowledge Centre', 'meta_title' => '', 'meta_description' => ''], 'knowledge-centre');
        if ($category) {
            $seo = [
                'title'       => $category['meta_title'] ?: $category['name'] . ' | Knowledge Centre',
                'description' => $category['meta_description'] ?: ($category['description'] ?? ''),
                'canonical'   => site_url('knowledge-centre/category/' . $category['slug']),
            ];
        }

        return view('blog/index', [
            'page'       => $page,
            'sections'   => $category ? [] : Sections::decode($page['sections_json'] ?? null),
            'category'   => $category,
            'categories' => (new BlogCategoryModel())->orderBy('sort_order')->findAll(),
            'posts'      => $posts,
            'pager'      => $model->pager,
            'seo'        => $seo,
        ]);
    }

    /** Published posts with category name and featured image path. */
    private function published(): BlogPostModel
    {
        return (new BlogPostModel())
            ->select('blog_posts.*, blog_categories.name AS category_name, blog_categories.slug AS category_slug, media_library.path AS featured_path, media_library.alt_text AS featured_alt')
            ->join('blog_categories', 'blog_categories.id = blog_posts.category_id', 'left')
            ->join('media_library', 'media_library.id = blog_posts.featured_image_id AND media_library.deleted_at IS NULL', 'left')
            ->where('blog_posts.status', 'published')
            ->where('blog_posts.published_at <=', date('Y-m-d H:i:s'))
            ->orderBy('blog_posts.published_at', 'DESC');
    }
}
