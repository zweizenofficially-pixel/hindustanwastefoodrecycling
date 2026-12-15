<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogPostModel extends Model
{
    protected $table          = 'blog_posts';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['category_id', 'author_id', 'title', 'slug', 'excerpt', 'content', 'featured_image_id', 'meta_title', 'meta_description', 'status', 'published_at'];

    protected $validationRules = [
        'id'     => 'permit_empty|is_natural_no_zero',
        'title'  => 'required|max_length[190]',
        'slug'   => 'required|alpha_dash|max_length[190]|is_unique[blog_posts.slug,id,{id}]',
        'status' => 'required|in_list[draft,published,unpublished]',
    ];
}
