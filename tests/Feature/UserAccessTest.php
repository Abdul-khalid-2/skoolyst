<?php

// [SK-SEC-011 | 2026-12-18] Users (dashboard): role whitelist, UserPolicy (403), null school_id school-admin, super-admin school_id null, updateStatus route hata

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('super-admin');
    Role::findOrCreate('school-admin');
    Role::findOrCreate('school-user');

    $make = fn (string $name, string $status = 'active') => School::create([
        'name' => $name,
        'address' => 'Test Address',
        'city' => 'Test City',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'status' => $status,
    ]);
    $this->own = $make('Own School');
    $this->other = $make('Other School');

    $this->admin = User::factory()->create(['school_id' => $this->own->id]);
    $this->admin->assignRole('school-admin');

    $this->ownUser = User::factory()->create(['school_id' => $this->own->id]);
    $this->ownUser->assignRole('school-user');

    $this->otherUser = User::factory()->create(['school_id' => $this->other->id]);
    $this->otherUser->assignRole('school-user');

    $this->super = User::factory()->create(['school_id' => null]);
    $this->super->assignRole('super-admin');

    $this->payload = fn (array $extra = []) => array_merge([
        'name' => 'Naya User',
        'email' => 'naya.user@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'school-user',
        'school_id' => $this->own->id,
    ], $extra);

    $this->updatePayload = fn (User $u, array $extra = []) => array_merge([
        'name' => $u->name,
        'email' => $u->email,
        'role' => 'school-user',
        'school_id' => $u->school_id,
    ], $extra);
});

test('school admin cannot create a user with super-admin role', function () {
    $this->actingAs($this->admin);

    $this->post(route('users.store'), ($this->payload)(['role' => 'super-admin']))
        ->assertSessionHasErrors('role');

    expect(User::where('email', 'naya.user@example.com')->exists())->toBeFalse();
});

test('school admin can create school-user and school-admin in own school', function () {
    $this->actingAs($this->admin);

    $this->post(route('users.store'), ($this->payload)(['role' => 'school-user']))
        ->assertSessionHasNoErrors();
    $this->post(route('users.store'), ($this->payload)(['email' => 'second.admin@example.com', 'role' => 'school-admin']))
        ->assertSessionHasNoErrors();

    $a = User::where('email', 'naya.user@example.com')->first();
    $b = User::where('email', 'second.admin@example.com')->first();
    expect($a->school_id)->toBe($this->own->id)
        ->and($a->hasRole('school-user'))->toBeTrue()
        ->and($b->school_id)->toBe($this->own->id)
        ->and($b->hasRole('school-admin'))->toBeTrue();
});

test('school admin cannot create a user for another school', function () {
    $this->actingAs($this->admin);

    $this->post(route('users.store'), ($this->payload)(['school_id' => $this->other->id]))
        ->assertSessionHasErrors('school_id');

    expect(User::where('email', 'naya.user@example.com')->exists())->toBeFalse();
});

test('school admin cannot promote himself or an own school user to super-admin', function () {
    $this->actingAs($this->admin);

    $this->put(route('users.update', $this->ownUser->id), ($this->updatePayload)($this->ownUser, ['role' => 'super-admin']))
        ->assertSessionHasErrors('role');
    $this->put(route('users.update', $this->admin->id), ($this->updatePayload)($this->admin, ['role' => 'super-admin']))
        ->assertSessionHasErrors('role');

    expect($this->ownUser->fresh()->hasRole('super-admin'))->toBeFalse()
        ->and($this->ownUser->fresh()->hasRole('school-user'))->toBeTrue()
        ->and($this->admin->fresh()->hasRole('super-admin'))->toBeFalse()
        ->and($this->admin->fresh()->hasRole('school-admin'))->toBeTrue();
});

test('school admin can change role of an own school user between school-user and school-admin', function () {
    $this->actingAs($this->admin);

    $this->put(route('users.update', $this->ownUser->id), ($this->updatePayload)($this->ownUser, ['role' => 'school-admin']))
        ->assertSessionHasNoErrors();
    expect($this->ownUser->fresh()->hasRole('school-admin'))->toBeTrue();

    $this->put(route('users.update', $this->ownUser->id), ($this->updatePayload)($this->ownUser, ['role' => 'school-user']))
        ->assertSessionHasNoErrors();
    expect($this->ownUser->fresh()->hasRole('school-user'))->toBeTrue();
});

test('school admin can view edit update and delete own school user', function () {
    $this->actingAs($this->admin);

    $this->get(route('users.show', $this->ownUser->id))->assertOk();
    $this->get(route('users.edit', $this->ownUser->id))->assertOk();
    $this->put(route('users.update', $this->ownUser->id), ($this->updatePayload)($this->ownUser, ['name' => 'Naya Naam']))
        ->assertRedirect(route('users.show', $this->ownUser->id));
    expect($this->ownUser->fresh()->name)->toBe('Naya Naam');

    $this->delete(route('users.destroy', $this->ownUser->id))->assertRedirect(route('users.index'));
    expect(User::find($this->ownUser->id))->toBeNull();
});

