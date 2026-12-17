<?php

declare(strict_types=1);

use FilaForms\Core\Http\Controllers\FileDownloadController;
use FilaForms\Core\Support\FileStorage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

mutates(FileDownloadController::class);

beforeEach(function (): void {
    Storage::fake(app(FileStorage::class)->disk());
});

test('returns 403 for unsigned request', function (): void {
    $this->get(route('filaforms.files.download', ['path' => 'test/file.pdf']))
        ->assertForbidden();
});

test('returns 403 for expired signature', function (): void {
    $url = URL::temporarySignedRoute(
        'filaforms.files.download',
        now()->subMinute(),
        ['path' => 'test/file.pdf'],
    );

    $this->get($url)->assertForbidden();
});

test('returns 404 for non-existent file with valid signature', function (): void {
    $url = URL::temporarySignedRoute(
        'filaforms.files.download',
        now()->addMinutes(5),
        ['path' => 'nonexistent/file.pdf'],
    );

    $this->get($url)->assertNotFound();
});

test('downloads file with valid signature', function (): void {
    $disk = Storage::disk(app(FileStorage::class)->disk());
    $disk->put('uploads/document.pdf', 'fake pdf content');

    $url = URL::temporarySignedRoute(
        'filaforms.files.download',
        now()->addMinutes(5),
        ['path' => 'uploads/document.pdf'],
    );

    $this->get($url)
        ->assertOk()
        ->assertDownload('document.pdf');
});

test('uses original_name query param for download filename', function (): void {
    $disk = Storage::disk(app(FileStorage::class)->disk());
    $disk->put('uploads/abc123.pdf', 'content');

    $url = URL::temporarySignedRoute(
        'filaforms.files.download',
        now()->addMinutes(5),
        ['path' => 'uploads/abc123.pdf', 'original_name' => 'my-report.pdf'],
    );

    $this->get($url)
        ->assertOk()
        ->assertDownload('my-report.pdf');
});

test('falls back to basename when original_name not provided', function (): void {
    $disk = Storage::disk(app(FileStorage::class)->disk());
    $disk->put('uploads/document.pdf', 'content');

    $url = URL::temporarySignedRoute(
        'filaforms.files.download',
        now()->addMinutes(5),
        ['path' => 'uploads/document.pdf'],
    );

    $this->get($url)
        ->assertOk()
        ->assertDownload('document.pdf');
});
