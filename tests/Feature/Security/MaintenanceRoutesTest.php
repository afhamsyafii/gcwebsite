<?php

use Illuminate\Support\Facades\Artisan;

it('does not expose storage maintenance to unauthenticated requests', function () {
    Artisan::spy();

    $this->get('/generate-storage-link')->assertNotFound();
    $this->head('/generate-storage-link')->assertNotFound();
    $this->post('/generate-storage-link')->assertNotFound();
    $this->get('/up')->assertOk();

    Artisan::shouldNotHaveReceived('call');
});
