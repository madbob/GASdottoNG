<?php

namespace App\Observers;

use App\Attachment;

class AttachmentObserver
{
    public function deleted(Attachment $attachment)
    {
        gas_storage_disk()->delete($attachment->path);
    }
}
