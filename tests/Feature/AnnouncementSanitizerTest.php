<?php

// [SK-SEC-020a | 2026-12-19] Announcement content sanitizer: XSS bypass (ek tag mein 2 on* handler, entity wala javascript:, data: URL) band

use App\Models\Announcement;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('website');
    Role::findOrCreate('super-admin');
    Role::findOrCreate('school-admin');

    $this->school = School::create([
        'name' => 'Own School',
        'address' => 'Test Address',
        'city' => 'Test City',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
    ]);
    $this->admin = User::factory()->create(['school_id' => $this->school->id]);
    $this->admin->assignRole('school-admin');
    $this->actingAs($this->admin);

    // Mehfooz hone ka paimana: parse karke dekho (regex se nahi), attribute entities decode ho kar milte hain
    $this->isSafe = function (string $html): bool {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        foreach ((new DOMXPath($dom))->query('//*') as $el) {
            if (in_array($el->nodeName, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math'], true)) {
                return false;
            }
            foreach ($el->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                if (str_starts_with($name, 'on') || $name === 'style') {
                    return false;
                }
                if (in_array($name, ['href', 'src', 'xlink:href', 'action', 'formaction'], true)) {
                    $url = strtolower(preg_replace('/[\x00-\x20\x7f]+/', '', $attr->nodeValue));
                    if (preg_match('/^[a-z][a-z0-9+.\-]*:/', $url) && ! preg_match('/^(https?|mailto|tel):/', $url)) {
                        return false;
                    }
                }
            }
        }

        return true;
    };

    $this->storeContent = function (string $content) {
        $this->post(route('announcements.store'), ['title' => 'T-' . md5($content), 'content' => $content])
            ->assertSessionHasNoErrors();

        return Announcement::where('title', 'T-' . md5($content))->firstOrFail()->content;
    };
});

dataset('xss payloads', [
    'do handler ek tag mein' => ['<p>a</p><img src="x" onerror="alert(1)" onload="alert(2)">'],
    'teen handler' => ['<img src=x onerror=alert(1) onload=alert(2) onclick=alert(3)>'],
    'javascript: entity se' => ['<a href="jav&#x61;script:alert(1)">x</a>'],
    'javascript: tab se' => ['<a href="java&#9;script:alert(1)">x</a>'],
    'javascript: newline se' => ["<a href=\"java\nscript:alert(1)\">x</a>"],
    'javascript: bade chhote harf' => ['<a href="JaVaScRiPt:alert(1)">x</a>'],
    'data: URL link' => ['<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">x</a>'],
    'data: URL image' => ['<img src="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=">'],
    'script tag' => ['<p>ok</p><script>alert(1)</script>'],
    'style attribute' => ['<p style="background:url(javascript:alert(1))">x</p>'],
    'slash wala img' => ['<img/src=x/onerror=alert(1)>'],
    'tootay hue tag' => ['<a href="x" title=">" onclick="alert(1)">x</a>'],
    'iframe' => ['<iframe src="https://evil.example"></iframe><p>x</p>'],
]);

test('announcement content mein XSS nahi jaata', function (string $payload) {
    $stored = ($this->storeContent)($payload);

    expect(($this->isSafe)($stored))->toBeTrue("Mehfooz nahi, store hua: {$stored}");
})->with('xss payloads');

test('update par bhi XSS nahi jaata', function () {
    $ann = Announcement::create(['school_id' => $this->school->id, 'title' => 'Old', 'content' => '<p>x</p>', 'status' => 'published']);

    $this->put(route('announcements.update', $ann->uuid), [
        'title' => 'New',
        'content' => '<img src=x onerror=alert(1) onload=alert(2)>',
    ])->assertSessionHasNoErrors();

    expect(($this->isSafe)($ann->fresh()->content))->toBeTrue();
});

test('jaiz content (Urdu, bold, link, image) salamat rehta hai', function () {
    $html = '<p>اسکول کھلنے کی اطلاع <strong>اہم</strong></p><ul><li>ایک</li></ul>'
        . '<a href="https://skoolyst.com/x?a=1&amp;b=2" title="t">link</a> <a href="mailto:a@b.com">mail</a> <a href="/browse-schools">rel</a>'
        . '<img src="https://skoolyst.com/a.png" alt="pic"><h2>Sarkhi</h2><blockquote>q</blockquote>';

    $stored = ($this->storeContent)($html);

    expect($stored)->toContain('اسکول کھلنے کی اطلاع')
        ->toContain('<strong>اہم</strong>')
        ->toContain('<li>ایک</li>')
        ->toContain('href="https://skoolyst.com/x?a=1&amp;b=2"')
        ->toContain('href="mailto:a@b.com"')
        ->toContain('href="/browse-schools"')
        ->toContain('src="https://skoolyst.com/a.png"')
        ->toContain('<h2>Sarkhi</h2>')
        ->toContain('<blockquote>q</blockquote>');
});
