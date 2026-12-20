<?php

// [SK-FEAT-002 | 2026-12-20] school ke WhatsApp button ka click count (schools.whatsapp_clicks): ginti, spam bachao, 404, buttons par data attribute

use App\Models\School;
use Illuminate\Support\Facades\DB;

function waSchool(array $overrides = []): School
{
    return School::create(array_merge([
        'name' => 'WA Test School',
        'address' => 'Test Address',
        'city' => 'Karachi',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'status' => 'active',
        'visibility' => 'public',
        'whatsapp_number' => '03001234567',
    ], $overrides));
}

// RejectSpamBots ka time-trap token: "form kuch der pehle dikhaya gaya" (min 3 second guzar chuke)
function waToken(int $secondsAgo = 10): array
{
    return [config('spam.time_field') => encrypt(now()->subSeconds($secondsAgo)->timestamp)];
}

function waClicks(School $school): int
{
    return (int) DB::table('schools')->where('id', $school->id)->value('whatsapp_clicks');
}

test('a valid click adds exactly one and keeps updated_at as it was', function () {
    $school = waSchool();
    DB::table('schools')->where('id', $school->id)->update(['updated_at' => '2020-01-01 00:00:00']);

    expect(waClicks($school))->toBe(0);

    $this->postJson(route('whatsapp.click', $school->slug), waToken())->assertNoContent();

    expect(waClicks($school))->toBe(1)
        ->and((string) DB::table('schools')->where('id', $school->id)->value('updated_at'))->toStartWith('2020-01-01');

    $this->postJson(route('whatsapp.click', $school->slug), waToken())->assertNoContent();

    expect(waClicks($school))->toBe(2);
});

test('a click counts only for the school whose slug was sent', function () {
    $a = waSchool(['name' => 'School A']);
    $b = waSchool(['name' => 'School B']);

    $this->postJson(route('whatsapp.click', $a->slug), waToken())->assertNoContent();

    expect(waClicks($a))->toBe(1)->and(waClicks($b))->toBe(0);
});

test('a click without the form token is blocked and not counted', function () {
    $school = waSchool();

    $this->postJson(route('whatsapp.click', $school->slug))->assertStatus(422);

    expect(waClicks($school))->toBe(0);
});

test('a click that comes too fast after the page was shown is blocked', function () {
    $school = waSchool();

    $this->postJson(route('whatsapp.click', $school->slug), waToken(0))->assertStatus(422);

    expect(waClicks($school))->toBe(0);
});

test('a filled honeypot gets a fake success but nothing is counted', function () {
    $school = waSchool();

    $this->postJson(route('whatsapp.click', $school->slug), waToken() + [config('spam.honeypot_field') => 'bot'])
        ->assertOk();

    expect(waClicks($school))->toBe(0);
});

test('unknown inactive private or number-less schools give 404 and are not counted', function () {
    $inactive = waSchool(['name' => 'Inactive School', 'status' => 'inactive']);
    $private = waSchool(['name' => 'Private School', 'visibility' => 'private']);
    $noNumber = waSchool(['name' => 'No Number School', 'whatsapp_number' => null]);

    $this->postJson(route('whatsapp.click', 'is-slug-ka-school-nahi'), waToken())->assertNotFound();

    foreach ([$inactive, $private, $noNumber] as $school) {
        $this->postJson(route('whatsapp.click', $school->slug), waToken())->assertNotFound();
        expect(waClicks($school))->toBe(0);
    }
});

test('click route is throttled to 30 per minute', function () {
    $school = waSchool();

    for ($i = 0; $i < 30; $i++) {
        $this->postJson(route('whatsapp.click', $school->slug), waToken())->assertNoContent();
    }

    $this->postJson(route('whatsapp.click', $school->slug), waToken())->assertStatus(429);

    expect(waClicks($school))->toBe(30);
});

test('click route has throttle and RejectSpamBots middleware', function () {
    $middleware = Route::getRoutes()->getByName('whatsapp.click')->gatherMiddleware();

    expect($middleware)->toContain('throttle:30,1')
        ->and($middleware)->toContain(\App\Http\Middleware\RejectSpamBots::class);
});

test('school profile page marks the WhatsApp link for click counting', function () {
    $school = waSchool();

    $this->get(route('browseSchools.show', $school->slug))
        ->assertOk()
        ->assertSee('data-whatsapp-click-url="'.route('whatsapp.click', $school->slug).'"', false);
});

test('school profile page without a WhatsApp number has no counting link', function () {
    $school = waSchool(['whatsapp_number' => null]);

    $this->get(route('browseSchools.show', $school->slug))
        ->assertOk()
        ->assertDontSee('data-whatsapp-click-url', false);
});

test('every public page carries the spam token meta and the click script', function () {
    $this->get(route('website.home'))
        ->assertOk()
        ->assertSee('name="spam-token"', false)
        ->assertSee('data-field="'.config('spam.time_field').'"', false)
        ->assertSee('assets/js/whatsapp-click.js', false);
});

test('only the three school WhatsApp links are marked for counting', function () {
    foreach ([
        'website/browse-schools/partials/school-grid',
        'website/home/partials/school-directory',
        'website/school_profile/partials/sidebar',
    ] as $view) {
        expect(file_get_contents(resource_path("views/{$view}.blade.php")))->toContain('data-whatsapp-click-url');
    }

    foreach (['website/layout/header', 'website/partials/advertisement-board', 'website/videos/show'] as $view) {
        expect(file_get_contents(resource_path("views/{$view}.blade.php")))->not->toContain('data-whatsapp-click-url');
    }
});
