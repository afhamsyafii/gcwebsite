<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareerApplication;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ApplicantDocumentController extends Controller
{
    public function __invoke(CareerApplication $application, string $document)
    {
        Gate::authorize('admin');
        $field = match ($document) {
            'resume' => 'resume_path',
            'additional' => 'additional_doc_path',
            default => abort(404),
        };
        $path = $application->$field;
        abort_unless($path && preg_match('#^(resumes|additional_docs)/[a-zA-Z0-9._-]+$#D', $path), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, basename($path), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
