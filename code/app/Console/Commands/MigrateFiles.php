<?php

/**
 * Comando usato per la migrazione dei files attuata a dicembre 2026.
 * Da eliminare.
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Attachment;
use App\User;
use App\Supplier;
use App\Product;

class MigrateFiles extends Command
{
    protected $signature = 'migrate:files';

    private function movePictures($disk, $subjects)
    {
        foreach($subjects as $subject) {
            $apath = $subject->picture;
            $native_path = storage_path($apath);
            if (file_exists($native_path)) {
                $disk->put($apath, file_get_contents($native_path));
            }
            else {
                echo $native_path . "\n";
            }
        }
    }

    public function handle()
    {
        echo sprintf('####################### %s\n', env('STORAGE_FOLDER'));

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

        $depicted = User::where('picture', '!=', '')->get();
        $this->movePictures($disk, $depicted);
        $depicted = Supplier::where('picture', '!=', '')->get();
        $this->movePictures($disk, $depicted);
        $depicted = Product::where('picture', '!=', '')->get();
        $this->movePictures($disk, $depicted);
    }
}
