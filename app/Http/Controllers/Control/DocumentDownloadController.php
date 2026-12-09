<?php

namespace App\Http\Controllers\Control;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController
{
    public function __invoke(Document $document): StreamedResponse
    {
        abort_unless(auth()->user()?->can('masters.view') || auth()->user()?->can('inventory.view'), 403);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name ?: $document->label);
    }
}
