<?php

namespace App\Http\Controllers\Admin;

use App\Models\Institution;
use App\Services\Website\OrganisationLogoAdministration;
use Illuminate\Http\Request;

class InstitutionController extends OrganisationLogoController
{
    public function index()
    {
        return view('admin.institutions.index', ['institution' => Institution::all()]);
    }

    public function create()
    {
        return view('admin.institutions.create');
    }

    public function store(Request $request, OrganisationLogoAdministration $logos)
    {
        return $this->saveLogo($request, $logos, new Institution);
    }

    public function show(string $id)
    {
        //
    }

    public function edit(Institution $institution)
    {
        return view('admin.institutions.edit', ['institutions' => $institution]);
    }

    public function update(Request $request, Institution $institution, OrganisationLogoAdministration $logos)
    {
        return $this->saveLogo($request, $logos, $institution);
    }

    public function destroy(Request $request, Institution $institution, OrganisationLogoAdministration $logos)
    {
        return $this->deleteLogo($request, $logos, $institution);
    }
}
