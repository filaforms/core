<?php

declare(strict_types=1);

namespace FilaForms\Core\Support;

use FilaForms\Core\Models\Form;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

final readonly class FileStorage
{
    public function disk(): string
    {
        return config('filaforms.storage.disk', 'local');
    }

    public function basePath(): string
    {
        return config('filaforms.storage.path', 'form-submissions');
    }

    public function directory(Form $form): string
    {
        return sprintf('%s/%s', $this->basePath(), $form->id);
    }

    public function filename(string $extension): string
    {
        return Str::ulid()->toBase32().('.'.$extension);
    }

    public function put(string $directory, string $filename, string|UploadedFile $contents): string
    {
        $path = sprintf('%s/%s', $directory, $filename);

        if ($contents instanceof UploadedFile) {
            $contents->storeAs($directory, $filename, $this->disk());
        } else {
            Storage::disk($this->disk())->put($path, $contents);
        }

        return $path;
    }

    public function url(string $path): string
    {
        return Storage::disk($this->disk())->url($path);
    }

    /** @return array{key: string, original_name: string, mime_type: ?string}|null */
    public function resolve(mixed $value): ?array
    {
        if (is_array($value) && isset($value['key'])) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return [
                'key' => $value,
                'original_name' => basename($value),
                'mime_type' => null,
            ];
        }

        return null;
    }

    public function fullPath(string $key, int|string $formId): ?string
    {
        $base = $this->basePath();
        $path = str_starts_with($key, $base.'/') ? $key : $base.'/'.$key;

        if (str_contains($path, '..') || ! str_starts_with($path, sprintf('%s/%s/', $base, $formId))) {
            return null;
        }

        return $path;
    }

    public function temporaryUrl(string $path, ?string $originalName = null, int $minutes = 60): string
    {
        $disk = Storage::disk($this->disk());

        if ($disk->providesTemporaryUrls()) {
            $options = [];

            if ($originalName) {
                $options['ResponseContentDisposition'] = sprintf('attachment; filename="%s"', $originalName);
            }

            return $disk->temporaryUrl($path, now()->addMinutes($minutes), $options);
        }

        return URL::temporarySignedRoute(
            'filaforms.files.download',
            now()->addMinutes($minutes),
            array_filter([
                'path' => $path,
                'original_name' => $originalName,
            ])
        );
    }
}
