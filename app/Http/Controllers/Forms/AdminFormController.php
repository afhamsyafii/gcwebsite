<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Forms\SaveFormRequest;
use App\Models\CustomForm;
use App\Services\Forms\FormAccess;
use App\Services\Forms\FormAdministration;
use Illuminate\Http\Request;

class AdminFormController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:150', 'status' => 'nullable|in:draft,published,archived']);
        $forms = CustomForm::withTrashed()->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$request->input('search').'%'));
        if ($request->input('status') === 'archived') {
            $forms->onlyTrashed();
        } elseif ($request->filled('status')) {
            $forms->whereNull('deleted_at')->where('status', $request->input('status'));
        }

        return view('admin.forms.index', ['forms' => $forms->latest()->paginate(20)->withQueryString()]);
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
        return view('admin.forms.edit', ['form' => $form, 'recipients' => FormAccess::recipients()]);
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
        [$data,$fields] = $request->definition();
        $form = app(FormAdministration::class)->save($request->user(), (string) $request->session()->get('auth_version'), $form->exists ? $form->id : null, $data, $fields, $request->integer('_version'));

        return redirect()->route('forms.edit', $form)->with('success', 'Form saved. Historical submission snapshots are unchanged.');
    }

    public function duplicate(Request $request, CustomForm $form)
    {
        $copy = app(FormAdministration::class)->duplicate($request->user(), (string) $request->session()->get('auth_version'), $form->id);

        return redirect()->route('forms.edit', $copy)->with('success', 'Draft copy created. No submissions were copied.');
    }

    public function destroy(Request $request, CustomForm $form)
    {
        $request->validate(['_version' => 'required|integer|min:1']);
        app(FormAdministration::class)->archive($request->user(), (string) $request->session()->get('auth_version'), $form->id, $request->integer('_version'));

        return redirect()->route('forms.index')->with('success', 'Form archived; submissions retained.');
    }

    public function preview(CustomForm $form)
    {
        return view('forms.show', ['form' => $form->load('fields'), 'preview' => true]);
    }
}
