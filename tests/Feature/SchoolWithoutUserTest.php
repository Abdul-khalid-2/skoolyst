<?php

// [SK-SEC-008 | 2026-12-17] Bina user wale school: edit page 500 nahi, aur update se default password wala user nahi banta

use App\Models\Curriculum;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('super-admin');
    Role::findOrCreate('school-admin');

    $this->orphan = School::create([
        'name' => 'Orphan School',
        'address' => 'Test Address',
        'city' => 'Test City',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
    ]);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');
});

function orphanUpdatePayload(array $extra = []): array
{
    $curriculum = Curriculum::firstOrCreate(['code' => 'T'], ['name' => 'Test']);

    return array_merge([
        'name' => 'Orphan School',
        'address' => 'Test Address',
        'city' => 'Test City',
        'admin-name' => 'New Admin',
        'admin-email' => 'new-admin@example.com',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'fee_structure_type' => 'fixed',
        'curriculum_ids' => [$curriculum->id],
        'status' => 'active',
        'visibility' => 'private',
    ], $extra);
}

test('edit page of a school without user renders', function () {
    $this->actingAs($this->superAdmin)
        ->get(route('schools.edit', $this->orphan->id))
        ->assertOk();
});

test('update without password does not create a user for a school without user', function () {
    $this->actingAs($this->superAdmin)
        ->put(route('schools.update', $this->orphan->id), orphanUpdatePayload())
        ->assertSessionHasErrors('password');

    expect(User::where('school_id', $this->orphan->id)->exists())->toBeFalse();
    expect(User::where('email', 'new-admin@example.com')->exists())->toBeFalse();
});

test('update with password creates school admin with that password', function () {
    $this->actingAs($this->superAdmin)
        ->put(route('schools.update', $this->orphan->id), orphanUpdatePayload([
            'password' => 'Str0ng-pass-1',
            'password_confirmation' => 'Str0ng-pass-1',
        ]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $user = User::where('school_id', $this->orphan->id)->first();
    expect($user)->not->toBeNull()
        ->and($user->hasRole('school-admin'))->toBeTrue()
        ->and(Hash::check('Str0ng-pass-1', $user->password))->toBeTrue()
        ->and(Hash::check('default123', $user->password))->toBeFalse();
});
