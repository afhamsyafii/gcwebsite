<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('the guest homepage logo link has an accessible name and a decorative graphic', function () {
    foreach (['/login', '/forgot-password', '/reset-password/synthetic-token'] as $route) {
        $response = $this->get($route)->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $logo = $xpath->query('//a[@href="/" and @aria-label="Gold-Cheers homepage"]//img[@aria-hidden="true" and @alt=""]');
        expect($logo->length)->toBe(1);
    }
});

test('guest login and recovery have distinct page identities and are nonindexable', function () {
    foreach ([
        '/login' => ['Sign in', 'Welcome back.'],
        '/forgot-password' => ['Forgot password', 'Forgot your password?'],
        '/reset-password/synthetic-token' => ['Reset password', 'Reset your password.'],
    ] as $path => [$title, $heading]) {
        $response = $this->get($path)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex,nofollow')
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        expect($document->getElementsByTagName('title')->length)->toBe(1);
        expect($document->getElementsByTagName('title')->item(0)->textContent)->toBe($title.' | Gold-Cheers');
        expect($document->getElementsByTagName('h1')->length)->toBe(1);
        expect($document->getElementsByTagName('h1')->item(0)->textContent)->toBe($heading);
    }
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('profile.edit', absolute: false));
});

test('sign in associates errors and password controls and excludes analytics', function () {
    config(['analytics.enabled' => true]);

    $this->from('/login')->post('/login', [
        'email' => 'not-an-email',
        'password' => 'synthetic-invalid-password',
    ])->assertSessionHasErrors('email');

    $response = $this->get('/login')->assertOk()
        ->assertDontSee('gc-analytics-event')
        ->assertDontSee('synthetic-invalid-password');
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    expect($xpath->query('//input[@name="email" and @autocomplete="username" and @aria-invalid="true" and @aria-describedby="email-error"]')->length)->toBe(1)
        ->and($xpath->query('//*[@id="email-error" and @role="alert"]')->length)->toBe(1)
        ->and($xpath->query('//input[@type="password" and @autocomplete="current-password"]')->length)->toBe(1)
        ->and($xpath->query('//button[@type="button" and @aria-controls="password" and @aria-pressed="false" and @hidden]')->length)->toBe(1);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
