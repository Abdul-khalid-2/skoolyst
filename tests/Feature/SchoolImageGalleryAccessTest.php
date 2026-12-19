<?php

// [SK-SEC-013 | 2026-12-19] SchoolImageGalleryController: SchoolImageGalleryPolicy + SchoolPolicy, school-admin sirf apne school ki images, null school_id 403
// Note: routes/web.php mein `school-image-galleries` routes commented-out hain, is liye test wohi URIs khud register karta hai.

use App\Http\Controllers\SchoolImageGalleryController;
use App\Models\School;
use App\Models\SchoolImageGallery;
use App\Models\User;
use App\Services\ImageWebpService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('website');

    Route::middleware(['web', 'auth'])->prefix('school-image-galleries')->group(function () {
        Route::get('/', [SchoolImageGalleryController::class, 'index']);
        Route::post('/', [SchoolImageGalleryController::class, 'store']);
        Route::get('/{schoolImageGallery}', [SchoolImageGalleryController::class, 'show']);
        Route::put('/{schoolImageGallery}', [SchoolImageGalleryController::class, 'update']);
        Route::delete('/{schoolImageGallery}', [SchoolImageGalleryController::class, 'destroy']);
    });

    Role::findOrCreate('super-admin');
    Role::findOrCreate('school-admin');

    $make = fn (string $name) => School::create([
        'name' => $name,
        'address' => 'Test Address',
        'city' => 'Test City',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'status' => 'active',
    ]);
    $this->own = $make('Own School');
    $this->other = $make('Other School');

    $this->admin = User::factory()->create(['school_id' => $this->own->id]);
    $this->admin->assignRole('school-admin');

    $this->nullAdmin = User::factory()->create(['school_id' => null]);
    $this->nullAdmin->assignRole('school-admin');

    $this->super = User::factory()->create(['school_id' => null]);
    $this->super->assignRole('super-admin');

    $this->makeImage = function (School $school, string $name, string $status = 'active') {
        $path = 'school/'.Str::slug($school->name).'/gallery/'.Str::uuid().'.webp';
        Storage::disk('website')->put($path, 'x');

        return SchoolImageGallery::create([
            'school_id' => $school->id,
            'image_path' => $path,
            'image_name' => $name,
            'image_unique_name' => basename($path),
            'status' => $status,
        ]);
    };
    $this->ownImage = ($this->makeImage)($this->own, 'Own Image');
    $this->ownInactive = ($this->makeImage)($this->own, 'Own Inactive', 'inactive');
    $this->otherImage = ($this->makeImage)($this->other, 'Other Image');

    $this->canUpload = ImageWebpService::hasImageProcessor() && function_exists('imagewebp');
});

// ---- index ----

test('school admin lists only active images of own school', function () {
    $this->actingAs($this->admin);

    $names = collect($this->getJson('/school-image-galleries?school_id='.$this->own->id)->assertOk()->json('images'))->pluck('image_name');
    expect($names->all())->toBe(['Own Image']);
});

test('school admin cannot list images of another school', function () {
    $this->actingAs($this->admin);

    $this->getJson('/school-image-galleries?school_id='.$this->other->id)->assertForbidden();
});

test('school id is required for the index', function () {
    $this->actingAs($this->admin);

    $this->getJson('/school-image-galleries')->assertStatus(422);
});

test('super admin can list images of any school', function () {
    $this->actingAs($this->super);

    $this->getJson('/school-image-galleries?school_id='.$this->other->id)->assertOk()->assertJsonCount(1, 'images');
});

// ---- show / update / destroy ----

test('school admin can show update and delete own image', function () {
    $this->actingAs($this->admin);
    $i = $this->ownImage;

    $this->getJson('/school-image-galleries/'.$i->id)->assertOk();

    $this->putJson('/school-image-galleries/'.$i->id, ['image_name' => 'Naya Naam', 'status' => 'inactive'])->assertOk();
    expect($i->fresh()->image_name)->toBe('Naya Naam')
        ->and($i->fresh()->status->value)->toBe('inactive');

    $this->deleteJson('/school-image-galleries/'.$i->id)->assertOk();
    expect(SchoolImageGallery::find($i->id))->toBeNull();
    Storage::disk('website')->assertMissing($i->image_path);
});

