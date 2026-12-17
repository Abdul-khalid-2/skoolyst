<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    // [SK-TEST-005 | 2026-12-16] Spam time-trap ka token, aur asli MX wala domain (email:dns rule, internet chahiye).
    $response = $this->post('/register', [
        config('spam.time_field') => encrypt(now()->subSeconds(10)->timestamp),
        'name' => 'Test User',
        'email' => 'test@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('website.home', absolute: false));
});
