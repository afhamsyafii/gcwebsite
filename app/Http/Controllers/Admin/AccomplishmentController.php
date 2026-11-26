<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Accomplishment;
use App\Security\Rbac;
use App\Services\Website\Administration;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\PublicImageUploads;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class AccomplishmentController extends Controller
{
    public function index()
    {
        return view('admin.accomplishments.index', ['accomplishments' => Accomplishment::all()]);
    }

    public function create()
    {
        return view('admin.accomplishments.create');
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function show(string $id)
    {
        abort(404); // There is no individual admin detail screen.
    }

    public function edit(string $id)
    {
        $accomplishment = Accomplishment::findOrFail($id);

        return view('admin.accomplishments.edit', compact('accomplishment'));
    }

    public function update(Request $request, string $id)
    {
        return $this->save($request, $id);
    }

    private function save(Request $request, ?string $id = null)
    {
        $data = $request->validate([
            'accomplishment_name' => 'required|string|max:255',
            'desc' => 'required|string|max:255',
            'file_path' => ($id === null ? 'required' : 'nullable').'|file|image|mimes:jpg,jpeg,png|extensions:jpg,jpeg,png|max:4096',
            'award_date' => 'required|date',
            'award_by' => 'required|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $uploads = app(PublicImageUploads::class);
        $prepared = [];
        $action = $id === null ? 'create' : 'update';

        try {
            $prepared = $uploads->prepare(array_filter(['file_path' => $request->file('file_path')]), ['file_path' => 'accomplishments_files'], 4096);
            Rbac::mutate(function () use ($request, $id, $data, $prepared, $action) {
                $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), 'accomplishments.'.$action);
                $record = $id === null ? new Accomplishment : Accomplishment::lockForUpdate()->findOrFail($id);
                $record->fill(Arr::except($data, 'file_path') + $prepared)->save();
                Rbac::audit($action === 'create' ? 'accomplishment.created' : 'accomplishment.updated', 'accomplishment:'.$record->getKey(), [], $actor->id);
            });
        } catch (\Throwable $error) {
            $uploads->discard($prepared);
            if ($error instanceof ProcessingFailure || $error instanceof QueryException) {
                return response()->json(['message' => 'Accomplishment could not be saved. Existing images have been retained.'], 503);
            }
            throw $error;
        }

        return redirect()->route('accomplishments.index')->with('success', 'Accomplishment saved successfully.');
    }

    public function destroy(Request $request, string $id)
    {
        Rbac::mutate(function () use ($request, $id) {
            $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), 'accomplishments.delete');
            Accomplishment::lockForUpdate()->findOrFail($id)->delete();
            Rbac::audit('accomplishment.deleted', 'accomplishment:'.$id, [], $actor->id);
        });

        return redirect()->route('accomplishments.index')->with('success', 'Accomplishment deleted successfully.');
    }
}
