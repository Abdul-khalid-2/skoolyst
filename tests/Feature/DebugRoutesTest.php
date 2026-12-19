<?php

// [SK-SEC-017 | 2026-12-19] Temporary debug routes (/ads-debug, /email-debug) hata di gayi hain; /ads/click chalta rahe

use Illuminate\Support\Facades\Route;

it('ads-debug route maujood nahi', function () {
    expect(Route::has('ads.debug'))->toBeFalse();

    $this->get('/ads-debug/home')->assertNotFound();
});

it('email-debug route maujood nahi', function () {
    expect(Route::has('email.debug'))->toBeFalse();

    $this->get('/email-debug?to=test@example.com')->assertNotFound();
});

it('local environment mein bhi debug routes 404 dete hain', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->get('/ads-debug/home')->assertNotFound();
    $this->get('/email-debug')->assertNotFound();
});

it('ads click route abhi bhi registered hai', function () {
    expect(Route::has('ads.click'))->toBeTrue();
});
