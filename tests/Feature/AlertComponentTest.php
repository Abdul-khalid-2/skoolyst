<?php

// [SK-SEC-020c | 2026-12-19] components/alert.blade.php: `message` prop HTML escape hoti hai (pehle {!! !!} raw)

test('message prop mein HTML escape hota hai', function () {
    $html = (string) $this->blade('<x-alert :message="$m" />', ['m' => '<script>alert(1)</script><img src=x onerror=alert(2)>']);

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->not->toContain('<img src=x')
        ->and($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;');
});

test('message prop ka seedha matn dikhta hai', function () {
    $html = (string) $this->blade('<x-alert message="Profile updated" variant="info" />');

    expect($html)->toContain('Profile updated')->toContain('alert-info');
});

test('slot mein user ka matn escape hota hai', function () {
    $html = (string) $this->blade('<x-alert variant="error">{{ $m }}</x-alert>', ['m' => '<script>alert(1)</script>']);

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('&lt;script&gt;');
});

test('alert component mein raw {!! !!} nahi hai', function () {
    $source = file_get_contents(resource_path('views/components/alert.blade.php'));

    expect($source)->not->toContain('{!!');
});
