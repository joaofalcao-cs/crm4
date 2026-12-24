<?php

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

test('email verification routes are unavailable', function () {
    expect(Route::has('verification.notice'))->toBeFalse();
    expect(Route::has('verification.verify'))->toBeFalse();
    expect(Route::has('verification.send'))->toBeFalse();

    $this->actingAs(User::factory()->unverified()->create());

    $this->get('/email/verify')->assertNotFound();
    $this->post('/email/verification-notification')->assertNotFound();
});

test('users can access protected pages without email verification', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    expect($user)->not->toBeInstanceOf(MustVerifyEmail::class);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $this->get(route('appearance.edit'))->assertOk();
    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Click here to re-send the verification email.');

    Notification::assertNothingSent();
});
