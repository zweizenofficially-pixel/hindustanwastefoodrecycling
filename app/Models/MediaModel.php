<?php

namespace App\Models;

use CodeIgniter\Model;

class MediaModel extends Model
{
    protected $table          = 'media_library';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['file_name', 'original_name', 'path', 'webp_path', 'mime_type', 'extension', 'size_bytes', 'width', 'height', 'alt_text', 'uploaded_by'];
}