test('school admin cannot view edit change or delete a user of another school', function () {
    $this->actingAs($this->admin);
    $u = $this->otherUser;

    $this->get(route('users.show', $u->id))->assertForbidden();
    $this->get(route('users.edit', $u->id))->assertForbidden();
    $this->put(route('users.update', $u->id), ($this->updatePayload)($u, ['name' => 'Hacked']))->assertForbidden();
    $this->delete(route('users.destroy', $u->id))->assertForbidden();

    expect(User::find($u->id))->not->toBeNull()
        ->and($u->fresh()->name)->not->toBe('Hacked');
});

test('school admin cannot touch a super-admin even one assigned to own school', function () {
    $this->super->update(['school_id' => $this->own->id]);
    $this->actingAs($this->admin);

    $this->get(route('users.show', $this->super->id))->assertForbidden();
    $this->get(route('users.edit', $this->super->id))->assertForbidden();
    $this->put(route('users.update', $this->super->id), ($this->updatePayload)($this->super, ['role' => 'school-user']))->assertForbidden();
    $this->delete(route('users.destroy', $this->super->id))->assertForbidden();

    expect(User::find($this->super->id))->not->toBeNull()
        ->and($this->super->fresh()->hasRole('super-admin'))->toBeTrue();
});

test('school admin without a school cannot list create or touch platform users', function () {
    $noSchool = User::factory()->create(['school_id' => null]);
    $noSchool->assignRole('school-admin');
    $this->actingAs($noSchool);

    $this->get(route('users.index'))->assertForbidden();
    $this->get(route('users.create'))->assertForbidden();
    $this->post(route('users.store'), ($this->payload)(['school_id' => null]))->assertForbidden();
    $this->get(route('users.show', $this->super->id))->assertForbidden();
    $this->get(route('users.edit', $this->super->id))->assertForbidden();
    $this->put(route('users.update', $this->super->id), ($this->updatePayload)($this->super, ['role' => 'school-user']))->assertForbidden();
    $this->delete(route('users.destroy', $this->super->id))->assertForbidden();

    expect(User::find($this->super->id))->not->toBeNull()
        ->and($this->super->fresh()->hasRole('super-admin'))->toBeTrue();
});

test('role list for school admin has no super-admin in create edit and index', function () {
    $this->actingAs($this->admin);
    $names = fn ($roles) => $roles->pluck('name')->sort()->values()->all();

    $this->get(route('users.create'))->assertViewHas('roles', fn ($r) => $names($r) === ['school-admin', 'school-user']);
    $this->get(route('users.edit', $this->ownUser->id))->assertViewHas('roles', fn ($r) => $names($r) === ['school-admin', 'school-user']);
    $this->get(route('users.index'))->assertViewHas('roles', fn ($r) => $names($r) === ['school-admin', 'school-user']);
});

test('school admin list shows only own school users', function () {
    $this->actingAs($this->admin);

    $this->get(route('users.index'))->assertViewHas('users', function ($users) {
        $ids = $users->pluck('id')->all();

        return in_array($this->ownUser->id, $ids) && ! in_array($this->otherUser->id, $ids) && ! in_array($this->super->id, $ids);
    });
});

test('super admin can create any role and manage any user', function () {
    $this->actingAs($this->super);

    $this->post(route('users.store'), ($this->payload)(['role' => 'super-admin', 'school_id' => null]))
        ->assertSessionHasNoErrors();
    expect(User::where('email', 'naya.user@example.com')->first()->hasRole('super-admin'))->toBeTrue();

    $this->get(route('users.show', $this->otherUser->id))->assertOk();
    $this->get(route('users.edit', $this->otherUser->id))->assertOk();
    $this->put(route('users.update', $this->otherUser->id), ($this->updatePayload)($this->otherUser, ['role' => 'school-admin']))
        ->assertSessionHasNoErrors();
    expect($this->otherUser->fresh()->hasRole('school-admin'))->toBeTrue();

    $this->delete(route('users.destroy', $this->otherUser->id))->assertRedirect(route('users.index'));
    expect(User::find($this->otherUser->id))->toBeNull();
});

test('super admin cannot delete himself', function () {
    $this->actingAs($this->super);

    $this->delete(route('users.destroy', $this->super->id))->assertRedirect(route('users.index'));
    expect(User::find($this->super->id))->not->toBeNull();
});

test('super admin can remove the school of a user', function () {
    $this->actingAs($this->super);

    $this->put(route('users.update', $this->ownUser->id), ($this->updatePayload)($this->ownUser, ['school_id' => '']))
        ->assertSessionHasNoErrors();

    expect($this->ownUser->fresh()->school_id)->toBeNull();
});

test('super admin edit form keeps the school of a user whose school is inactive', function () {
    $inactive = School::create([
        'name' => 'Inactive School',
        'address' => 'Test Address',
        'city' => 'Test City',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'status' => 'inactive',
    ]);
    $u = User::factory()->create(['school_id' => $inactive->id]);
    $u->assignRole('school-user');
    $this->actingAs($this->super);

    $this->get(route('users.edit', $u->id))
        ->assertSee('<option value="'.$inactive->id.'" selected>', false);
});

test('fake user status route is gone', function () {
    expect(Route::has('users.update-status'))->toBeFalse();
});
