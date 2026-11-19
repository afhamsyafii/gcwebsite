<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Models\CustomForm;
use App\Models\FormSubmission;
use App\Services\Forms\Submissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SubmissionController extends Controller
{
    private function query(Request $request)
    {
        $request->validate(['form_id' => 'nullable|integer', 'status' => ['nullable', Rule::in(['new', 'reviewed', 'resolved', 'archived'])], 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'search' => 'nullable|string|max:150']);

        return FormSubmission::with('form')
            ->when($request->filled('form_id'), fn ($q) => $q->where('form_id', $request->integer('form_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('submitted_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('submitted_at', '<=', $request->input('to')))
            ->when($request->filled('search'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('submission_reference', 'like', '%'.$request->input('search').'%')->orWhere('values', 'like', '%'.$request->input('search').'%');
            }));
    }

    public function index(Request $request)
    {
        return view('admin.forms.submissions', ['submissions' => $this->query($request)->latest('submitted_at')->paginate(25)->withQueryString(), 'forms' => CustomForm::withTrashed()->orderBy('title')->get(['id', 'title'])]);
    }

    public function show(FormSubmission $submission)
    {
        return view('admin.forms.submission', compact('submission'));
    }

    public function update(Request $request, FormSubmission $submission)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['new', 'reviewed', 'resolved', 'archived'])], 'internal_notes' => 'nullable|string|max:10000']);
        DB::transaction(function () use ($submission, $data) {
            $submission = FormSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            abort_if($submission->anonymized_at, 409, 'This submission has been anonymized.');
            $submission->update($data + ['reviewed_at' => $data['status'] === 'new' ? null : now(), 'reviewed_by' => auth()->id()]);
        });

        return back()->with('success', 'Submission updated.');
    }

    public function destroy(FormSubmission $submission, Submissions $service)
    {
        $service->anonymize($submission);

        return back()->with('success', 'Personal values, notes, delivery addresses and attachments removed. An anonymous receipt is retained.');
    }

    public function download(FormSubmission $submission, int $file)
    {
        $attachment = $submission->files[$file] ?? null;
        abort_unless($attachment && ! $submission->anonymized_at, 404);

        return Storage::disk('form_uploads')->download($attachment['path'], preg_replace('/[\x00-\x1f\x7f]/', '', $attachment['name']), ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public static function csvCell(string $value): string
    {
        return preg_match('/^[\s\x00-\x1f]*[=+@\-]/u', $value) ? "'".$value : $value;
    }

    public function export(Request $request)
    {
        $query = $this->query($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Form', 'Status', 'Submitted at', 'Field key', 'Field label', 'Field type', 'Value'], ',', '"', '');
            foreach ($query->orderBy('id')->lazyById(200) as $submission) {
                foreach ($submission->values ?: [['key' => '', 'label' => '', 'type' => '', 'value' => '']] as $value) {
                    $row = [$submission->submission_reference, $submission->form->title, $submission->status, $submission->submitted_at->toAtomString(), $value['key'], $value['label'], $value['type'], is_array($value['value']) ? implode('; ', $value['value']) : (string) $value['value']];
                    fputcsv($out, array_map([self::class, 'csvCell'], $row), ',', '"', '');
                }
            }
            fclose($out);
        }, 'form-submissions.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