test('update ignores school_id in the payload', function () {
    $this->actingAs($this->admin);

    $this->putJson('/school-image-galleries/'.$this->ownImage->id, [
        'image_name' => 'Same School', 'status' => 'active', 'school_id' => $this->other->id,
    ])->assertOk();

    expect($this->ownImage->fresh()->school_id)->toBe($this->own->id);
});

test('school admin cannot show update or delete an image of another school', function () {
    $this->actingAs($this->admin);
    $i = $this->otherImage;

    $this->getJson('/school-image-galleries/'.$i->id)->assertForbidden();
    $this->putJson('/school-image-galleries/'.$i->id, ['image_name' => 'Hacked', 'status' => 'inactive'])->assertForbidden();
    $this->deleteJson('/school-image-galleries/'.$i->id)->assertForbidden();

    $fresh = $i->fresh();
    expect($fresh)->not->toBeNull()
        ->and($fresh->image_name)->toBe('Other Image')
        ->and($fresh->status->value)->toBe('active');
    Storage::disk('website')->assertExists($i->image_path);
});

test('super admin can show update and delete any image', function () {
    $this->actingAs($this->super);
    $i = $this->otherImage;

    $this->getJson('/school-image-galleries/'.$i->id)->assertOk();
    $this->putJson('/school-image-galleries/'.$i->id, ['image_name' => 'Super Edit', 'status' => 'active'])->assertOk();
    expect($i->fresh()->image_name)->toBe('Super Edit');

    $this->deleteJson('/school-image-galleries/'.$i->id)->assertOk();
    expect(SchoolImageGallery::find($i->id))->toBeNull();
    Storage::disk('website')->assertMissing($i->image_path);
});

// ---- store ----

test('school admin cannot upload to another school', function () {
    $this->actingAs($this->admin);

    $this->postJson('/school-image-galleries', [
        'school_id' => $this->other->id,
        'image_name' => 'Hack Upload',
        'image_file' => UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg'),
    ])->assertForbidden();

    expect(SchoolImageGallery::where('image_name', 'Hack Upload')->exists())->toBeFalse();
});

test('school admin can upload to own school', function () {
    if (! $this->canUpload) {
        $this->markTestSkipped('Image processor (GD/webp) maujood nahi');
    }
    $this->actingAs($this->admin);

    $this->postJson('/school-image-galleries', [
        'school_id' => $this->own->id,
        'image_name' => 'Mera Upload',
        'image_file' => UploadedFile::fake()->image('a.jpg', 60, 60),
    ])->assertOk();

    $img = SchoolImageGallery::where('image_name', 'Mera Upload')->first();
    expect($img)->not->toBeNull()->and($img->school_id)->toBe($this->own->id);
    Storage::disk('website')->assertExists($img->image_path);
});

test('super admin can upload to any school', function () {
    if (! $this->canUpload) {
        $this->markTestSkipped('Image processor (GD/webp) maujood nahi');
    }
    $this->actingAs($this->super);

    $this->postJson('/school-image-galleries', [
        'school_id' => $this->other->id,
        'image_name' => 'Super Upload',
        'image_file' => UploadedFile::fake()->image('a.jpg', 60, 60),
    ])->assertOk();

    expect(SchoolImageGallery::where('image_name', 'Super Upload')->first()->school_id)->toBe($this->other->id);
});

// ---- null school_id school-admin ----

test('school admin with null school_id gets 403 everywhere', function () {
    $this->actingAs($this->nullAdmin);

    $this->getJson('/school-image-galleries?school_id='.$this->own->id)->assertForbidden();
    $this->postJson('/school-image-galleries', [
        'school_id' => $this->own->id,
        'image_name' => 'Null Upload',
        'image_file' => UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg'),
    ])->assertForbidden();
    $this->getJson('/school-image-galleries/'.$this->ownImage->id)->assertForbidden();
    $this->putJson('/school-image-galleries/'.$this->ownImage->id, ['image_name' => 'Hacked', 'status' => 'inactive'])->assertForbidden();
    $this->deleteJson('/school-image-galleries/'.$this->ownImage->id)->assertForbidden();

    expect($this->ownImage->fresh()->image_name)->toBe('Own Image')
        ->and(SchoolImageGallery::where('image_name', 'Null Upload')->exists())->toBeFalse();
});
