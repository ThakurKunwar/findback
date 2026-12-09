<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\QueuedVerifyEmail;
use Illuminate\Support\Facades\Notification;

it('registers a user, normalizes the email and sends a verification link', function (): void {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Aizen Kunwar',
        'email' => 'Aizen@Example.COM',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'aizen@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->role->value)->toBe('user')
        ->and($user->public_id)->toHaveLength(26);

    Notification::assertSentTo($user, QueuedVerifyEmail::class);
    $this->assertAuthenticatedAs($user);
});

it('cannot register as an admin by posting a role field', function (): void {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Sneaky',
        'email' => 'sneaky@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
        'role' => 'admin',
    ]);

    expect(User::query()->where('email', 'sneaky@example.com')->firstOrFail()->role->value)->toBe('user');
});

it('signs in with correct credentials', function (): void {
    $user = User::factory()->create(['email' => 'me@example.com']);

    $this->post('/login', ['email' => 'ME@example.com', 'password' => 'password'])->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password with a generic message', function (): void {
    User::factory()->create(['email' => 'me@example.com']);

    $this->post('/login', ['email' => 'me@example.com', 'password' => 'nope'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('locks sign-in after repeated failures', function (): void {
    User::factory()->create(['email' => 'me@example.com']);

    foreach (range(1, 5) as $ignored) {
        $this->post('/login', ['email' => 'me@example.com', 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => 'me@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('keeps unverified users out of posting', function (): void {
    $this->actingAs(User::factory()->unverified()->create())
        ->get('/reports/new/lost')
        ->assertRedirect(route('verification.notice'));
});

it('keeps guests out of the claims area', function (): void {
    $this->get('/claims')->assertRedirect(route('login'));
});

it('keeps normal users out of moderation', function (): void {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    $this->actingAs(User::factory()->moderator()->create())->get('/admin')->assertOk();
});
