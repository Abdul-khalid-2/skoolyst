<?php

// [SK-SEC-009 | 2026-12-17] Announcements: school-admin sirf apne school ke; school_id/branch mass-assignment band

use App\Models\Announcement;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('website');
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

    $this->ownBranch = $this->own->branches()->create(['name' => 'Own B', 'address' => 'A', 'city' => 'C', 'status' => 'active']);
    $this->otherBranch = $this->other->branches()->create(['name' => 'Other B', 'address' => 'A', 'city' => 'C', 'status' => 'active']);

    $this->ownAnn = Announcement::create(['school_id' => $this->own->id, 'title' => 'Own', 'content' => '<p>x</p>', 'status' => 'published']);
    $this->otherAnn = Announcement::create(['school_id' => $this->other->id, 'title' => 'Other', 'content' => '<p>x</p>', 'status' => 'published']);

    $this->data = fn (array $extra = []) => array_merge(['title' => 'Updated', 'content' => '<p>new</p>'], $extra);

    $this->admin = User::factory()->create(['school_id' => $this->own->id]);
    $this->admin->assignRole('school-admin');
});

test('school admin cannot view edit change or delete another school announcement', function () {
    $this->actingAs($this->admin);
    $uuid = $this->otherAnn->uuid;

    $this->get(route('announcements.show', $uuid))->assertForbidden();
    $this->get(route('announcements.edit', $uuid))->assertForbidden();
    $this->put(route('announcements.update', $uuid), ($this->data)())->assertForbidden();
    $this->delete(route('announcements.destroy', $uuid))->assertForbidden();

    $fresh = $this->otherAnn->fresh();
    expect($fresh)->not->toBeNull()
        ->and($fresh->title)->toBe('Other')
        ->and($fresh->school_id)->toEqual($this->other->id);
});

test('school admin can manage own announcements', function () {
    $this->actingAs($this->admin);
    $uuid = $this->ownAnn->uuid;

    $this->get(route('announcements.show', $uuid))->assertOk();
    $this->get(route('announcements.edit', $uuid))->assertOk();
    $this->post(route('announcements.store'), ($this->data)(['branch_id' => $this->ownBranch->id]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('announcements.index'));
    $this->put(route('announcements.update', $uuid), ($this->data)())->assertRedirect(route('announcements.index'));
    $this->delete(route('announcements.destroy', $uuid))->assertRedirect(route('announcements.index'));

    expect(Announcement::where('uuid', $uuid)->exists())->toBeFalse()
        ->and(Announcement::where('school_id', $this->own->id)->where('title', 'Updated')->count())->toBe(1);
});

test('update cannot move announcement to another school or set protected fields', function () {
    $this->actingAs($this->admin);

    $this->put(route('announcements.update', $this->ownAnn->uuid), ($this->data)([
        'school_id' => $this->other->id,
        'view_count' => 9999,
        'slug' => 'hacked',
    ]))->assertRedirect(route('announcements.index'));

    $fresh = $this->ownAnn->fresh();
    expect($fresh->title)->toBe('Updated')
        ->and($fresh->school_id)->toEqual($this->own->id)
        ->and($fresh->slug)->not->toBe('hacked')
        ->and((int) $fresh->view_count)->not->toBe(9999);
});

test('store ignores school_id and rejects branch of another school', function () {
    $this->actingAs($this->admin);

    $this->post(route('announcements.store'), ($this->data)(['branch_id' => $this->otherBranch->id]))
        ->assertSessionHasErrors('branch_id');
    $this->put(route('announcements.update', $this->ownAnn->uuid), ($this->data)(['branch_id' => $this->otherBranch->id]))
        ->assertSessionHasErrors('branch_id');

    $this->post(route('announcements.store'), ($this->data)(['school_id' => $this->other->id, 'title' => 'Mine']))
        ->assertRedirect(route('announcements.index'));

    expect(Announcement::where('title', 'Mine')->first()->school_id)->toEqual($this->own->id)
        ->and(Announcement::where('school_id', $this->other->id)->count())->toBe(1);
});

test('super admin can view and update any announcement', function () {
    $super = User::factory()->create();
    $super->assignRole('super-admin');
    $this->actingAs($super);

    $this->get(route('announcements.show', $this->otherAnn->uuid))->assertOk();
    $this->put(route('announcements.update', $this->otherAnn->uuid), ($this->data)())
        ->assertRedirect(route('announcements.index'));

    expect($this->otherAnn->fresh()->school_id)->toEqual($this->other->id);
});
