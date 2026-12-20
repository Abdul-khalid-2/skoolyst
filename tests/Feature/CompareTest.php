<?php

// [SK-FIX-001 | 2026-12-20] /compare ka 500: kaun si surat mein page girta hai, test se dikhana

use App\Models\School;

function compareSchool(array $overrides = []): School
{
    return School::create(array_merge([
        'name' => 'Compare Test School',
        'address' => 'Test Address',
        'city' => 'Karachi',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'status' => 'active',
        'visibility' => 'public',
    ], $overrides));
}

test('compare page opens with no query and no schools', function () {
    $this->get(route('compare.index'))->assertOk();
});

test('compare page opens with only one school picked', function () {
    $a = compareSchool(['name' => 'School A']);

    $this->get(route('compare.index', ['schools' => $a->uuid]))->assertOk();
});

test('compare page opens with unknown uuids', function () {
    $this->get(route('compare.index', ['schools' => 'nahi-hai-1,nahi-hai-2']))->assertOk();
});

test('compare page ignores inactive and private schools', function () {
    $a = compareSchool(['name' => 'School A']);
    $b = compareSchool(['name' => 'School B', 'status' => 'inactive']);
    $c = compareSchool(['name' => 'School C', 'visibility' => 'private']);

    $this->get(route('compare.index', ['schools' => "{$a->uuid},{$b->uuid},{$c->uuid}"]))
        ->assertOk()
        ->assertDontSee('School B')
        ->assertDontSee('School C');
});

test('compare page works for schools with nothing optional filled in', function () {
    $a = compareSchool(['name' => 'School A']);
    $b = compareSchool(['name' => 'School B']);

    $this->get(route('compare.index', ['schools' => "{$a->uuid},{$b->uuid}"]))
        ->assertOk()
        ->assertSee('Not disclosed');
});

test('compare page works for schools with fixed fee structure', function () {
    $a = compareSchool(['name' => 'School A', 'fee_structure_type' => 'fixed', 'regular_fees' => 5000]);
    $b = compareSchool(['name' => 'School B', 'fee_structure_type' => 'fixed', 'regular_fees' => 7000]);

    $this->get(route('compare.index', ['schools' => "{$a->uuid},{$b->uuid}"]))
        ->assertOk()
        ->assertSee('PKR 5,000');
});

test('compare page works for schools with class wise fee structure', function () {
    $a = compareSchool(['name' => 'School A', 'fee_structure_type' => 'class_wise']);
    $b = compareSchool(['name' => 'School B', 'fee_structure_type' => 'class_wise']);

    $this->get(route('compare.index', ['schools' => "{$a->uuid},{$b->uuid}"]))->assertOk();
});

// [SK-FEAT-001 | 2026-12-20] compare mein max 4 schools: 4 theek, 5 par server error (422), UI mein limit ka nishan

test('compare page allows exactly four schools', function () {
    $uuids = collect(range(1, 4))->map(fn ($i) => compareSchool(['name' => "School {$i}"])->uuid);

    $this->get(route('compare.index', ['schools' => $uuids->implode(',')]))
        ->assertOk()
        ->assertSee('School 1')
        ->assertSee('School 4');
});

test('compare page rejects five schools with 422 and shows no comparison table', function () {
    $uuids = collect(range(1, 5))->map(fn ($i) => compareSchool(['name' => "School {$i}"])->uuid);

    $this->get(route('compare.index', ['schools' => $uuids->implode(',')]))
        ->assertStatus(422)
        ->assertSee('at most 4 schools')
        ->assertDontSee('compare-table', false)
        ->assertDontSee('Compare School 1 vs');
});

test('compare page counts the same school repeated only once', function () {
    $uuids = collect(range(1, 4))->map(fn ($i) => compareSchool(['name' => "School {$i}"])->uuid);
    $withRepeats = $uuids->concat($uuids)->implode(',');

    $this->get(route('compare.index', ['schools' => $withRepeats]))->assertOk();
});

test('compare page rejects many fake uuids before touching the database for schools', function () {
    $fake = collect(range(1, 50))->map(fn ($i) => "fake-{$i}")->implode(',');

    $this->get(route('compare.index', ['schools' => $fake]))->assertStatus(422);
});

test('compare form tells the browser the limit so extra checkboxes can be disabled', function () {
    compareSchool(['name' => 'School A']);

    $this->get(route('compare.index'))
        ->assertOk()
        ->assertSee('data-max-schools="4"', false)
        ->assertSee('0 of 4 selected');
});

// [SK-UI-001 | 2026-12-20] /compare ka UI: table headers, inline error (alert() nahi), breadcrumb CSS, site ka rang

test('compare table has column headers with the school names and a caption', function () {
    $a = compareSchool(['name' => 'School A']);
    $b = compareSchool(['name' => 'School B']);

    $html = $this->get(route('compare.index', ['schools' => "{$a->uuid},{$b->uuid}"]))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('<thead>')
        ->and(substr_count($html, 'scope="col"'))->toBe(3)
        ->and($html)->toContain('Side-by-side comparison of the selected schools');
});

test('compare form has an inline error box and the script does not use alert', function () {
    compareSchool(['name' => 'School A']);

    $html = $this->get(route('compare.index'))->assertOk()->getContent();

    expect($html)->toContain('id="compareClientError"')
        ->and($html)->toContain('compare-selector-footer')
        ->and($html)->not->toContain('alert(');
});

test('compare css styles its own breadcrumb and uses the site primary colour not bootstrap blue', function () {
    $css = file_get_contents(public_path('assets/css/compare.css'));

    expect($css)->toContain('.school-profile-breadcrumb .breadcrumb-list')
        ->and($css)->toContain('var(--color-primary')
        ->and($css)->not->toContain('#0d6efd')
        ->and($css)->toContain('position: sticky');
});
