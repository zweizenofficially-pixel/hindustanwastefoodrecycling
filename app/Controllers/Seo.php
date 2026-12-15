<?php

namespace App\Controllers;

use App\Models\BlogPostModel;
use App\Models\PageModel;

/** sitemap.xml and robots.txt, generated from what is published. */
class Seo extends BaseController
{
    public function sitemap()
    {
        $urls = [];
        foreach ((new PageModel())->where('status', 'published')->findAll() as $p) {
            if (in_array($p['slug'], Pages::SLUGS, true) || $p['slug'] === 'knowledge-centre') {
                $urls[] = [site_url($p['slug'] === 'home' ? '' : $p['slug']), $p['updated_at']];
            }
        }

        $posts = (new BlogPostModel())->select('blog_posts.slug, blog_posts.updated_at, blog_categories.slug AS category_slug')
            ->join('blog_categories', 'blog_categories.id = blog_posts.category_id', 'left')
            ->where('blog_posts.status', 'published')->where('blog_posts.published_at <=', date('Y-m-d H:i:s'))
            ->orderBy('blog_posts.published_at', 'DESC')->findAll();
        $categories = [];
        foreach ($posts as $post) {
            $urls[] = [site_url('knowledge-centre/' . $post['slug']), $post['updated_at']];
            if ($post['category_slug'] !== null) {
                $categories[$post['category_slug']] = max($categories[$post['category_slug']] ?? '', (string) $post['updated_at']);
            }
        }
        foreach ($categories as $slug => $updated) { // only categories with at least one live post
            $urls[] = [site_url('knowledge-centre/category/' . $slug), $updated];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $updated]) {
            $xml .= '  <url><loc>' . esc($loc) . '</loc>' . ($updated ? '<lastmod>' . date('Y-m-d', strtotime($updated)) . '</lastmod>' : '') . "</url>\n";
        }

        return $this->response->setContentType('application/xml', 'UTF-8')->setBody($xml . "</urlset>\n");
    }

    public function robots()
    {
        // Outside production nothing may be indexed (staging or local copies).
        $body = ENVIRONMENT === 'production'
            ? "User-agent: *\nDisallow: /admin\nDisallow: /enquiry/\nDisallow: /track/\n\nSitemap: " . site_url('sitemap.xml') . "\n"
            : "User-agent: *\nDisallow: /\n";

        return $this->response->setContentType('text/plain', 'UTF-8')->setBody($body);
    }
}
