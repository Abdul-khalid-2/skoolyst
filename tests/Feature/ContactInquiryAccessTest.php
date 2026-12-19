<?php

// [SK-SEC-015 | 2026-12-19] ContactInquiryController: ContactInquiryPolicy, assignee usi school ka school-admin, branch usi school ki, stats route 404 fix, null school_id 403

use App\Enums\ContactInquiryStatus;
use App\Enums\ContactInquirySubject;
use App\Models\Branch;
use App\Models\ContactInquiry;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Mail::fake();

    Role::findOrCreate('super-admin');
    Role::findOrCreate('school-admin');
    Role::findOrCreate('school-user');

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

    $makeBranch = fn (School $school, string $name) => Branch::create([
        'school_id' => $school->id,
        'name' => $name,
        'address' => 'Branch Address',
        'city' => 'Test City',
        'is_main_branch' => true,
        'status' => 'active',
    ]);
    $this->ownBranch = $makeBranch($this->own, 'Own Main');
    $this->otherBranch = $makeBranch($this->other, 'Other Main');

    $makeInquiry = fn (School $school, string $name, ContactInquiryStatus $status = ContactInquiryStatus::Inbox) => ContactInquiry::create([
        'school_id' => $school->id,
        'name' => $name,
        'email' => 'visitor@example.com',
        'subject' => ContactInquirySubject::General,
        'message' => 'Hello, I would like some information.',
        'status' => $status,
    ]);
    $this->ownInquiry = $makeInquiry($this->own, 'Own Visitor');
    $this->ownInProgress = $makeInquiry($this->own, 'Own Busy Visitor', ContactInquiryStatus::InProgress);
    $this->otherInquiry = $makeInquiry($this->other, 'Other Visitor');

    $this->admin = User::factory()->create(['school_id' => $this->own->id]);
    $this->admin->assignRole('school-admin');
    $this->admin2 = User::factory()->create(['school_id' => $this->own->id]);
    $this->admin2->assignRole('school-admin');
    $this->otherAdmin = User::factory()->create(['school_id' => $this->other->id]);
    $this->otherAdmin->assignRole('school-admin');
    $this->ownUser = User::factory()->create(['school_id' => $this->own->id]);
    $this->ownUser->assignRole('school-user');
    $this->nullAdmin = User::factory()->create(['school_id' => null]);
    $this->nullAdmin->assignRole('school-admin');
    $this->super = User::factory()->create(['school_id' => null]);
    $this->super->assignRole('super-admin');

    $this->storeData = fn (array $extra = []) => array_merge([
        'school_id' => $this->own->id,
        'name' => 'Naya Visitor',
        'email' => 'naya@example.com',
        'subject' => 'general',
        'message' => 'Mujhe admission ke bare mein jaanna hai.',
    ], $extra);
});

// ---- school-admin apna school ----

test('school admin sees only own school inquiries in the list and counts', function () {
    $this->actingAs($this->admin);

    $this->get(route('admin.inquiries.index'))
        ->assertOk()
        ->assertSee('Own Visitor')
        ->assertDontSee('Other Visitor')
        ->assertViewHas('totalInquiries', 2)
        ->assertViewHas('newInquiries', 1);
});

test('school admin can view update status assign and mark own inquiry as read', function () {
    $this->actingAs($this->admin);
    $i = $this->ownInquiry;

    $this->get(route('admin.inquiries.show', $i->id))->assertOk();

    $this->patch(route('admin.inquiries.updateStatus', $i->id), ['status' => 'resolved', 'admin_notes' => 'Done'])->assertRedirect();
    expect($i->fresh()->status)->toBe(ContactInquiryStatus::Resolved)->and($i->fresh()->admin_notes)->toBe('Done');

    $this->postJson(route('admin.inquiries.assign', $i->id), ['assigned_to' => $this->admin2->id])->assertOk();
    expect($i->fresh()->assigned_to)->toBe($this->admin2->id)->and($i->fresh()->status)->toBe(ContactInquiryStatus::InProgress);

    $fresh = ContactInquiry::create([
        'school_id' => $this->own->id, 'name' => 'Read Me', 'email' => 'r@example.com',
        'subject' => ContactInquirySubject::General, 'message' => 'Please read this message.',
    ]);
    $this->post(route('admin.inquiries.mark-read', $fresh->id))->assertRedirect();
    expect($fresh->fresh()->status)->toBe(ContactInquiryStatus::InProgress);
});

test('stats route works and is not swallowed by the inquiry id route', function () {
    $this->actingAs($this->admin);

    $this->getJson('/school-admin/inquiries/stats')
        ->assertOk()
        ->assertJson(['total' => 2, 'new' => 1]);
});

test('notification count is own school new inquiries only', function () {
    $this->actingAs($this->admin);

    $this->getJson(route('admin.inquiries.notification-count'))->assertOk()->assertJson(['count' => 1]);
});

