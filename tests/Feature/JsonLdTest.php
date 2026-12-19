<?php

// [SK-SEC-018 | 2026-12-19] JSON-LD encoder: value mein `</script>` aaye to script se bahar nahi nikalna chahiye

use App\Models\School;
use App\Support\JsonLd;

test('JsonLd encode escapes script-closing tags but keeps slashes and unicode readable', function () {
    $payload = [
        'name' => '</script><script>alert(1)</script>',
        'url' => 'https://skoolyst.com/school/profile/test',
        'urdu' => 'اسکول',
    ];

    $json = JsonLd::encode($payload);

    expect($json)->not->toContain('<')
        ->and($json)->not->toContain('>')
        ->and($json)->toContain('\u003C/script\u003E')
        ->and($json)->toContain('https://skoolyst.com/school/profile/test')
        ->and($json)->toContain('اسکول')
        ->and(json_decode($json, true))->toBe($payload);
});

test('JsonLd encode does not fail on invalid utf-8', function () {
    $json = JsonLd::encode(['name' => "bad \xB1\x31 bytes"]);

    expect($json)->toBeString()->and($json)->not->toBe('{}');
});

test('no view prints json_encode output raw with unescaped tags', function () {
    $offenders = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));

    foreach ($iterator as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        if (preg_match('/\{!!\s*\\\\?json_encode\(/', file_get_contents($file->getPathname()))) {
            $offenders[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());
        }
    }

    expect($offenders)->toBe([]);
});

test('school profile page cannot be broken out of its JSON-LD script by the school name', function () {
    $school = School::create([
        'name' => 'Evil </script><script>alert(1)</script> School',
        'address' => 'Test Address',
        'city' => 'Karachi',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'status' => 'active',
        'visibility' => 'public',
    ]);

    $response = $this->get(route('browseSchools.show', $school->slug));

    $response->assertOk();
    expect($response->getContent())->not->toContain('</script><script>alert(1)</script>')
        ->and($response->getContent())->toContain('\u003C/script\u003E');
});
