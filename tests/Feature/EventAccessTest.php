<?php

// [SK-SEC-007 | 2026-12-17] Events aur branches API: school-admin sirf apna school

use App\Models\Event;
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

    $this->data = fn (School $school, array $extra = []) => array_merge([
        'school_id' => $school->id,
        'event_name' => 'Sports Day',
        'event_description' => 'Test',
        'event_date' => '2027-01-10',
        'event_location' => 'Ground',
    ], $extra);
    $this->ownEvent = Event::create(($this->data)($this->own));
    $this->otherEvent = Event::create(($this->data)($this->other));

    $this->admin = User::factory()->create(['school_id' => $this->own->id]);
    $this->admin->assignRole('school-admin');
    $this->actingAs($this->admin);
});

test('school admin cannot touch another school event', function () {
    $id = $this->otherEvent->id;

    $this->get(route('events.show', $id))->assertForbidden();
    $this->get(route('events.edit', $id))->assertForbidden();
    $this->put(route('events.update', $id), ($this->data)($this->own))->assertForbidden();
    $this->put(route('events.update_status', $id), ['status' => false])->assertForbidden();
    $this->delete(route('events.destroy', $id))->assertForbidden();

    expect($this->otherEvent->fresh()->school_id)->toEqual($this->other->id);
});

test('school admin cannot create or move events into another school', function () {
    $this->post(route('events.store'), ($this->data)($this->other))->assertForbidden();
    $this->put(route('events.update', $this->ownEvent->id), ($this->data)($this->other))->assertForbidden();

    expect(Event::count())->toBe(2)
        ->and($this->ownEvent->fresh()->school_id)->toEqual($this->own->id);
});

test('event branch must belong to the event school', function () {
    $branch = $this->other->branches()->create(['name' => 'B', 'address' => 'A', 'city' => 'C']);

    $this->post(route('events.store'), ($this->data)($this->own, ['branch_id' => $branch->id]))
        ->assertSessionHasErrors('branch_id');
});

test('school admin can manage own events', function () {
    $this->post(route('events.store'), ($this->data)($this->own))->assertRedirect(route('events.index'));
    $this->put(route('events.update', $this->ownEvent->id), ($this->data)($this->own, ['event_name' => 'Updated']))
        ->assertRedirect(route('events.index'));
    $this->delete(route('events.destroy', $this->ownEvent->id))->assertRedirect(route('events.index'));
});

test('branches api is limited to own school', function () {
    $this->getJson("/api/schools/{$this->own->id}/branches")->assertOk();
    $this->getJson("/api/schools/{$this->other->id}/branches")->assertForbidden();
});
