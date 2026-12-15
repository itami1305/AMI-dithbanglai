<?php

namespace Tests\Feature;

use App\Support\FileUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class FileUploadTest extends TestCase
{
    public function test_missing_destination_folder_and_disk_root_are_created_before_saving(): void
    {
        $disk = Storage::fake('uploads');
        File::deleteDirectory($disk->path(''));

        $path = FileUpload::store(UploadedFile::fake()->create('logo.png', 1), 'settings/2026', 'uploads');

        $this->assertStringStartsWith('settings/2026/', $path);
        $disk->assertExists($path);
    }

    public function test_folder_that_cannot_be_created_fails_with_a_clear_error(): void
    {
        $disk = Storage::fake('uploads');
        $disk->put('settings', 'a file where the folder should be');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('settings');

        FileUpload::store(UploadedFile::fake()->create('logo.png', 1), 'settings', 'uploads');
    }
}
