<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Forms\SaveFormRequest;
use App\Models\CustomForm;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminFormController extends Controller
{
    public function index()
    {
        return view('admin.forms.index', [
            'forms' => CustomForm::latest()->paginate(20),
            'totals' => ['forms' => CustomForm::count(), 'published' => CustomForm::where('status', 'published')->count(), 'submissions' => FormSubmission::count()],
            'recent' => FormSubmission::with('form')->latest('submitted_at')->limit(5)->get(),
        ]);
    }

    public function create()
    {
        return $this->editor(new CustomForm(['status' => 'draft', 'submit_button_text' => 'Submit', 'success_message' => 'Thank you. Your submission was received.', 'accepts_submissions' => true, 'requires_recaptcha' => true, 'retention_action' => 'archive']));
    }

    public function edit(CustomForm $form)
    {
        return $this->editor($form->load('fields'));
    }

    private function editor(CustomForm $form)
    {
        return view('admin.forms.edit', ['form' => $form, 'recipients' => User::permitted('submissions.view')->orderBy('name')->get(['id', 'name', 'email'])]);
    }

    public function store(SaveFormRequest $request)
    {
        return $this->save($request, new CustomForm);
    }

    public function update(SaveFormRequest $request, CustomForm $form)
    {
        return $this->save($request, $form);
    }

    private function save(SaveFormRequest $request, CustomForm $form)
    {
        [$data, $fields] = $request->definition();
        $form = DB::transaction(function () use ($request, $form, $data, $fields) {
            if ($form->exists) {
                $form = CustomForm::whereKey($form->id)->lockForUpdate()->firstOrFail();
            } else {
                $form->created_by = $request->user()->id;
            }
            $form->fill($data);
            $form->updated_by = $request->user()->id;
            if ($form->exists) {
                $form->version++;
            }
            $form->save();
            $form->fields()->delete();
            foreach ($fields as $i => $field) {
                $form->fields()->create(['field_key' => $field['key'], 'type' => $field['type'], 'label' => $field['label'], 'sort_order' => $i, 'definition' => $field]);
            }

            return $form;
        });

        return redirect()->route('forms.edit', $form)->with('success', 'Form saved. Existing submission snapshots are unchanged.');
    }

    public function duplicate(CustomForm $form)
    {
        $copy = DB::transaction(function () use ($form) {
            $form = CustomForm::with('fields')->whereKey($form->id)->lockForUpdate()->firstOrFail();
            $copy = $form->replicate(['slug', 'submission_count', 'version']);
            $copy->slug = Str::limit($form->slug, 90, '').'-copy-'.Str::lower(Str::random(8));
            $copy->title = Str::limit($form->title, 240, '').' (copy)';
            $copy->status = 'draft';
            $copy->created_by = auth()->id();
            $copy->updated_by = auth()->id();
            $copy->save();
            foreach ($form->fields as $field) {
                $new = $field->replicate();
                $new->form_id = $copy->id;
                $new->save();
            }

            return $copy;
        });

        return redirect()->route('forms.edit', $copy)->with('success', 'Draft copy created.');
    }

    public function destroy(CustomForm $form)
    {
        DB::transaction(function () use ($form) {
            $form = CustomForm::whereKey($form->id)->lockForUpdate()->firstOrFail();
            $form->delete();
        });

        return redirect()->route('forms.index')->with('success', 'Form archived. Submissions are retained.');
    }

    public function preview(CustomForm $form)
    {
        return view('forms.show', ['form' => $form->load('fields'), 'preview' => true]);
    }
}
