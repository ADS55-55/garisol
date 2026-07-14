<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class StorageService
{
    public function __construct(private readonly string $disk = 'local') {}

    public function storeUploadedFile(UploadedFile $file, string $directory = 'uploads'): string
    {
        return $file->store($directory, $this->disk);
    }

    public function attachMedia(HasMedia $model, UploadedFile $file, string $collection = 'default', string $disk = 'public'): Media
    {
        return $model
            ->addMedia($file)
            ->usingFileName($file->hashName())
            ->toMediaCollection($collection, $disk);
    }

    public function delete(string $path): bool
    {
        return Storage::disk($this->disk)->delete($path);
    }

    public function url(string $path): string
    {
        return Storage::disk($this->disk)->url($path);
    }
}
