<?php

namespace App\Models;

use CodeIgniter\Model;

class PageModel extends Model
{
    protected $table          = 'website_pages';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['slug', 'title', 'h1', 'content', 'sections_json', 'design_json', 'meta_title', 'meta_description', 'og_image_id', 'status', 'sort_order', 'updated_by'];

    protected $validationRules = [
        'id'     => 'permit_empty|is_natural_no_zero',
        'slug'   => 'required|alpha_dash|max_length[120]|is_unique[website_pages.slug,id,{id}]',
        'title'  => 'required|max_length[190]',
        'status' => 'required|in_list[draft,published]',
    ];
}
