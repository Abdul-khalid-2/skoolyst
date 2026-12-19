<?php

// [SK-SEC-012 | 2026-12-18] Videos + VideoCategories (dashboard): VideoPolicy, VideoCategoryPolicy, is_featured sirf super-admin, super-admin school_id, null school_id school-admin 403

use App\Models\School;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCategory;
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

    $this->category = VideoCategory::create(['name' => 'Cat Ek', 'slug' => 'cat-ek', 'status' => 'active']);

    $this->makeVideo = fn (?School $school, User $owner, string $title, bool $featured = false) => Video::create([
        'user_id' => $owner->id,
        'school_id' => $school?->id,
        'title' => $title,
        'embed_video_link' => '<iframe src="https://example.com/embed"></iframe>',
        'status' => 'published',
        'is_approved' => true,
        'is_featured' => $featured,
    ]);
    $this->ownVideo = ($this->makeVideo)($this->own, $this->admin, 'Own School Video');
    $this->otherVideo = ($this->makeVideo)($this->other, $this->super, 'Other School Video');
    $this->nullVideo = ($this->makeVideo)(null, $this->super, 'No School Video');

    $this->payload = fn (array $extra = []) => array_merge([
        'title' => 'Naya Title',
        // [SK-SEC-020b | 2026-12-19] Validation ab sirf YouTube iframe maanti hai
        'embed_video_link' => '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
        'status' => 'published',
    ], $extra);
});

// ---- VideoCategory ----

test('school admin cannot touch video categories at all', function () {
    $this->actingAs($this->admin);
    $c = $this->category;

    $this->get(route('video-categories.index'))->assertForbidden();
    $this->post(route('video-categories.store'), ['name' => 'Hack Cat', 'status' => 'active'])->assertForbidden();
    $this->get(route('video-categories.edit', $c->id))->assertForbidden();
    $this->put(route('video-categories.update', $c->id), ['name' => 'Hacked', 'status' => 'active'])->assertForbidden();
    $this->post(route('video-categories.bulk.action'), ['action' => 'deactivate', 'ids' => [$c->id]])->assertForbidden();
    $this->postJson(route('video-categories.update.sort'), ['categories' => [['id' => $c->id, 'sort_order' => 9]]])->assertForbidden();
    $this->delete(route('video-categories.destroy', $c->id))->assertForbidden();

    $fresh = $c->fresh();
    expect($fresh)->not->toBeNull()
        ->and($fresh->name)->toBe('Cat Ek')
        ->and($fresh->status->value)->toBe('active')
        ->and($fresh->sort_order)->toBe(0)
        ->and(VideoCategory::where('name', 'Hack Cat')->exists())->toBeFalse();
});

test('null school admin also gets 403 on video categories', function () {
    $this->actingAs($this->nullAdmin);

    $this->get(route('video-categories.index'))->assertForbidden();
    $this->post(route('video-categories.bulk.action'), ['action' => 'deactivate', 'ids' => [$this->category->id]])->assertForbidden();
    expect($this->category->fresh()->status->value)->toBe('active');
});

test('super admin can manage video categories', function () {
    $this->actingAs($this->super);
    $c = $this->category;

    $this->get(route('video-categories.index'))->assertOk();
    $this->post(route('video-categories.store'), ['name' => 'Cat Do', 'status' => 'active'])->assertRedirect();
    expect(VideoCategory::where('name', 'Cat Do')->exists())->toBeTrue();

    $this->put(route('video-categories.update', $c->id), ['name' => 'Cat Ek Naya', 'status' => 'active'])->assertRedirect();
    expect($c->fresh()->name)->toBe('Cat Ek Naya');

    $this->post(route('video-categories.bulk.action'), ['action' => 'deactivate', 'ids' => [$c->id]])->assertRedirect();
    expect($c->fresh()->status->value)->toBe('inactive');

    $this->postJson(route('video-categories.update.sort'), ['categories' => [['id' => $c->id, 'sort_order' => 7]]])->assertOk();
    expect($c->fresh()->sort_order)->toBe(7);

    $spare = VideoCategory::create(['name' => 'Spare', 'slug' => 'spare', 'status' => 'active']);
    $this->delete(route('video-categories.destroy', $spare->id))->assertRedirect();
    expect(VideoCategory::find($spare->id))->toBeNull();
});

