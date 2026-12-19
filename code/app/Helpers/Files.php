<?php

namespace App\Helpers;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;

class Files
{
    /**
     * Copia in locale un file dal disco dei files, o restituisce il path locale
     * se il disco è locale
     */
    public static function localFilePath(Model $obj, string $field): ?string
    {
        $return = null;

        if (! empty($obj->$field)) {
            $path = gas_storage_path($obj->$field);
            $disk = gas_storage_disk();

            $localpath = sprintf('%s/%s', sys_get_temp_dir(), md5($path));
            if (!file_exists($localpath)) {
                if ($disk->exists($path)) {
                    if ($disk->getConfig()['driver'] === 'local') {
                        $return = $disk->path($path);
                    }
                    else {
                        $contents = $disk->get($path);
                        file_put_contents($localpath, $contents);
                        $return = $localpath;
                    }
                }
            }
            else {
                $return = $localpath;
            }
        }

        return $return;
    }

    public static function saveFile($file, Model $obj, string $field): void
    {
        $filename = Str::random(30);
        $file->storeAs(gas_storage_path('app'), $filename, config('gasdotto.storage.disk'));
        $obj->$field = sprintf('app/%s', $filename);
        $obj->save();
    }

    public static function handleFileUpload(array $request, Model $obj, string $field): void
    {
        if (isset($request[$field])) {
            self::saveFile($request[$field], $obj, $field);
        }
        else {
            $deleting = sprintf('delete_image_%s', $field);
            if (isset($request[$deleting])) {
                $path = gas_storage_path($obj->$field);
                gas_storage_disk()->delete($path);
                $obj->$field = '';
                $obj->save();
            }
        }
    }

    public static function downloadFile(Model $obj, string $field)
    {
        if (! empty($obj->$field)) {
            $disk = gas_storage_disk();
            $path = gas_storage_path($obj->$field);
            if ($disk->exists($path)) {
                return $disk->download($path);
            }
            else {
                Log::error('File non trovato in fase di download: ' . $path);
                $obj->$field = '';
                $obj->save();
            }
        }

        return '';
    }

    public static function zipAll(string $path, array $files): void
    {
        $archive = new \ZipArchive();
        $archive->open($path, \ZipArchive::CREATE);

        foreach ($files as $f) {
            $archive->addFile($f, basename($f));
            unlink($f);
        }
    }

    public static function humanSizeToBytes(string $size): int
    {
        $suffix = strtoupper(substr($size, -1));
        if (! in_array($suffix, ['P', 'T', 'G', 'M', 'K'])) {
            return (int) $size;
        }

        $val = (float) substr($size, 0, -1);

        switch ($suffix) {
            case 'P':
                $val *= 1024;
            case 'T':
                $val *= 1024;
            case 'G':
                $val *= 1024;
            case 'M':
                $val *= 1024;
            case 'K':
                $val *= 1024;
                break;
            default:
                throw new \UnexpectedValueException('Unità non prevista per dimensione file');
        }

        return (int) $val;
    }

    public static function serverMaxUpload(): int
    {
        return min(
            self::humanSizeToBytes(ini_get('post_max_size')),
            self::humanSizeToBytes(ini_get('upload_max_filesize'))
        );
    }
}
