<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Services\InsightTaxonomy;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

abstract class InsightTaxonomyController extends Controller
{
    protected string $base;

    protected string $label;

    /** @var class-string<InsightCategory|InsightTag> */
    protected string $model;

    public function create()
    {
        return view('components.admin.insight-taxonomy-form', $this->form());
    }

    public function show(string $id)
    {
        $record = $this->record($id);

        return redirect()->route($this->base.'.index')->withFragment('taxonomy-record-'.$record->id);
    }

    public function edit(string $id)
    {
        return view($this->base === 'categories' ? 'admin.categories.edit' : 'components.admin.insight-taxonomy-form',
            $this->form($this->record($id)));
    }

    public function store(Request $request, InsightTaxonomy $taxonomy)
    {
        return $this->save($request, $taxonomy, new $this->model);
    }

    public function update(Request $request, string $id, InsightTaxonomy $taxonomy)
    {
        return $this->save($request, $taxonomy, $this->record($id));
    }

    public function destroy(Request $request, string $id, InsightTaxonomy $taxonomy)
    {
        $record = $this->record($id);
        $data = $request->validate(['_version' => 'required|string|size:64']);
        try {
            $taxonomy->delete($request->user(), (string) $request->session()->get('auth_version'), $record, $data['_version']);
        } catch (QueryException $error) {
            if (($error->errorInfo[1] ?? null) === 1451 || str_contains($error->errorInfo[2] ?? '', 'insight_taxonomy_in_use')) {
                return back()->with('error', 'This item is still assigned to Insights. Remove the assignments before deleting it.');
            }

            return $this->failure($request, $error);
        }

        return redirect()->route($this->base.'.index')->with('success', $this->label.' deleted successfully.');
    }

    private function save(Request $request, InsightTaxonomy $taxonomy, InsightCategory|InsightTag $record)
    {
        $updating = $record->exists;
        $unique = Rule::unique($record->getTable(), 'name');
        if ($record->exists) {
            $unique->ignore($record);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', $unique],
            '_version' => [$record->exists ? 'required' : 'prohibited', 'string', 'size:64'],
            '_taxonomy_form' => ['sometimes', Rule::in([$record->exists ? (string) $record->id : 'create'])],
        ], ['name.unique' => 'This name is already in use.']);

        try {
            $taxonomy->save($request->user(), (string) $request->session()->get('auth_version'), $record, $data['name'], $data['_version'] ?? null);
        } catch (QueryException $error) {
            return $this->failure($request, $error);
        }

        return redirect()->route($this->base.'.index')
            ->with('success', $this->label.($updating ? ' updated successfully.' : ' created successfully.'));
    }

    private function record(string $id): InsightCategory|InsightTag
    {
        abort_unless(ctype_digit($id), 404);

        return $this->model::findOrFail($id);
    }

    private function form(InsightCategory|InsightTag|null $record = null): array
    {
        return ['record' => $record, 'label' => $this->label, 'base' => $this->base];
    }

    private function failure(Request $request, QueryException $error)
    {
        // Record the operation outcome without request values, SQL or connection credentials.
        logger()->error('Insight taxonomy persistence failed.', ['module' => $this->base, 'method' => $request->method(), 'sqlstate' => $error->errorInfo[0] ?? null]);
        $message = 'The change could not be saved. Please try again.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 503);
        }

        return back()->withInput($request->only('name', '_version', '_taxonomy_form'))->with('error', $message);
    }
}
