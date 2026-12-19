<?php

// [SK-SEC-016 | 2026-12-19] Public forms par throttle + RejectSpamBots (honeypot, time trap); login shuda user guard se mustasna

use App\Http\Middleware\RejectSpamBots;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// 5 public POST routes jin par guard lagna chahiye (binding wale routes bhi middleware se check hote hain)
dataset('guarded_routes', [
    'reviews' => 'website.school.reviews.store',
    'contact' => 'contact.inquiry.store',
    'announcement comments' => 'announcements.comments.store',
    'video comments' => 'website.videos.comments.store',
    'testimonials' => 'testimonials.store',
]);

function guardedTestimonialPayload(array $extra = []): array
{
    return array_merge([
        'author_name' => 'Test Parent',
        'message' => 'This platform helped me find a good school quickly.',
        'rating' => 5,
        'experience_rating' => 'excellent',
    ], $extra);
}

it('har public form route par throttle aur RejectSpamBots lagta hai', function (string $name) {
    $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();

    expect($middleware)->toContain('throttle:5,10')
        ->and($middleware)->toContain(RejectSpamBots::class);
})->with('guarded_routes');

it('honeypot bhara ho to bot block hota hai aur kuch save nahi hota', function () {
    $this->postJson(route('testimonials.store'), guardedTestimonialPayload([
        config('spam.honeypot_field') => 'http://spam.example',
        config('spam.time_field') => encrypt(now()->subSeconds(30)->timestamp),
    ]))->assertOk()->assertJson(['success' => true]);

    expect(Testimonial::count())->toBe(0);
});

it('form token ke baghair guest ki request 422 JSON se block hoti hai', function () {
    $this->postJson(route('testimonials.store'), guardedTestimonialPayload())
        ->assertStatus(422)
        ->assertJsonValidationErrors('spam');

    expect(Testimonial::count())->toBe(0);
});

it('bina JSON wali request redirect ke saath spam error deti hai', function () {
    $this->from('/')->post(route('contact.inquiry.store'), ['name' => 'x'])
        ->assertRedirect('/')
        ->assertSessionHasErrors('spam');
});

it('bahut jaldi submit hone wala token (time trap) block hota hai', function () {
    $this->postJson(route('testimonials.store'), guardedTestimonialPayload([
        config('spam.time_field') => encrypt(now()->timestamp),
    ]))->assertStatus(422)->assertJsonValidationErrors('spam');

    expect(Testimonial::count())->toBe(0);
});

it('sahi token wala guest form guard se guzar jata hai', function () {
    $this->postJson(route('testimonials.store'), guardedTestimonialPayload([
        config('spam.time_field') => encrypt(now()->subSeconds(10)->timestamp),
    ]))->assertOk()->assertJson(['success' => true]);

    expect(Testimonial::count())->toBe(1);
});

it('login shuda user ko form token nahi chahiye', function () {
    $this->actingAs(User::factory()->create())
        ->postJson(route('testimonials.store'), guardedTestimonialPayload())
        ->assertOk()->assertJson(['success' => true]);
});

it('chhati request par throttle 429 deta hai', function () {
    $payload = guardedTestimonialPayload([config('spam.honeypot_field') => 'bot']);

    foreach (range(1, 5) as $i) {
        $this->postJson(route('testimonials.store'), $payload)->assertOk();
    }

    $this->postJson(route('testimonials.store'), $payload)->assertStatus(429);
});

it('form mein <x-spam-guard /> ke fields render hote hain', function () {
    $html = $this->get(route('website.contact'))->assertOk()->getContent();

    expect($html)->toContain('name="' . config('spam.honeypot_field') . '"')
        ->and($html)->toContain('name="' . config('spam.time_field') . '"');
});
