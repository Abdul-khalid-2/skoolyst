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
