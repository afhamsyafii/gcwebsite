<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CareerApplication;
use App\Services\Careers\Applications;
use Illuminate\Http\Request;

class ApplicantDocumentController extends Controller
{
    public function __invoke(Request $r, CareerApplication $application, string $document)
    {
        $field = match ($document) {
            'resume' => 'resume_path','additional' => 'additional_doc_path',default => abort(404)
        };

        return app(Applications::class)->download($r->user(), (string) $r->session()->get('auth_version'), $application->id, $field);
    }
}
