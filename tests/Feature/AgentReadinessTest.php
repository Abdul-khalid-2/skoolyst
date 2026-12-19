<?php

// [SK-SEO-009 | 2026-12-19] Agent readiness: homepage Markdown (Accept), Link/Vary headers, ek <h1>, Organization JSON-LD, Content-Signal, WebMCP script

use App\Models\School;

function agentHomeSchool(): School
{
    return School::create([
        'name' => 'Agent Test School',
        'address' => 'Test Address',
        'city' => 'Karachi',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'status' => 'active',
        'visibility' => 'public',
    ]);
}

test('homepage serves markdown when an agent asks for text/markdown', function () {
    $school = agentHomeSchool();

    $response = $this->get('/', ['Accept' => 'text/markdown']);

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toStartWith('text/markdown');
    $body = $response->getContent();
    expect($body)->toStartWith('# Find & Compare the Best Schools in Pakistan')
        ->and($body)->toContain('Agent Test School')
        ->and($body)->toContain('/school/profile/')
        ->and($body)->not->toContain('<html');
});

test('homepage markdown works with no schools listed', function () {
    $this->get('/', ['Accept' => 'text/markdown'])
        ->assertOk()
        ->assertSee('No schools listed yet.');
});

test('browser style accept header still gets html', function () {
    $response = $this->get('/', ['Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8']);

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toStartWith('text/html');
    $response->assertSee('<!DOCTYPE html>', false);
});

test('homepage sends Link and Vary headers on html and markdown', function () {
    foreach ([['Accept' => 'text/html'], ['Accept' => 'text/markdown']] as $headers) {
        $response = $this->get('/', $headers);
        $link = $response->headers->get('Link');

        expect($link)->toContain('</llms.txt>; rel="describedby"')
            ->and($link)->toContain('rel="alternate"; type="text/markdown"')
            ->and($link)->toContain('</sitemap.xml>; rel="sitemap"')
            ->and($response->headers->get('Vary'))->toContain('Accept');
    }
});

test('other pages do not get the homepage Link header', function () {
    expect($this->get('/contact')->headers->has('Link'))->toBeFalse();
});

test('homepage has exactly one h1', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
});

test('homepage structured data has Organization WebSite WebPage and ItemList', function () {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $types = [];
    foreach ($m[1] as $json) {
        $data = json_decode($json, true);
        expect($data)->not->toBeNull();
        foreach (($data['@graph'] ?? [$data]) as $node) {
            $types[] = $node['@type'] ?? null;
        }
    }

    expect($types)->toContain('Organization', 'WebSite', 'WebPage', 'ItemList');
    expect($html)->not->toContain('assets/images/logo.png');
});

test('organization node has name url and a logo that exists', function () {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $org = collect($m[1])->map(fn ($j) => json_decode($j, true))->first(fn ($d) => ($d['@type'] ?? null) === 'Organization');

    expect($org)->not->toBeNull()
        ->and($org['name'])->toBe('SKOOLYST Pakistan')
        ->and($org['url'])->not->toBeEmpty()
        ->and(file_exists(public_path('assets/assets/skoolyst_web_logo_3.png')))->toBeTrue()
        ->and($org['logo']['url'])->toContain('assets/assets/skoolyst_web_logo_3.png');
});

// [SK-SEO-010 | 2026-12-19] Organization mein site par maujood email/phone/address (Karachi) aur contactPoint
test('organization node carries the contact details shown on the site', function () {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $org = collect($m[1])->map(fn ($j) => json_decode($j, true))->first(fn ($d) => ($d['@type'] ?? null) === 'Organization');

    expect($org['email'])->toBe('skoolyst@gmail.com')
        ->and($org['telephone'])->toBe('+92-334-0673401')
        ->and($org['address']['addressLocality'])->toBe('Karachi')
        ->and($org['address']['addressCountry'])->toBe('PK')
        ->and($org['contactPoint']['contactType'])->toBe('customer support')
        ->and($org)->not->toHaveKey('sameAs');
    // header par dikhne wala email/phone JSON-LD se mel khata hai
    expect($html)->toContain('skoolyst@gmail.com')->toContain('+92 334 0673401');
});

test('robots txt declares content signals', function () {
    expect(file_get_contents(public_path('robots.txt')))->toContain('Content-Signal: search=yes, ai-input=yes, ai-train=no');
});

test('pages load the WebMCP script that registers a search tool', function () {
    $this->get('/')->assertOk()->assertSee('assets/js/webmcp.js', false)->assertSee('data-search-url=', false);

    $js = file_get_contents(public_path('assets/js/webmcp.js'));
    expect($js)->toContain('navigator.modelContext.registerTool')
        ->and($js)->toContain("name: 'search_schools'")
        ->and($js)->toContain('inputSchema')
        ->and($js)->toContain('execute');
});
