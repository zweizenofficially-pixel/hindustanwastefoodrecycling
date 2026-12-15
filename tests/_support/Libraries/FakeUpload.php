<?php

namespace Tests\Support\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/** An UploadedFile that skips is_uploaded_file(), so services can be tested from the CLI. */
class FakeUpload extends UploadedFile
{
    public function isValid(): bool
    {
        return $this->getError() === UPLOAD_ERR_OK && is_file($this->getTempName());
    }
}
