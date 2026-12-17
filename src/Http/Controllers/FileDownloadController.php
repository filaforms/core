<?php

declare(strict_types=1);

namespace FilaForms\Core\Http\Controllers;

use FilaForms\Core\Support\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403);
        }

        $disk = Storage::disk(app(FileStorage::class)->disk());

        if (! $disk->exists($path)) {
            abort(404);
        }

        $downloadName = basename((string) $request->query('original_name', basename($path)));

        return $disk->download($path, $downloadName);
    }
}
