<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('returns a successful response', function (): void {
    $response = $this->get(route('forgot.password'));

    $response->assertStatus(200);
});

it('returns 404 if the email is not configured', function (): void {
    config()->set('mail.default', 'log');

    $response = $this->get(route('forgot.password'));

    $response->assertStatus(404);
});

it('sends a password reset link', function (): void {
    $user = User::factory()->create();

    $response = $this->post(route('forgot.password'), [
        'email' => $user->email,
    ]);

    $response->assertInertiaFlash('status', 'We have emailed your password reset link.');
});

it('builds the emailed link from the app url', function (string $header): void {
    config()->set('app.url', 'https://example.com/notes/');
    Notification::fake();
    $user = User::factory()->create(['email' => 'bob@example.com']);

    $this->withHeaders([$header => 'evil.example'])->post(route('forgot.password.store'), [
        'email' => 'bob@example.com',
    ]);

    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        fn(ResetPassword $notification): bool => $notification->toMail($user)->actionUrl
            === "https://example.com/notes/reset-password/{$notification->token}?email=bob%40example.com",
    );
})->with(['X-Forwarded-Host', 'Host']);

it('fails sending a password reset link', function (): void {
    $response = $this->post(route('forgot.password'), [
        'email' => fake()->email(),
    ]);

    $response->assertSessionHasErrors([
        'email' => 'We can\'t find a user with that email address.',
    ]);
});