// ---- school-admin doosra school => 403 ----

test('school admin cannot view update assign or mark another school inquiry', function () {
    $this->actingAs($this->admin);
    $i = $this->otherInquiry;

    $this->get(route('admin.inquiries.show', $i->id))->assertForbidden();
    $this->patch(route('admin.inquiries.updateStatus', $i->id), ['status' => 'closed'])->assertForbidden();
    $this->postJson(route('admin.inquiries.assign', $i->id), ['assigned_to' => $this->otherAdmin->id])->assertForbidden();
    $this->postJson(route('admin.inquiries.mark-read', $i->id))->assertForbidden()->assertJson(['success' => false]);

    $fresh = $i->fresh();
    expect($fresh->status)->toBe(ContactInquiryStatus::Inbox)->and($fresh->assigned_to)->toBeNull();
});

test('assignee must be a school admin of the inquiry school', function () {
    $this->actingAs($this->admin);
    $i = $this->ownInquiry;

    foreach ([$this->otherAdmin->id, $this->ownUser->id, $this->super->id, 99999] as $bad) {
        $this->postJson(route('admin.inquiries.assign', $i->id), ['assigned_to' => $bad])
            ->assertStatus(422)->assertJsonValidationErrors('assigned_to');
    }

    expect($i->fresh()->assigned_to)->toBeNull();
});

test('a school user cannot mark inquiries as read or read the notification count', function () {
    $this->actingAs($this->ownUser);

    $this->postJson(route('admin.inquiries.mark-read', $this->ownInquiry->id))->assertForbidden();
    $this->getJson(route('admin.inquiries.notification-count'))->assertForbidden();

    expect($this->ownInquiry->fresh()->status)->toBe(ContactInquiryStatus::Inbox);
});

// ---- super-admin ----

test('super admin can see and handle inquiries of any school', function () {
    $this->actingAs($this->super);
    $i = $this->otherInquiry;

    $this->get(route('admin.inquiries.index'))
        ->assertOk()
        ->assertSee('Own Visitor')
        ->assertSee('Other Visitor')
        ->assertViewHas('totalInquiries', 3);
    $this->get(route('admin.inquiries.show', $i->id))->assertOk();
    $this->patch(route('admin.inquiries.updateStatus', $i->id), ['status' => 'closed'])->assertRedirect();
    expect($i->fresh()->status)->toBe(ContactInquiryStatus::Closed);

    $this->postJson(route('admin.inquiries.assign', $i->id), ['assigned_to' => $this->otherAdmin->id])->assertOk();
    $this->getJson('/school-admin/inquiries/stats')->assertOk()->assertJson(['total' => 3]);
    $this->getJson(route('admin.inquiries.notification-count'))->assertOk()->assertJson(['count' => 0]);
});

// ---- null school_id school-admin ----

test('school admin with null school_id gets 403 everywhere', function () {
    $this->actingAs($this->nullAdmin);
    $i = $this->ownInquiry;

    $this->get(route('admin.inquiries.index'))->assertForbidden();
    $this->getJson('/school-admin/inquiries/stats')->assertForbidden();
    $this->getJson(route('admin.inquiries.notification-count'))->assertForbidden();
    $this->get(route('admin.inquiries.show', $i->id))->assertForbidden();
    $this->patch(route('admin.inquiries.updateStatus', $i->id), ['status' => 'closed'])->assertForbidden();
    $this->postJson(route('admin.inquiries.assign', $i->id), ['assigned_to' => $this->admin->id])->assertForbidden();
    $this->postJson(route('admin.inquiries.mark-read', $i->id))->assertForbidden();

    expect($i->fresh()->status)->toBe(ContactInquiryStatus::Inbox)->and($i->fresh()->assigned_to)->toBeNull();
});

// ---- store: branch usi school ki ----

test('inquiry branch must belong to the inquiry school', function () {
    $this->actingAs($this->ownUser);

    $this->postJson(route('contact.inquiry.store'), ($this->storeData)(['branch_id' => $this->otherBranch->id]))
        ->assertStatus(422)->assertJsonValidationErrors('branch_id');
    expect(ContactInquiry::where('name', 'Naya Visitor')->exists())->toBeFalse();

    $this->postJson(route('contact.inquiry.store'), ($this->storeData)(['branch_id' => $this->ownBranch->id]))
        ->assertOk()->assertJson(['success' => true]);
    expect(ContactInquiry::where('name', 'Naya Visitor')->first()->branch_id)->toBe($this->ownBranch->id);
});

test('inquiry without a branch is still accepted', function () {
    $this->actingAs($this->ownUser);

    $this->postJson(route('contact.inquiry.store'), ($this->storeData)())->assertOk()->assertJson(['success' => true]);
    expect(ContactInquiry::where('name', 'Naya Visitor')->first()->branch_id)->toBeNull();
});
