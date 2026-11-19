<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Models\CustomForm;
use App\Services\Forms\Submissions;
use Illuminate\Http\Request;

class PublicFormController extends Controller
{
    public function show(string $slug)
    {
        $form = CustomForm::with('fields')->where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('forms.show', compact('form'));
    }

    public function store(string $slug, Request $request, Submissions $submissions)
    {
        $form = CustomForm::where('slug', $slug)->where('status', 'published')->firstOrFail();
        $submission = $submissions->submit($form, $request);
        $message = $form->success_message.' Reference: '.$submission->submission_reference;
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'reference' => $submission->submission_reference]);
        }

        return $form->redirect_url ? redirect($form->redirect_url)->with('custom_form_receipt', $message) : redirect()->route('forms.public', $form->slug)->with('form_success_'.$form->id, $message);
    }
}
