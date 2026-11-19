<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Models\CustomForm;
use App\Models\FormDelivery;
use App\Models\FormSubmission;
use App\Security\Rbac;
use App\Services\Forms\FormAccess;
use App\Services\Forms\PrivateFiles;
use App\Services\Forms\SubmissionAdministration;
use App\Services\Forms\Submissions;
use Illuminate\Http\Request;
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
                $q->where('submission_reference', 'like', '%'.$request->input('search').'%')->orWhere(fn ($q) => $q->whereNull('anonymized_at')->whereNull('anonymization_pending_at')->where('values', 'like', '%'.$request->input('search').'%'));
            }));
    }

    public function index(Request $request)
    {
        return view('admin.forms.submissions', ['submissions' => $this->query($request)->latest('submitted_at')->paginate(25)->withQueryString(), 'forms' => CustomForm::withTrashed()->orderBy('title')->get(['id', 'title'])]);
    }

    public function show(Request $request, FormSubmission $submission)
    {
        return Rbac::mutate(function () use ($request, $submission) {
            FormAccess::actor($request->user(), (string) $request->session()->get('auth_version'), 'submissions.view');
            $submission = app(SubmissionAdministration::class)->lock($submission->id);

            return response(view('admin.forms.submission', ['submission' => $submission, 'deliveries' => FormDelivery::where('form_submission_id', $submission->id)->get()])->render());
        });
    }

    public function update(Request $request, FormSubmission $submission)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['new', 'reviewed', 'resolved', 'archived'])], 'internal_notes' => 'nullable|string|max:10000', '_version' => 'required|integer|min:1']);
        unset($data['_version']);
        app(SubmissionAdministration::class)->update($request->user(), (string) $request->session()->get('auth_version'), $submission->id, $data, $request->integer('_version'));

        return back()->with('success', 'Submission updated.');
    }

    public function destroy(Request $request, FormSubmission $submission)
    {
        $ok = app(SubmissionAdministration::class)->anonymize($request->user(), (string) $request->session()->get('auth_version'), $submission->id);
        if (! $ok) {
            return response('Private-file cleanup failed. Personal records remain blocked and retained for safe retry.', 503);
        }

        return back()->with('success', 'Personal data, notes, delivery records and private files removed. Anonymous receipt retained.');
    }

    public function download(Request $request, FormSubmission $submission, int $file)
    {
        return Rbac::mutate(function () use ($request, $submission, $file) {
            FormAccess::actor($request->user(), (string) $request->session()->get('auth_version'), 'submissions.view', 'submissions.download');
            $s = app(SubmissionAdministration::class)->lock($submission->id);
            abort_if($s->anonymized_at || $s->anonymization_pending_at, 404);
            $attachment = $s->files[$file] ?? null;
            abort_unless($attachment, 404);
            $storage = app(PrivateFiles::class);
            try {
                $bytes = $storage->bytes($attachment['path'], $storage->prefix($s->form_id, $s->idempotency_key));
            } catch (\Throwable) {
                abort(404);
            }

            return response($bytes, 200, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="attachment-'.($file + 1).'.'.pathinfo($attachment['path'], PATHINFO_EXTENSION).'"', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'", 'Cache-Control' => 'private, no-store']);
        });
    }

    public function retry(Request $request, FormSubmission $submission, int $delivery)
    {
        $d = Rbac::mutate(function () use ($request, $submission, $delivery) {
            $actor = FormAccess::actor($request->user(), (string) $request->session()->get('auth_version'), 'submissions.view', 'submissions.update');
            $s = app(SubmissionAdministration::class)->lock($submission->id);
            abort_if($s->anonymized_at || $s->anonymization_pending_at, 409);
            $d = FormDelivery::whereKey($delivery)->where('form_submission_id', $s->id)->where('status', 'pending')->firstOrFail();
            Rbac::audit('forms.delivery.requeued', 'delivery:'.$d->id, [], $actor->id);

            return $d;
        });
        $ok = app(Submissions::class)->dispatch($d);

        return back()->with('success', $ok ? 'Delivery queued.' : 'Queue unavailable; accepted submission and pending delivery retained.');
    }

    public static function csvCell(string $value): string
    {
        return preg_match('/^[\s\x00-\x1f]*[=+@\-]/u', $value) ? "'".$value : $value;
    }

    public function export(Request $request)
    {
        $query = $this->query($request);

        return Rbac::mutate(function () use ($query, $request) {
            $actor = FormAccess::actor($request->user(), (string) $request->session()->get('auth_version'), 'submissions.view', 'submissions.export');
            $records = $query->orderBy('id')->limit(2001)->get();
            abort_if($records->count() > 2000, 422, 'Filter the export to at most 2,000 submissions.');
            $out = fopen('php://temp', 'w+');
            try {
                fputcsv($out, ['Reference', 'Form', 'Status', 'Submitted at', 'Field key', 'Field label', 'Field type', 'Value'], ',', '"', '');
                foreach ($records as $s) {
                    $values = ($s->anonymized_at || $s->anonymization_pending_at) ? [] : $s->values;
                    foreach ($values ?: [['key' => '', 'label' => '', 'type' => '', 'value' => '']] as $v) {
                        $row = [$s->submission_reference, $s->form->title, $s->status, $s->submitted_at->toAtomString(), $v['key'], $v['label'], $v['type'], is_array($v['value']) ? implode('; ', $v['value']) : (string) $v['value']];
                        fputcsv($out, array_map([self::class, 'csvCell'], $row), ',', '"', '');
                    }
                }
                rewind($out);
                $bytes = stream_get_contents($out);
            } finally {
                fclose($out);
            }
            Rbac::audit('form-submissions.exported', 'forms:export', ['count' => $records->count()], $actor->id);

            return response($bytes, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="form-submissions.csv"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        });
    }
}
