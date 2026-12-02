<?php

namespace App\Http\Controllers\Admin;

use App\Models\Partner;
use App\Services\Website\OrganisationLogoAdministration;
use Illuminate\Http\Request;

class PartnerController extends OrganisationLogoController
{
    public function index()
    {
        return view('admin.partners.index', ['partner' => Partner::all()]);
    }

    public function create()
    {
        return view('admin.partners.create');
    }

    public function store(Request $request, OrganisationLogoAdministration $logos)
    {
        return $this->saveLogo($request, $logos, new Partner);
    }

    public function show(string $id)
    {
        //
    }

    public function edit(Partner $partner)
    {
        return view('admin.partners.edit', ['partner' => $partner]);
    }

    public function update(Request $request, Partner $partner, OrganisationLogoAdministration $logos)
    {
        return $this->saveLogo($request, $logos, $partner);
    }

    public function destroy(Request $request, Partner $partner, OrganisationLogoAdministration $logos)
    {
        return $this->deleteLogo($request, $logos, $partner);
    }
}
