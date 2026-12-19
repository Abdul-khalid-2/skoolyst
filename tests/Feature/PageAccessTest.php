<?php

// [SK-SEC-014 | 2026-12-19] PageController (advertisement pages): PagePolicy + EventPolicy + SchoolPolicy, event usi school ka, null school_id 403
// Note: duplicate() aur getByEvent() ke routes nahi hain, is liye unke tests wohi methods test-only routes se chalate hain.

use App\Http\Controllers\PageController;
use App\Models\Event;
use App\Models\Page;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        'status' => 'active',
    ]);
    $this->own = $make('Own School');
    $this->other = $make('Other School');

    $makeEvent = fn (School $school) => Event::create([
        'school_id' => $school->id,
        'event_name' => 'Sports Day',
        'event_description' => 'Test',
        'event_date' => '2027-01-10',
        'event_location' => 'Ground',
    ]);
    $this->ownEvent = $makeEvent($this->own);
    $this->otherEvent = $makeEvent($this->other);

    $this->makePage = fn (School $school, Event $event, string $name) => Page::create([
        'uuid' => (string) Str::uuid(),
        'school_id' => $school->id,
        'event_id' => $event->id,
        'name' => $name,
        'slug' => Str::slug($name),
        'structure' => ['elements' => []],
    ]);
    $this->ownPage = ($this->makePage)($this->own, $this->ownEvent, 'Own Page');
    $this->otherPage = ($this->makePage)($this->other, $this->otherEvent, 'Other Page');

    $this->admin = User::factory()->create(['school_id' => $this->own->id]);
    $this->admin->assignRole('school-admin');

    $this->nullAdmin = User::factory()->create(['school_id' => null]);
    $this->nullAdmin->assignRole('school-admin');

    $this->super = User::factory()->create(['school_id' => null]);
    $this->super->assignRole('super-admin');

    $this->body = fn (array $extra = []) => array_merge([
        'name' => 'Naya Naam',
        'form_data' => json_encode(['elements' => []]),
    ], $extra);
});

// ---- school-admin apna school ----

test('school admin can list create show edit update and delete own pages', function () {
    $this->actingAs($this->admin);
    $p = $this->ownPage;

    $this->get(route('pages.index', $this->ownEvent->id))->assertOk();
    $this->get(route('pages.create', [$this->own->uuid, $this->ownEvent->id]))->assertOk();
    $this->get(route('pages.show', [$p->slug, $p->uuid]))->assertOk();
    $this->get(route('pages.edit', $p->id))->assertOk();

    $this->putJson(route('pages.update', $p->id), ($this->body)(['event_id' => $this->ownEvent->id]))->assertOk();
    expect($p->fresh()->name)->toBe('Naya Naam');

    $this->delete(route('pages.destroy', $p->id))->assertRedirect();
    expect(Page::find($p->id))->toBeNull();
});

test('school admin can store a page for own school and event', function () {
    $this->actingAs($this->admin);

    $this->postJson(route('pages.store'), ($this->body)([
        'name' => 'Mera Page',
        'school_id' => $this->own->id,
        'event_id' => $this->ownEvent->id,
    ]))->assertOk()->assertJson(['success' => true]);

    expect(Page::where('name', 'Mera Page')->first()->school_id)->toBe($this->own->id);
});

test('school admin page list has only own school pages of the event', function () {
    // purani galti se aaya hua: apne event par doosre school ka page
    ($this->makePage)($this->other, $this->ownEvent, 'Foreign On Own Event');
    $this->actingAs($this->admin);

    $this->get(route('pages.index', $this->ownEvent->id))
        ->assertOk()
        ->assertSee('Own Page')
        ->assertDontSee('Foreign On Own Event');
});

// ---- school-admin doosra school => 403 ----

test('school admin cannot list create show edit update or delete another school page', function () {
    $this->actingAs($this->admin);
    $p = $this->otherPage;

    $this->get(route('pages.index', $this->otherEvent->id))->assertForbidden();
    $this->get(route('pages.create', [$this->other->uuid, $this->otherEvent->id]))->assertForbidden();
    $this->get(route('pages.show', [$p->slug, $p->uuid]))->assertForbidden();
    $this->get(route('pages.edit', $p->id))->assertForbidden();
    $this->putJson(route('pages.update', $p->id), ($this->body)(['name' => 'Hacked']))->assertForbidden();
    $this->delete(route('pages.destroy', $p->id))->assertForbidden();

    $fresh = $p->fresh();
    expect($fresh)->not->toBeNull()->and($fresh->name)->toBe('Other Page');
});

