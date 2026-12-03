<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/')->assertRedirect(route('login', [], false));

        $this->get('/notes')->assertRedirect(route('login', [], false));
    }

    public function test_authenticated_users_see_their_notes_dashboard_at_the_root(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertViewIs('notes.index');

        $this->get('/home')->assertRedirect('/');
    }

    public function test_unverified_users_can_use_notes_and_resend_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/notes')
            ->assertOk()
            ->assertSee('Email verification required:')
            ->assertSee(route('verification.resend', [], false));

        $this->post(route('verification.resend', [], false))
            ->assertRedirect()
            ->assertSessionHas('resent', true);

        Notification::assertSentTo($user, QueuedVerifyEmail::class);
    }

    public function test_verification_email_is_queued_after_commit(): void
    {
        $user = User::factory()->unverified()->create();
        Queue::fake();

        $user->sendEmailVerificationNotification();

        Queue::assertPushed(
            SendQueuedNotifications::class,
            fn (SendQueuedNotifications $job): bool => $job->notification instanceof QueuedVerifyEmail
                && $job->afterCommit,
        );
    }

    public function test_registration_sends_verification_email_and_link_verifies_account(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Taylor Note',
            'email' => 'taylor@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $user = User::where('email', 'taylor@example.test')->firstOrFail();

        Notification::assertSentTo($user, QueuedVerifyEmail::class);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->get($verificationUrl)->assertRedirect('/');
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->get('/notes')->assertDontSee('Email verification required:');
    }

    public function test_password_reset_requires_a_manual_login(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email', [], false), [
            'email' => $user->email,
        ])->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class);
        $resetNotification = Notification::sent($user, ResetPassword::class)->first();

        $this->post(route('password.update', [], false), [
            'token' => $resetNotification->token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login', [], false));

        $this->assertGuest();
        $this->assertTrue(password_verify('new-password-123', $user->fresh()->password));

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'new-password-123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }
}
