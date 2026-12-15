<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Local\LocalFilesystemAdapter;
use RuntimeException;

/**
 * Saves uploaded files, creating the destination folder first when it does not exist yet
 * (e.g. public/uploads or a new storage volume on a fresh server).
 */
class FileUpload
{
    /**
     * Store the upload under $directory on $disk and return its path on that disk.
     *
     * @throws RuntimeException when the folder cannot be created or the file cannot be written
     */
    public static function store(UploadedFile $file, string $directory, string $disk): string
    {
        self::ensureDirectory($directory, $disk);

        $path = $file->store($directory, $disk);
        if (! is_string($path) || $path === '') {
            throw new RuntimeException("Không lưu được file vào thư mục \"{$directory}\" (disk {$disk}).");
        }

        return $path;
    }

    /**
     * Create $directory on $disk (and, for a local disk, its root folder) when it is missing.
     *
     * @throws RuntimeException when the folder cannot be created
     */
    public static function ensureDirectory(string $directory, string $disk): void
    {
        $storage = Storage::disk($disk);

        if ($storage->getAdapter() instanceof LocalFilesystemAdapter) {
            $target = $storage->path($directory);
            if (! File::isDirectory($target)) {
                File::makeDirectory($target, 0755, true, true);
            }
            if (! File::isDirectory($target) || ! File::isWritable($target)) {
                throw new RuntimeException("Không tạo được hoặc không ghi được thư mục \"{$directory}\" (disk {$disk}).");
            }

            return;
        }

        if (! $storage->directoryExists($directory) && ! $storage->makeDirectory($directory)) {
            throw new RuntimeException("Không tạo được thư mục \"{$directory}\" (disk {$disk}).");
        }
    }
}
