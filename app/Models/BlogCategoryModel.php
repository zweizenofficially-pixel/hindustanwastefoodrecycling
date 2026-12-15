<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogCategoryModel extends Model
{
    protected $table          = 'blog_categories';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['name', 'slug', 'description', 'meta_title', 'meta_description', 'sort_order'];

    protected $validationRules = [
        'id'     => 'permit_empty|is_natural_no_zero',
        'name' => 'required|max_length[120]',
        'slug' => 'required|alpha_dash|max_length[120]|is_unique[blog_categories.slug,id,{id}]',
    ];
}
