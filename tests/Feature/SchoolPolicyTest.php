<?php

// [SK-SEC-005 | 2026-12-17] SchoolPolicy: school-admin sirf apna school, super-admin sab

use App\Models\School;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('super-admin');
    Role::findOrCreate('school-admin');

    $make = fn (string $name) => School::create([
        'name' => $name,
        'address' => 'Test Address',
        'city' => 'Test City',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
    ]);
    $this->own = $make('Own School');
    $this->other = $make('Other School');

    // Edit page ko school ka admin user chahiye (bina user ke wo pehle se 500 deta hai)
    User::factory()->create(['school_id' => $this->other->id])->assignRole('school-admin');

    $this->schoolAdmin = User::factory()->create(['school_id' => $this->own->id]);
    $this->schoolAdmin->assignRole('school-admin');

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');
});

test('school admin can view and edit own school', function () {
    $this->actingAs($this->schoolAdmin);

    $this->get(route('schools.show', $this->own->id))->assertOk();
    $this->get(route('schools.edit', $this->own->id))->assertOk();
    expect($this->schoolAdmin->can('update', $this->own))->toBeTrue();
});

test('school admin cannot touch another school', function () {
    $this->actingAs($this->schoolAdmin);

    $this->get(route('schools.show', $this->other->id))->assertForbidden();
    $this->get(route('schools.edit', $this->other->id))->assertForbidden();
    $this->put(route('schools.update', $this->other->id), ['name' => 'Hacked'])->assertForbidden();
    $this->delete(route('schools.destroy', $this->other->id))->assertForbidden();

    expect($this->other->fresh()->name)->toBe('Other School');
});

test('school admin cannot create or delete schools', function () {
    $this->actingAs($this->schoolAdmin);

    $this->get(route('schools.create'))->assertForbidden();
    $this->post(route('schools.store'), [])->assertForbidden();
    $this->delete(route('schools.destroy', $this->own->id))->assertForbidden();

    expect(School::find($this->own->id))->not->toBeNull();
});

test('super admin can manage any school', function () {
    $this->actingAs($this->superAdmin);

    $this->get(route('schools.create'))->assertOk();
    $this->get(route('schools.show', $this->other->id))->assertOk();
    $this->get(route('schools.edit', $this->other->id))->assertOk();
    $this->delete(route('schools.destroy', $this->other->id))
        ->assertRedirect(route('schools.index'))
        ->assertSessionHas('success');

    expect(School::find($this->other->id))->toBeNull();
});