// ---- Video: school-admin apna school ----

test('school admin can list view edit update and delete own school video', function () {
    $this->actingAs($this->admin);
    $v = $this->ownVideo;

    $this->get(route('admin.videos.index'))->assertOk();
    $this->get(route('admin.videos.my-videos'))->assertOk();
    $this->get(route('admin.videos.create'))->assertOk();
    $this->get(route('admin.videos.show', $v->slug))->assertOk();
    $this->get(route('admin.videos.edit', $v->id))->assertOk();

    $this->put(route('admin.videos.update', $v->id), ($this->payload)(['title' => 'Own Updated']))->assertRedirect();
    expect($v->fresh()->title)->toBe('Own Updated');

    $this->delete(route('admin.videos.destroy', $v->id))->assertRedirect();
    expect(Video::find($v->id))->toBeNull();
});

test('school admin can store a video and it lands in own school', function () {
    $this->actingAs($this->admin);

    $this->post(route('admin.videos.store'), ($this->payload)(['title' => 'Mera Video', 'school_id' => $this->other->id]))->assertRedirect();

    $video = Video::where('title', 'Mera Video')->first();
    expect($video)->not->toBeNull()
        ->and($video->school_id)->toBe($this->own->id)
        ->and($video->user_id)->toBe($this->admin->id);
});

// ---- Video: doosre school ka / school-less => 403 ----

test('school admin cannot view edit update or delete another school video', function () {
    $this->actingAs($this->admin);
    $v = $this->otherVideo;

    $this->get(route('admin.videos.show', $v->slug))->assertForbidden();
    $this->get(route('admin.videos.edit', $v->id))->assertForbidden();
    $this->put(route('admin.videos.update', $v->id), ($this->payload)(['title' => 'Hacked']))->assertForbidden();
    $this->delete(route('admin.videos.destroy', $v->id))->assertForbidden();

    $fresh = $v->fresh();
    expect($fresh)->not->toBeNull()
        ->and($fresh->title)->toBe('Other School Video')
        ->and($fresh->school_id)->toBe($this->other->id);
});

test('school admin cannot touch school-less videos', function () {
    $this->actingAs($this->admin);
    $v = $this->nullVideo;

    $this->get(route('admin.videos.show', $v->slug))->assertForbidden();
    $this->get(route('admin.videos.edit', $v->id))->assertForbidden();
    $this->put(route('admin.videos.update', $v->id), ($this->payload)(['title' => 'Hacked']))->assertForbidden();
    $this->delete(route('admin.videos.destroy', $v->id))->assertForbidden();

    expect($v->fresh()->title)->toBe('No School Video');
});

test('school admin own upload in another school is also forbidden', function () {
    // faisla 3: apni video par bhi school wali shart (user_id se rasta nahi)
    $mine = ($this->makeVideo)($this->other, $this->admin, 'Mere Naam Doosra School');
    $this->actingAs($this->admin);

    $this->get(route('admin.videos.edit', $mine->id))->assertForbidden();
    $this->put(route('admin.videos.update', $mine->id), ($this->payload)(['title' => 'Hacked']))->assertForbidden();
    $this->delete(route('admin.videos.destroy', $mine->id))->assertForbidden();

    expect($mine->fresh()->title)->toBe('Mere Naam Doosra School');
});

test('school admin update cannot move another school video into own school', function () {
    $this->actingAs($this->admin);

    $this->put(route('admin.videos.update', $this->otherVideo->id), ($this->payload)())->assertForbidden();

    expect($this->otherVideo->fresh()->school_id)->toBe($this->other->id);
});

// ---- is_featured ----

test('school admin cannot set is_featured on store or update', function () {
    $this->actingAs($this->admin);

    $this->post(route('admin.videos.store'), ($this->payload)(['title' => 'Featured Try', 'is_featured' => 1]))->assertRedirect();
    expect(Video::where('title', 'Featured Try')->first()->is_featured)->toBeFalse();

    $this->put(route('admin.videos.update', $this->ownVideo->id), ($this->payload)(['is_featured' => 1]))->assertRedirect();
    expect($this->ownVideo->fresh()->is_featured)->toBeFalse();
});

