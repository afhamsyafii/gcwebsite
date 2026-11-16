<?php

test('public registration is unavailable', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Untrusted account', 'email' => 'untrusted@example.test',
        'password' => 'not-a-real-password', 'password_confirmation' => 'not-a-real-password',
    ])->assertNotFound();
    $this->assertDatabaseCount('users', 0);
    $this->assertGuest();
});
