<?php

/**
 * Comando usato per la migrazione dei files attuata a dicembre 2026.
 * Da eliminare.
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Attachment;
use App\Gas;
use App\User;
use App\Supplier;
use App\Product;

class MigrateFiles extends Command
{
    protected $signature = 'migrate:files';

    private function movePictures($disk, $subjects, $field)
    {
        $sp = config('gasdotto.storage.folder');

        foreach($subjects as $subject) {
            $apath = $subject->$field;
            $relative_path = $sp . '/' . $apath;

            $native_path = storage_path($relative_path);

            if (file_exists($native_path) == false) {
                echo $native_path . "\n";
                return;
            }

            $disk->put($relative_path, file_get_contents($native_path));
        }
    }

    public function handle()
    {
        $disk = gas_storage_disk();

        $attachments = Attachment::where('filename', '!=', '')->get();
        foreach($attachments as $attachment) {
            if ($attachment->attached) {
                $apath = $attachment->path;
                $native_path = storage_path($apath);
                if (file_exists($native_path)) {
                    $disk->put($apath, file_get_contents($native_path));
                }
                else {
                    echo $native_path . "\n";
                }
            }
        }

        $depicted = Gas::where('logo', '!=', '')->get();
        $this->movePictures($disk, $depicted, 'logo');
        $depicted = User::where('picture', '!=', '')->get();
        $this->movePictures($disk, $depicted, 'picture');
        $depicted = Supplier::where('picture', '!=', '')->get();
        $this->movePictures($disk, $depicted, 'picture');
        $depicted = Product::where('picture', '!=', '')->get();
        $this->movePictures($disk, $depicted, 'picture');
    }
}