test('school admin update does not change is_featured of a featured video', function () {
    $featured = ($this->makeVideo)($this->own, $this->super, 'Already Featured', true);
    $this->actingAs($this->admin);

    $this->put(route('admin.videos.update', $featured->id), ($this->payload)(['is_featured' => 0]))->assertRedirect();

    expect($featured->fresh()->is_featured)->toBeTrue();
});

test('school admin does not see the is_featured switch on create and edit', function () {
    $this->actingAs($this->admin);

    $this->get(route('admin.videos.create'))->assertOk()->assertDontSee('name="is_featured"', false);
    $this->get(route('admin.videos.edit', $this->ownVideo->id))->assertOk()->assertDontSee('name="is_featured"', false);
});

test('super admin can set is_featured and sees the switch', function () {
    $this->actingAs($this->super);

    $this->get(route('admin.videos.create'))->assertOk()->assertSee('name="is_featured"', false);

    $this->post(route('admin.videos.store'), ($this->payload)(['title' => 'Super Featured', 'is_featured' => 1]))->assertRedirect();
    expect(Video::where('title', 'Super Featured')->first()->is_featured)->toBeTrue();

    $this->put(route('admin.videos.update', $this->ownVideo->id), ($this->payload)(['is_featured' => 1]))->assertRedirect();
    expect($this->ownVideo->fresh()->is_featured)->toBeTrue();
});

// ---- super-admin ----

test('super admin can view edit update and delete any video', function () {
    $this->actingAs($this->super);

    foreach ([$this->ownVideo, $this->otherVideo, $this->nullVideo] as $v) {
        $this->get(route('admin.videos.edit', $v->id))->assertOk();
    }
    $this->get(route('admin.videos.show', $this->otherVideo->slug))->assertOk();

    $this->put(route('admin.videos.update', $this->nullVideo->id), ($this->payload)(['title' => 'Super Edit']))->assertRedirect();
    expect($this->nullVideo->fresh()->title)->toBe('Super Edit');

    $this->delete(route('admin.videos.destroy', $this->otherVideo->id))->assertRedirect();
    expect(Video::find($this->otherVideo->id))->toBeNull();
});

test('super admin store saves the chosen school_id', function () {
    $this->actingAs($this->super);

    $this->post(route('admin.videos.store'), ($this->payload)(['title' => 'Super School Video', 'school_id' => $this->other->id]))->assertRedirect();
    expect(Video::where('title', 'Super School Video')->first()->school_id)->toBe($this->other->id);

    $this->post(route('admin.videos.store'), ($this->payload)(['title' => 'Super No School']))->assertRedirect();
    expect(Video::where('title', 'Super No School')->first()->school_id)->toBeNull();

    $this->post(route('admin.videos.store'), ($this->payload)(['title' => 'Bad School', 'school_id' => 99999]))->assertSessionHasErrors('school_id');
    expect(Video::where('title', 'Bad School')->exists())->toBeFalse();
});

// ---- null school_id school-admin ----

test('school admin with null school_id gets 403 everywhere on videos', function () {
    $this->actingAs($this->nullAdmin);

    $this->get(route('admin.videos.index'))->assertForbidden();
    $this->get(route('admin.videos.my-videos'))->assertForbidden();
    $this->get(route('admin.videos.create'))->assertForbidden();
    $this->post(route('admin.videos.store'), ($this->payload)(['title' => 'Null Try']))->assertForbidden();
    $this->get(route('admin.videos.show', $this->nullVideo->slug))->assertForbidden();
    $this->get(route('admin.videos.edit', $this->nullVideo->id))->assertForbidden();
    $this->put(route('admin.videos.update', $this->nullVideo->id), ($this->payload)(['title' => 'Hacked']))->assertForbidden();
    $this->delete(route('admin.videos.destroy', $this->nullVideo->id))->assertForbidden();

    expect(Video::where('title', 'Null Try')->exists())->toBeFalse()
        ->and($this->nullVideo->fresh()->title)->toBe('No School Video');
});
