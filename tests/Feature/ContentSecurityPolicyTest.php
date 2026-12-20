<?php

// [SK-SEC-021 | 2026-12-20] Halki CSP header (object-src, base-uri, frame-ancestors); form-action jaan boojh kar nahi ("Login with Skoolyst" redirect tootta)

use App\Models\User;

test('public aur login pages par halki CSP header hai', function (string $uri) {
    $csp = $this->get($uri)->headers->get('Content-Security-Policy');

    expect($csp)->not->toBeNull()
        ->toContain("object-src 'none'")
        ->toContain("base-uri 'self'")
        ->toContain("frame-ancestors 'self'");
})->with(['/', '/login', '/register']);

test('login ke baad dashboard par bhi CSP header hai', function () {
    $user = User::factory()->create();

    $csp = $this->actingAs($user)->get(route('dashboard'))->headers->get('Content-Security-Policy');

    expect($csp)->toContain("frame-ancestors 'self'");
});

test('redirect aur 404 responses par bhi CSP header hai', function () {
    // Guest ka /oauth/authorize login par redirect hota hai
    expect($this->get('/oauth/authorize')->headers->get('Content-Security-Policy'))->toContain("object-src 'none'")
        ->and($this->get('/is-page-ka-wujood-nahi-hai-xyz')->headers->get('Content-Security-Policy'))->toContain("object-src 'none'");
});

test('CSP mein form-action nahi: warna Login with Skoolyst ka redirect Chrome mein block ho sakta hai', function () {
    // Flow: dusri site -> /oauth/authorize -> /login (form POST) -> /oauth/authorize -> redirect()->away(client site).
    // form-action 'self' form submit ke baad ke bahar wale redirect ko bhi rokta hai.
    expect($this->get('/login')->headers->get('Content-Security-Policy'))->not->toContain('form-action');
});

test('apna CSP header pehle se set ho to middleware use nahi badalta', function () {
    \Illuminate\Support\Facades\Route::get('/csp-test-custom', fn () => response('ok')->header('Content-Security-Policy', "default-src 'none'"))
        ->middleware('web');

    expect($this->get('/csp-test-custom')->headers->get('Content-Security-Policy'))->toBe("default-src 'none'");
});
