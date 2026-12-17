<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\FileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

mutates(FileStorage::class);

describe('FileStorage', function (): void {
    it('reads disk from config', function (): void {
        config()->set('filaforms.storage.disk', 'public');

        $storage = new FileStorage;

        expect($storage->disk())->toBe('public');
    });

    it('defaults disk to local when not configured', function (): void {
        config()->set('filaforms.storage', []);

        $storage = new FileStorage;

        expect($storage->disk())->toBe('local');
    });

    it('builds directory path from form', function (): void {
        config()->set('filaforms.storage.path', 'form-submissions');

        $form = Form::factory()->create();
        $storage = new FileStorage;

        expect($storage->directory($form))
            ->toBe(sprintf('form-submissions/%s', $form->id));
    });

    it('generates unique filenames with extension', function (): void {
        $storage = new FileStorage;

        $filename1 = $storage->filename('png');
        $filename2 = $storage->filename('png');

        expect($filename1)->toEndWith('.png')
            ->and($filename2)->toEndWith('.png')
            ->and($filename1)->not->toBe($filename2);
    });

    it('stores raw string content to disk', function (): void {
        Storage::fake('local');
        config()->set('filaforms.storage.disk', 'local');

        $storage = new FileStorage;
        $path = $storage->put('test-dir', 'file.txt', 'hello');

        expect($path)->toBe('test-dir/file.txt');
        Storage::disk('local')->assertExists('test-dir/file.txt');
    });

    it('stores UploadedFile content to disk', function (): void {
        Storage::fake('local');
        config()->set('filaforms.storage.disk', 'local');

        $file = UploadedFile::fake()->create('document.pdf', 100);
        $storage = new FileStorage;
        $path = $storage->put('test-dir', 'uploaded.pdf', $file);

        expect($path)->toBe('test-dir/uploaded.pdf');
        Storage::disk('local')->assertExists('test-dir/uploaded.pdf');
    });

    it('generates url for stored path', function (): void {
        Storage::fake('local');
        config()->set('filaforms.storage.disk', 'local');

        $storage = new FileStorage;
        $url = $storage->url('form-submissions/1/sig/file.png');

        expect($url)->toBeString()->not->toBeEmpty();
    });

    describe('resolve', function (): void {
        it('resolves new structured format', function (): void {
            $storage = new FileStorage;
            $value = ['key' => '42/abc.pdf', 'original_name' => 'invoice.pdf', 'mime_type' => 'application/pdf'];

            $result = $storage->resolve($value);

            expect($result)->toBe($value);
        });

        it('resolves legacy string format', function (): void {
            $storage = new FileStorage;

            $result = $storage->resolve('form-submissions/42/resume/abc.pdf');

            expect($result)->toBe([
                'key' => 'form-submissions/42/resume/abc.pdf',
                'original_name' => 'abc.pdf',
                'mime_type' => null,
            ]);
        });

        it('returns null for empty string', function (): void {
            $storage = new FileStorage;

            expect($storage->resolve(''))->toBeNull();
        });

        it('returns null for null', function (): void {
            $storage = new FileStorage;

            expect($storage->resolve(null))->toBeNull();
        });

        it('returns null for array without key', function (): void {
            $storage = new FileStorage;

            expect($storage->resolve(['option1', 'option2']))->toBeNull();
        });

        it('returns null for associative array without key field', function (): void {
            $storage = new FileStorage;

            expect($storage->resolve(['label' => 'Yes', 'value' => '1']))->toBeNull();
        });
    });

    describe('fullPath', function (): void {
        it('prepends basePath to a relative key', function (): void {
            config()->set('filaforms.storage.path', 'form-submissions');

            $storage = new FileStorage;

            expect($storage->fullPath('42/abc.pdf', 42))
                ->toBe('form-submissions/42/abc.pdf');
        });

        it('returns legacy full path unchanged', function (): void {
            config()->set('filaforms.storage.path', 'form-submissions');

            $storage = new FileStorage;

            expect($storage->fullPath('form-submissions/42/resume/abc.pdf', 42))
                ->toBe('form-submissions/42/resume/abc.pdf');
        });

        it('rejects a key outside the form directory', function (string $key): void {
            config()->set('filaforms.storage.path', 'form-submissions');

            expect((new FileStorage)->fullPath($key, 42))->toBeNull();
        })->with([
            'parent traversal' => ['42/../7/abc.pdf'],
            'traversal out of the base path' => ['../../.env'],
            'another form' => ['7/abc.pdf'],
            'another form with full path' => ['form-submissions/7/abc.pdf'],
            'base path root' => ['form-submissions/abc.pdf'],
            'form id prefix' => ['420/abc.pdf'],
        ]);
    });
});
