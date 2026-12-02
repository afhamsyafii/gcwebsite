<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\Partner;
use App\Services\Website\OrganisationLogoAdministration;
use App\Services\Website\OrganisationLogoFiles;
use App\Services\Website\ProcessingFailure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class OrganisationLogoController extends Controller
{
    protected function saveLogo(Request $request, OrganisationLogoAdministration $logos, Institution|Partner $record)
    {
        $module = $record->getTable();
        $name = Str::singular($module).'_name';
        $data = $request->validate([
            $name => ['required', 'string', 'max:255'],
            '_version' => [$record->exists ? 'required' : 'prohibited', 'string', 'size:64'],
            'file_path' => [$record->exists ? 'nullable' : 'required', 'file', 'max:'.OrganisationLogoFiles::MAX_KB],
        ]);

        try {
            $logos->save($request->user(), (string) $request->session()->get('auth_version'), $record, $data[$name], $request->file('file_path'), $data['_version'] ?? null);
        } catch (ProcessingFailure|QueryException) {
            abort(503, 'The logo record could not be saved. Existing files have been retained.');
        }

        return redirect()->route($module.'.index')->with('success', ucfirst(Str::singular($module)).' saved successfully.');
    }

    protected function deleteLogo(Request $request, OrganisationLogoAdministration $logos, Institution|Partner $record)
    {
        $data = $request->validate(['_version' => ['required', 'string', 'size:64']]);
        $module = $record->getTable();

        try {
            $logos->delete($request->user(), (string) $request->session()->get('auth_version'), $record, $data['_version']);
        } catch (QueryException) {
            abort(503, 'The logo record could not be deleted. Existing files have been retained.');
        }

        return redirect()->route($module.'.index')->with('success', ucfirst(Str::singular($module)).' deleted successfully.');
    }
}
