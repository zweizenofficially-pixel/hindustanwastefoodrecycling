<?php

namespace App\Controllers\Admin;

use App\Models\MediaModel;
use App\Services\MediaService;
use RuntimeException;

/** Media library: upload images (JPG, PNG, WebP up to 5 MB), edit alt text, delete. */
class Media extends AdminController
{
    public function index()
    {
        $model = new MediaModel();

        return $this->render('media/index', ['items' => $model->orderBy('id', 'DESC')->paginate(24), 'pager' => $model->pager], 'Media library');
    }

    public function upload()
    {
        $files = $this->request->getFileMultiple('images') ?? [];
        $alt   = (string) $this->request->getPost('alt_text');
        $done  = 0;
        $fails = [];
        $last  = null;
        foreach ($files as $file) {
            if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            try {
                $row = $last = (new MediaService())->upload($file, $alt, $this->adminId());
                self::log('media_upload', 'Uploaded ' . $row['original_name'], 'media', (int) $row['id']);
                $done++;
            } catch (RuntimeException $e) {
                $fails[] = $file->getClientName() . ': ' . $e->getMessage();
                \App\Libraries\SecurityLog::record('upload', 'upload-rejected', 'low', 1, mb_substr($file->getClientName(), 0, 120) . ': ' . $e->getMessage(), 'body:upload', ['throttle' => 60]);
            }
        }
        if ($done === 0 && ! $fails) {
            $fails[] = 'Choose at least one image.';
        }

        // Image fields in the page builder upload with fetch and get the new path back.
        if ($this->request->isAJAX()) {
            return $this->response->setJSON($last
                ? ['path' => $last['path'], 'label' => 'Media: ' . ($last['alt_text'] ?: $last['original_name']), 'csrf' => csrf_hash()]
                : ['error' => implode(' ', $fails), 'csrf' => csrf_hash()]);
        }

        $redirect = redirect()->to(site_url('admin/media'));
        if ($done > 0) {
            $redirect->with('success', $done . ' image' . ($done === 1 ? '' : 's') . ' uploaded.');
        }

        return $fails ? $redirect->with('errors', $fails) : $redirect;
    }

    public function update(int $id)
    {
        $model = new MediaModel();
        $model->find($id) ?? throw $this->notFound();
        $model->update($id, ['alt_text' => mb_substr(trim((string) $this->request->getPost('alt_text')), 0, 255) ?: null]);

        return redirect()->back()->with('success', 'Alt text saved.');
    }

    public function delete(int $id)
    {
        $row = (new MediaModel())->find($id) ?? throw $this->notFound();
        (new MediaService())->delete($id);
        self::log('media_delete', 'Deleted ' . $row['original_name'], 'media', $id);

        return redirect()->to(site_url('admin/media'))->with('success', 'Image deleted.');
    }
}
