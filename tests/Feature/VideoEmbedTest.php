<?php

// [SK-SEC-020b | 2026-12-19] embed_video_link: sirf YouTube iframe qabool; dashboard edit preview stored code raw print nahi karta

use App\Models\School;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCategory;
use Spatie\Permission\Models\Role;

const YT_ID = 'dQw4w9WgXcQ';

beforeEach(function () {
    Role::findOrCreate('super-admin');
    Role::findOrCreate('school-admin');

    $this->school = School::create([
        'name' => 'Own School',
        'address' => 'Test Address',
        'city' => 'Test City',
        'school_gender_type' => 'co-education',
        'school_ownership_type' => 'private',
        'status' => 'active',
    ]);
    $this->admin = User::factory()->create(['school_id' => $this->school->id]);
    $this->admin->assignRole('school-admin');
    $this->super = User::factory()->create(['school_id' => null]);
    $this->super->assignRole('super-admin');
    VideoCategory::create(['name' => 'Cat Ek', 'slug' => 'cat-ek', 'status' => 'active']);

    $this->body = fn (string $embed, string $title = 'Embed Test') => [
        'title' => $title,
        'embed_video_link' => $embed,
        'status' => 'published',
    ];
});

dataset('bad embeds', [
    'script beech mein' => ['<iframe src="https://www.youtube.com/embed/' . YT_ID . '"></iframe><script>alert(1)</script><iframe></iframe>'],
    'onload attribute' => ['<iframe src="https://www.youtube.com/embed/' . YT_ID . '" onload="alert(1)"></iframe>'],
    'javascript src' => ['<iframe src="javascript:alert(1)"></iframe>'],
    'srcdoc' => ['<iframe srcdoc="<script>alert(1)</script>"></iframe>'],
    'doosri site' => ['<iframe src="https://example.com/embed"></iframe>'],
    'youtube jaisa naam' => ['<iframe src="https://www.youtube.com.evil.example/embed/' . YT_ID . '"></iframe>'],
    'style attribute' => ['<iframe src="https://www.youtube.com/embed/' . YT_ID . '" style="position:fixed"></iframe>'],
    'iframe ke andar matn' => ['<iframe src="https://www.youtube.com/embed/' . YT_ID . '"><img src=x onerror=alert(1)></iframe>'],
    'do iframe' => ['<iframe src="https://www.youtube.com/embed/' . YT_ID . '"></iframe><iframe src="https://www.youtube.com/embed/' . YT_ID . '"></iframe>'],
    'iframe se pehle matn' => ['hello <iframe src="https://www.youtube.com/embed/' . YT_ID . '"></iframe>'],
    'nocookie domain (website id detect nahi karti)' => ['<iframe src="https://www.youtube-nocookie.com/embed/' . YT_ID . '"></iframe>'],
    'ghalat video id' => ['<iframe src="https://www.youtube.com/embed/short"></iframe>'],
]);

dataset('good embeds', [
    'seedha' => ['<iframe src="https://www.youtube.com/embed/' . YT_ID . '"></iframe>'],
    'youtube share code' => ['<iframe width="560" height="315" src="https://www.youtube.com/embed/' . YT_ID . '?si=abc_DEF-12" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>'],
]);

test('store ghalat embed reject karta hai aur kuch save nahi hota', function (string $embed) {
    $this->actingAs($this->admin)
        ->post(route('admin.videos.store'), ($this->body)($embed))
        ->assertSessionHasErrors('embed_video_link');

    expect(Video::where('title', 'Embed Test')->exists())->toBeFalse();
})->with('bad embeds');

test('update ghalat embed reject karta hai aur purana embed rehta hai', function (string $embed) {
    $old = '<iframe src="https://www.youtube.com/embed/' . YT_ID . '"></iframe>';
    $video = Video::create(['user_id' => $this->admin->id, 'school_id' => $this->school->id, 'title' => 'Old', 'embed_video_link' => $old, 'status' => 'published', 'is_approved' => true]);

    $this->actingAs($this->admin)
        ->put(route('admin.videos.update', $video->id), ($this->body)($embed, 'Old'))
        ->assertSessionHasErrors('embed_video_link');

    expect($video->fresh()->embed_video_link)->toBe($old);
})->with('bad embeds');

test('asli YouTube embed code store aur update dono par chalta hai', function (string $embed) {
    $this->actingAs($this->admin)
        ->post(route('admin.videos.store'), ($this->body)($embed))
        ->assertSessionHasNoErrors();

    $video = Video::where('title', 'Embed Test')->firstOrFail();
    expect($video->video_id)->toBe(YT_ID);

    $this->put(route('admin.videos.update', $video->id), ($this->body)($embed, 'Embed Test 2'))
        ->assertSessionHasNoErrors();
    expect($video->fresh()->title)->toBe('Embed Test 2');
})->with('good embeds');

test('edit page stored embed code raw print nahi karta, preview video_id se banta hai', function () {
    // DB mein pehle se ganda code (purana validation): sirf Video::create se, form se nahi
    $evil = '<iframe src="https://www.youtube.com/embed/' . YT_ID . '" onload="alert(1)"></iframe>';
    $video = Video::create(['user_id' => $this->admin->id, 'school_id' => $this->school->id, 'title' => 'Evil', 'embed_video_link' => $evil, 'status' => 'published', 'is_approved' => true]);

    $html = $this->actingAs($this->super)->get(route('admin.videos.edit', $video->id))->assertOk()->getContent();

    expect($html)->not->toContain('onload="alert(1)"')
        ->and($html)->toContain('<iframe src="https://www.youtube.com/embed/' . YT_ID . '" title="Video preview"');
});

test('edit page beech mein script wale stored embed ka script print nahi karta', function () {
    $evil = '<iframe src="https://www.youtube.com/embed/' . YT_ID . '"></iframe><script>alert(1)</script><iframe></iframe>';
    $video = Video::create(['user_id' => $this->admin->id, 'school_id' => $this->school->id, 'title' => 'Evil3', 'embed_video_link' => $evil, 'status' => 'published', 'is_approved' => true]);

    $html = $this->actingAs($this->super)->get(route('admin.videos.edit', $video->id))->assertOk()->getContent();

    // Preview mein stored code nahi; sirf textarea mein escape ho kar (&lt;script&gt;) aata hai
    expect($html)->not->toContain('<script>alert(1)</script>');
});

test('edit page bina video_id wale ganda embed ka kuch print nahi karta', function () {
    $evil = '<iframe srcdoc="<script>alert(1)</script>" onload="alert(2)"></iframe>';
    $video = Video::create(['user_id' => $this->admin->id, 'school_id' => $this->school->id, 'title' => 'Evil2', 'embed_video_link' => $evil, 'status' => 'published', 'is_approved' => true]);

    $html = $this->actingAs($this->super)->get(route('admin.videos.edit', $video->id))->assertOk()->getContent();

    expect($html)->not->toContain('srcdoc="<script>')
        ->and($html)->not->toContain('onload="alert(2)"')
        ->and($html)->toContain('Not detected');
});
