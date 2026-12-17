<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_sign_in_is_disabled(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Masuk dengan Google');

        $this->get('/auth/google')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
    }

    public function test_password_reset_notification_is_sent_only_to_the_requested_account(): void
    {
        config(['mail.default' => 'smtp']);
        $target = User::factory()->create(['email' => 'target@example.com']);
        $other = User::factory()->create(['email' => 'other@example.com']);
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $target->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Tautan pengaturan ulang telah dikirim ke alamat email akun.');

        Notification::assertSentTo($target, ResetPassword::class);
        Notification::assertNotSentTo($other, ResetPassword::class);
    }

    public function test_authenticated_user_can_request_a_password_reset_email(): void
    {
        config(['mail.default' => 'smtp']);
        $user = User::factory()->create();
        Notification::fake();

        $this->actingAs($user)
            ->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Tautan pengaturan ulang telah dikirim ke alamat email akun.');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_google_linked_user_can_reset_password_from_a_valid_link(): void
    {
        $user = User::factory()->create(['google_id' => 'google-reader-123', 'password' => str()->random(64)]);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertViewIs('auth.reset-password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi berhasil diubah. Silakan masuk.');

        $this->assertGuest();

        $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'NewPassword123!',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-reader-123', $user->fresh()->google_id);
    }

    public function test_password_reset_does_not_report_success_when_the_mailer_only_logs_messages(): void
    {
        config(['mail.default' => 'log']);
        $user = User::factory()->create();
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_unregistered_password_reset_request_keeps_the_response_generic(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas(
                'status',
                'Jika alamat email terdaftar, tautan untuk mengatur ulang kata sandi akan segera dikirim.'
            );

        Notification::assertNothingSent();
    }
}
