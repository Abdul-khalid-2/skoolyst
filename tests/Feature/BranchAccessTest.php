<?php

// [SK-SEC-006 | 2026-12-17] BranchController: school-admin sirf apne school ki branches/images, delete ka sahi order aur disk

use App\Models\Branch;
use App\Models\BranchImage;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('website');

    Role::findOrCreate('super-admin');
    Role::findOrCreate('school-admin');

    $makeSchool = fn (string $name) => School::create([
        'name' => $name,
        'address' => 'Test Address',
        'city' => 'Test City',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
    ]);
    $this->own = $makeSchool('Own School');
    $this->other = $makeSchool('Other School');

    $makeBranch = fn (School $school, string $name, bool $main) => Branch::create([
        'school_id' => $school->id,
        'name' => $name,
        'address' => 'Branch Address',
        'city' => 'Test City',
        'is_main_branch' => $main,
        'status' => 'active',
    ]);
    $this->ownBranch = $makeBranch($this->own, 'Own Main', true);
    $this->ownSecond = $makeBranch($this->own, 'Own Second', false);
    $this->otherBranch = $makeBranch($this->other, 'Other Main', true);

    $makeImage = function (Branch $branch, string $path) {
        Storage::disk('website')->put($path, 'x');

        return BranchImage::create([
            'uuid' => (string) Str::uuid(),
            'branch_id' => $branch->id,
            'image_path' => $path,
            'image_name' => 'img',
            'image_unique_name' => basename($path),
            'title' => 'img',
            'type' => 'gallery',
            'sort_order' => 1,
            'status' => 'active',
        ]);
    };
    $this->ownImage = $makeImage($this->ownSecond, 'school/own/second.webp');
    $this->otherImage = $makeImage($this->otherBranch, 'school/other/main.webp');

    $this->schoolAdmin = User::factory()->create(['school_id' => $this->own->id]);
    $this->schoolAdmin->assignRole('school-admin');

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');
});

test('school admin can view and manage branches of own school', function () {
    $this->actingAs($this->schoolAdmin);

    $this->get(route('schools.branches.index', $this->own))->assertOk();
    $this->get(route('schools.branches.show', [$this->own, $this->ownBranch]))->assertOk();
    $this->get(route('schools.branches.edit', [$this->own, $this->ownBranch]))->assertOk();
    $this->get(route('schools.branches.images.index', [$this->own, $this->ownSecond]))->assertOk();
    $this->getJson(route('schools.branches.getImageStats', [$this->own, $this->ownSecond]))->assertOk();

    $this->post(route('schools.branches.store', $this->own), [
        'name' => 'New Branch', 'address' => 'Addr', 'city' => 'City',
    ])->assertRedirect(route('schools.branches.index', $this->own));
    expect(Branch::where('school_id', $this->own->id)->where('name', 'New Branch')->exists())->toBeTrue();
});

test('school admin cannot view or change branches of another school', function () {
    $this->actingAs($this->schoolAdmin);
    $o = $this->other;
    $b = $this->otherBranch;
    $i = $this->otherImage;

    $this->get(route('schools.branches.index', $o))->assertForbidden();
    $this->get(route('schools.branches.create', $o))->assertForbidden();
    $this->post(route('schools.branches.store', $o), ['name' => 'Evil', 'address' => 'A', 'city' => 'C'])->assertForbidden();
    $this->get(route('schools.branches.show', [$o, $b]))->assertForbidden();
    $this->get(route('schools.branches.edit', [$o, $b]))->assertForbidden();
    $this->put(route('schools.branches.update', [$o, $b]), [
        'name' => 'Hacked', 'address' => 'A', 'city' => 'C', 'status' => 'active',
    ])->assertForbidden();
    $this->delete(route('schools.branches.destroy', [$o, $b]))->assertForbidden();

    $this->get(route('schools.branches.images.index', [$o, $b]))->assertForbidden();
    $this->getJson(route('schools.branches.getImageStats', [$o, $b]))->assertForbidden();
    $this->putJson(route('schools.branches.images.update', [$o, $b, $i]), ['type' => 'banner'])->assertForbidden();
    $this->postJson(route('schools.branches.images.reorder', [$o, $b]), ['order' => [$i->id]])->assertForbidden();
    $this->deleteJson(route('schools.branches.images.destroy', [$o, $b, $i]))->assertForbidden();

    expect($b->fresh()->name)->toBe('Other Main');
    expect(Branch::where('name', 'Evil')->exists())->toBeFalse();
    expect(BranchImage::find($i->id))->not->toBeNull();
    Storage::disk('website')->assertExists('school/other/main.webp');
});

test('school admin without a school gets forbidden', function () {
    $loose = User::factory()->create(['school_id' => null]);
    $loose->assignRole('school-admin');
    $this->actingAs($loose);

    $this->get(route('schools.branches.index', $this->own))->assertForbidden();
});

test('super admin can manage branches of any school', function () {
    $this->actingAs($this->superAdmin);

    $this->get(route('schools.branches.index', $this->other))->assertOk();
    $this->get(route('schools.branches.show', [$this->other, $this->otherBranch]))->assertOk();
    $this->getJson(route('schools.branches.getImageStats', [$this->other, $this->otherBranch]))->assertOk();
});

test('delete refused for only main branch keeps images and files', function () {
    $this->actingAs($this->superAdmin);

    $this->delete(route('schools.branches.destroy', [$this->other, $this->otherBranch]))
        ->assertSessionHas('error');

    expect(Branch::find($this->otherBranch->id))->not->toBeNull();
    expect(BranchImage::find($this->otherImage->id))->not->toBeNull();
    Storage::disk('website')->assertExists('school/other/main.webp');
});

test('delete removes branch records and files from website disk', function () {
    $this->actingAs($this->schoolAdmin);

    $this->delete(route('schools.branches.destroy', [$this->own, $this->ownSecond]))
        ->assertRedirect(route('schools.branches.index', $this->own));

    expect(Branch::find($this->ownSecond->id))->toBeNull();
    expect(BranchImage::find($this->ownImage->id))->toBeNull();
    Storage::disk('website')->assertMissing('school/own/second.webp');
});