test('school admin cannot store a page for another school', function () {
    $this->actingAs($this->admin);

    $this->postJson(route('pages.store'), ($this->body)([
        'name' => 'Hack Page',
        'school_id' => $this->other->id,
        'event_id' => $this->otherEvent->id,
    ]))->assertForbidden();

    $this->postJson(route('pages.store'), ($this->body)([
        'name' => 'Hack Page 2',
        'school_id' => $this->other->id,
        'event_id' => $this->ownEvent->id,
    ]))->assertForbidden();

    expect(Page::where('name', 'like', 'Hack Page%')->exists())->toBeFalse();
});

test('event must belong to the page school on store and update', function () {
    $this->actingAs($this->admin);

    $this->postJson(route('pages.store'), ($this->body)([
        'name' => 'Mixed Event',
        'school_id' => $this->own->id,
        'event_id' => $this->otherEvent->id,
    ]))->assertStatus(422)->assertJsonValidationErrors('event_id');
    expect(Page::where('name', 'Mixed Event')->exists())->toBeFalse();

    $this->putJson(route('pages.update', $this->ownPage->id), ($this->body)(['event_id' => $this->otherEvent->id]))
        ->assertStatus(422)->assertJsonValidationErrors('event_id');
    expect($this->ownPage->fresh()->event_id)->toBe($this->ownEvent->id)
        ->and($this->ownPage->fresh()->name)->toBe('Own Page');
});

test('store with an unknown school id is still a json 422', function () {
    $this->actingAs($this->admin);

    $this->postJson(route('pages.store'), ($this->body)(['school_id' => 99999, 'event_id' => $this->ownEvent->id]))
        ->assertStatus(422)->assertJson(['success' => false]);
});

test('update of a missing page is a 404 not a 500', function () {
    $this->actingAs($this->admin);

    $this->putJson(route('pages.update', 99999), ($this->body)())->assertNotFound();
});

// ---- super-admin ----

test('super admin can handle pages of any school', function () {
    $this->actingAs($this->super);
    $p = $this->otherPage;

    $this->get(route('pages.index', $this->otherEvent->id))->assertOk();
    $this->get(route('pages.create', [$this->other->uuid, $this->otherEvent->id]))->assertOk();
    $this->get(route('pages.show', [$p->slug, $p->uuid]))->assertOk();
    $this->get(route('pages.edit', $p->id))->assertOk();
    $this->putJson(route('pages.update', $p->id), ($this->body)(['name' => 'Super Edit']))->assertOk();
    expect($p->fresh()->name)->toBe('Super Edit');

    $this->postJson(route('pages.store'), ($this->body)([
        'name' => 'Super Page',
        'school_id' => $this->other->id,
        'event_id' => $this->otherEvent->id,
    ]))->assertOk();
    expect(Page::where('name', 'Super Page')->first()->school_id)->toBe($this->other->id);

    $this->delete(route('pages.destroy', $p->id))->assertRedirect();
    expect(Page::find($p->id))->toBeNull();
});

// ---- null school_id school-admin ----

test('school admin with null school_id gets 403 everywhere', function () {
    $this->actingAs($this->nullAdmin);
    $p = $this->ownPage;

    $this->get(route('pages.index', $this->ownEvent->id))->assertForbidden();
    $this->get(route('pages.create', [$this->own->uuid, $this->ownEvent->id]))->assertForbidden();
    $this->get(route('pages.show', [$p->slug, $p->uuid]))->assertForbidden();
    $this->get(route('pages.edit', $p->id))->assertForbidden();
    $this->putJson(route('pages.update', $p->id), ($this->body)(['name' => 'Hacked']))->assertForbidden();
    $this->delete(route('pages.destroy', $p->id))->assertForbidden();
    $this->postJson(route('pages.store'), ($this->body)([
        'name' => 'Null Page', 'school_id' => $this->own->id, 'event_id' => $this->ownEvent->id,
    ]))->assertForbidden();

    expect($p->fresh()->name)->toBe('Own Page')
        ->and(Page::where('name', 'Null Page')->exists())->toBeFalse();
});

// ---- duplicate / getByEvent (route nahi, test-only routes) ----

test('duplicate and getByEvent are guarded even though they have no route', function () {
    Route::middleware(['web', 'auth'])->group(function () {
        Route::post('/test-pages/{id}/duplicate', [PageController::class, 'duplicate']);
        Route::get('/test-pages/by-event/{eventId}', [PageController::class, 'getByEvent']);
    });

    $this->actingAs($this->admin);

    $this->postJson('/test-pages/'.$this->otherPage->id.'/duplicate')->assertForbidden();
    $this->getJson('/test-pages/by-event/'.$this->otherEvent->id)->assertForbidden();
    expect(Page::where('name', 'Other Page - Copy')->exists())->toBeFalse();

    $this->postJson('/test-pages/'.$this->ownPage->id.'/duplicate')->assertOk();
    expect(Page::where('name', 'Own Page - Copy')->exists())->toBeTrue();
    $this->getJson('/test-pages/by-event/'.$this->ownEvent->id)->assertOk();
});
