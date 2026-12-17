<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function preview(Request $request, Document $document): StreamedResponse
    {
        abort_unless($document->canBeViewedBy($request->user()), 403);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response($document->path, $document->original_name, [], 'inline');
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        abort_unless($document->canBeViewedBy($request->user()), 403);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function destroy(Document $document): RedirectResponse
    {
        // A deleted contract or RFP keeps its file, so it can be brought back with the Restore button.
        if ($document->module === Document::MODULE_CONTRACT) {
            $document->delete();

            return back()->with('status', 'File deleted. You can bring it back with the Restore button.');
        }

        Storage::disk('local')->delete($document->path);
        $document->forceDelete();

        return back()->with('status', 'File deleted.');
    }

    public function restore(Document $document): RedirectResponse
    {
        abort_unless($document->module === Document::MODULE_CONTRACT, 404);

        $document->restore();

        return back()
            ->with('status', '“'.$document->title.'” was restored.')
            ->with('keep_restore_open', true);
    }
}
