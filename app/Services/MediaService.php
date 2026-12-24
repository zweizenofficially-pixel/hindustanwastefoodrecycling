<?php

namespace App\Services;

use App\Models\MediaModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Hwfr;
use RuntimeException;

/**
 * Image uploads for the media library. Checks extension, real MIME type (finfo) and size,
 * then re-encodes the image with GD (drops anything hidden in the file), limits it to
 * MAX_WIDTH pixels wide and writes a WebP copy plus an 800 px one for phones. Files go to public/uploads/YYYY/MM/ with random names.
 */
class MediaService
{
    public const MAX_WIDTH = 2400;

    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @return array the saved media_library row */
    public function upload(UploadedFile $file, string $alt, ?int $adminId): array
    {
        $config = config(Hwfr::class);
        if (! $file->isValid()) {
            throw new RuntimeException($file->getErrorString());
        }
        if ($file->getSize() > $config->maxUploadKb * 1024) {
            throw new RuntimeException('The image is larger than ' . ($config->maxUploadKb / 1024) . ' MB.');
        }
        $ext  = strtolower($file->getClientExtension());
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
        if (! in_array($ext, $config->uploadExtensions, true) || ! isset(self::MIMES[$mime])) {
            throw new RuntimeException('Only JPG, PNG and WebP images can be uploaded.');
        }
        $info = @getimagesize($file->getTempName());
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40_000_000) {
            throw new RuntimeException('The file is not a readable image.');
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file->getTempName()),
            'image/png'  => @imagecreatefrompng($file->getTempName()),
            'image/webp' => @imagecreatefromwebp($file->getTempName()),
        };
        if (! $image) {
            throw new RuntimeException('The image could not be processed.');
        }
        if (imagesx($image) > self::MAX_WIDTH) {
            $image = imagescale($image, self::MAX_WIDTH);
        }
        imagesavealpha($image, true);

        $dir  = 'uploads/' . date('Y/m') . '/';
        $name = bin2hex(random_bytes(12));
        $out  = self::MIMES[$mime];
        if (! is_dir(FCPATH . $dir) && ! mkdir(FCPATH . $dir, 0755, true)) {
            throw new RuntimeException('The upload folder is not writable.');
        }

        $path = $dir . $name . '.' . $out;
        $ok   = match ($out) {
            'jpg'  => imagejpeg($image, FCPATH . $path, 82),
            'png'  => imagepng($image, FCPATH . $path, 8),
            'webp' => imagewebp($image, FCPATH . $path, 80),
        };
        $webp = $out === 'webp' ? null : $dir . $name . '.webp';
        if ($webp !== null && ! imagewebp($image, FCPATH . $webp, 80)) {
            $webp = null;
        }
        if (imagesx($image) > 800) {
            imagewebp(imagescale($image, 800), FCPATH . $dir . $name . '-800.webp', 75); // picked up by webp_srcset()
        }
        $width  = imagesx($image);
        $height = imagesy($image);
        imagedestroy($image);
        if (! $ok) {
            throw new RuntimeException('The image could not be saved.');
        }

        $model = new MediaModel();
        $id    = $model->insert([
            'file_name'     => $name . '.' . $out,
            'original_name' => mb_substr($file->getClientName(), 0, 255),
            'path'          => $path,
            'webp_path'     => $webp,
            'mime_type'     => 'image/' . ($out === 'jpg' ? 'jpeg' : $out),
            'extension'     => $out,
            'size_bytes'    => (int) filesize(FCPATH . $path),
            'width'         => min($width, 65535),
            'height'        => min($height, 65535),
            'alt_text'      => mb_substr(trim($alt), 0, 255) ?: null,
            'uploaded_by'   => $adminId,
        ]);

        return $model->find($id);
    }

    /** Soft-deletes the row and removes the files (the row keeps the history). */
    public function delete(int $id): bool
    {
        $model = new MediaModel();
        $row   = $model->find($id);
        if (! $row) {
            return false;
        }
        foreach ([$row['path'], $row['webp_path'], preg_replace('/\.\w+$/', '-800.webp', $row['path'])] as $p) {
            if ($p && str_starts_with($p, 'uploads/') && is_file(FCPATH . $p)) {
                @unlink(FCPATH . $p);
            }
        }

        return $model->delete($id);
    }
}
