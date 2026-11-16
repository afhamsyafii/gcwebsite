<?php

use App\Models\CompanyDetails;

it('returns a successful response', function () {
    CompanyDetails::create(['company_name' => 'Local test company', 'brand_name' => 'Gold-Cheers']);
    $response = $this->get('/');

    $response->assertStatus(200);
});
