<?php

// [SK-SEC-010 | 2026-12-17] Reviews (dashboard): school-admin sirf apne school ki; branch check; bulk scope; redirect route

use App\Models\Review;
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

    $this->ownBranch = $this->own->branches()->create(['name' => 'Own Branch Zed', 'address' => 'A', 'city' => 'C', 'status' => 'active']);
    $this->otherBranch = $this->other->branches()->create(['name' => 'Other Branch Qux', 'address' => 'A', 'city' => 'C', 'status' => 'active']);

    $this->make = fn (School $school, string $text) => Review::create([
        'school_id' => $school->id,
        'review' => $text,
        'rating' => 4,
        'reviewer_name' => 'Tester',
        'status' => 'approved',
    ]);
    $this->ownReview = ($this->make)($this->own, 'Own school review text');
    $this->otherReview = ($this->make)($this->other, 'Other school review text');

    $this->payload = fn (array $extra = []) => array_merge([
        'review' => 'Updated review text here',
        'rating' => 5,
        'reviewer_name' => 'Tester',
        'status' => 'approved',
    ], $extra);

    $this->admin = User::factory()->create(['school_id' => $this->own->id]);
    $this->admin->assignRole('school-admin');
});

test('school admin cannot view edit change or delete another school review', function () {
    $this->actingAs($this->admin);
    $r = $this->otherReview;

    $this->get(route('reviews.show', $r->id))->assertForbidden();
    $this->get(route('reviews.edit', $r->id))->assertForbidden();
    $this->put(route('reviews.update', $r->id), ($this->payload)())->assertForbidden();
    $this->postJson(route('reviews.update-status', $r->id), ['status' => 'rejected'])->assertForbidden();
    $this->delete(route('reviews.destroy', $r->id))->assertForbidden();

    $fresh = $r->fresh();
    expect($fresh)->not->toBeNull()
        ->and($fresh->review)->toBe('Other school review text')
        ->and($fresh->status->value)->toBe('approved');
});

test('school admin can manage own reviews and is redirected to the reviews list', function () {
    $this->actingAs($this->admin);
    $r = $this->ownReview;

    $this->get(route('reviews.show', $r->id))->assertOk();
    $this->get(route('reviews.edit', $r->id))->assertOk();
    $this->put(route('reviews.update', $r->id), ($this->payload)())->assertRedirect(route('reviews.index'));
    expect($r->fresh()->review)->toBe('Updated review text here');

    $this->postJson(route('reviews.update-status', $r->id), ['status' => 'rejected'])
        ->assertOk()->assertJson(['success' => true]);

    $this->post(route('reviews.store'), ($this->payload)([
        'school_id' => $this->own->id, 'branch_id' => $this->ownBranch->id,
    ]))->assertSessionHasNoErrors()->assertRedirect(route('reviews.index'));

    $this->delete(route('reviews.destroy', $r->id))->assertRedirect(route('reviews.index'));
    expect(Review::find($r->id))->toBeNull();
});

test('school admin cannot create review for another school or with another school branch', function () {
    $this->actingAs($this->admin);

    $this->post(route('reviews.store'), ($this->payload)(['school_id' => $this->other->id]))->assertForbidden();
    $this->post(route('reviews.store'), ($this->payload)([
        'school_id' => $this->own->id, 'branch_id' => $this->otherBranch->id,
    ]))->assertSessionHasErrors('branch_id');

    expect(Review::count())->toBe(2);
});

test('bulk action only touches reviews of own school', function () {
    $this->actingAs($this->admin);

    $this->post(route('reviews.bulk-action'), [
        'action' => 'delete',
        'reviews' => [$this->ownReview->id, $this->otherReview->id],
    ])->assertRedirect(route('reviews.index'));

    expect(Review::find($this->ownReview->id))->toBeNull()
        ->and(Review::find($this->otherReview->id))->not->toBeNull();
});

test('school admin without a school changes no reviews', function () {
    $loose = User::factory()->create(['school_id' => null]);
    $loose->assignRole('school-admin');
    $this->actingAs($loose);

    $this->put(route('reviews.update', $this->ownReview->id), ($this->payload)())->assertForbidden();
    $this->post(route('reviews.bulk-action'), [
        'action' => 'delete',
        'reviews' => [$this->ownReview->id, $this->otherReview->id],
    ]);

    expect(Review::count())->toBe(2);
});

test('school admin does not get branch names of another school in the list filter', function () {
    $this->actingAs($this->admin);

    $this->get(route('reviews.index', ['school_id' => $this->other->id]))
        ->assertOk()
        ->assertDontSee('Other Branch Qux');
});

test('super admin can see and change reviews of any school', function () {
    $super = User::factory()->create();
    $super->assignRole('super-admin');
    $this->actingAs($super);

    $this->get(route('reviews.index'))->assertOk()
        ->assertSee('Own school review text')
        ->assertSee('Other school review text');
    $this->get(route('reviews.show', $this->otherReview->id))->assertOk();
    $this->put(route('reviews.update', $this->otherReview->id), ($this->payload)())
        ->assertRedirect(route('reviews.index'));
});
