<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_register_without_being_logged_in(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia-sekali-123',
            'password_confirmation' => 'rahasia-sekali-123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Akun berhasil dibuat. Silakan verifikasi email Anda sebelum masuk.')
            ->assertJsonPath('user.email', 'ahmad@example.com')
            ->assertJsonPath('user.email_verified', false)
            ->assertJsonPath('user.phone', '081234567890')
            ->assertJsonMissingPath('token');

        $user = Customer::sole();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_registering_through_the_api_emails_a_verification_link(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia-sekali-123',
            'password_confirmation' => 'rahasia-sekali-123',
        ])->assertCreated();

        Notification::assertSentTo(Customer::sole(), VerifyEmail::class);
    }

    public function test_the_verification_link_uses_the_app_url_not_the_emulator_host(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        Notification::fake();

        $this->postJson('http://10.0.2.2:8000/api/v1/auth/register', [
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia-sekali-123',
            'password_confirmation' => 'rahasia-sekali-123',
        ])->assertCreated();

        $customer = Customer::sole();

        Notification::assertSentTo($customer, VerifyEmail::class, function (VerifyEmail $notification) use ($customer): bool {
            $verificationUrl = $notification->toMail($customer)->actionUrl;

            $this->assertStringStartsWith('http://localhost:8000/email/konfirmasi/', $verificationUrl);
            $this->get($verificationUrl)->assertOk();
            $this->assertTrue($customer->fresh()->hasVerifiedEmail());

            return true;
        });
    }

    public function test_an_unverified_customer_can_ask_for_a_new_verification_link(): void
    {
        Notification::fake();
        Sanctum::actingAs($customer = Customer::factory()->unverified()->create());

        $this->postJson('/api/v1/auth/email/verification-notification')->assertAccepted();

        Notification::assertSentTo($customer, VerifyEmail::class);
    }

    public function test_a_verified_customer_is_not_sent_another_link(): void
    {
        Notification::fake();
        Sanctum::actingAs(Customer::factory()->create());

        $this->postJson('/api/v1/auth/email/verification-notification')->assertOk();

        Notification::assertNothingSent();
    }

    public function test_registering_cannot_set_the_role(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.com',
            'password' => 'rahasia-sekali-123',
            'password_confirmation' => 'rahasia-sekali-123',
            'role' => 'super_admin',
        ])->assertCreated();

        $this->assertDatabaseHas('customers', ['email' => 'penyusup@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@example.com']);
    }

    public function test_a_customer_logs_in_with_the_right_password(): void
    {
        $user = Customer::factory()->create();

        $response = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'iPhone']);

        $response->assertOk()->assertJsonPath('user.id', $user->id);
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_an_unverified_customer_cannot_log_in(): void
    {
        $user = Customer::factory()->unverified()->create();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'iPhone',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email' => 'Email Anda belum diverifikasi. Silakan buka tautan verifikasi di email Anda sebelum masuk.',
            ]);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $user = Customer::factory()->create();

        $response = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'salah', 'device_name' => 'iPhone']);

        $response->assertUnprocessable()->assertJsonValidationErrors(['email' => 'Email atau kata sandi salah.']);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_admin_accounts_cannot_get_a_token(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => 'password', 'device_name' => 'iPhone']);

        $response->assertUnprocessable()->assertJsonValidationErrors(['email' => 'Akun admin hanya bisa masuk melalui panel admin.']);
        $this->assertSame(0, $admin->tokens()->count());
    }

    public function test_accounts_with_two_factor_authentication_cannot_get_a_token(): void
    {
        $user = Customer::factory()->create(['two_factor_secret' => encrypt('secret')]);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $response = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'iPhone']);

        $response->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_logging_out_revokes_only_the_current_token(): void
    {
        $user = Customer::factory()->create();
        $phoneToken = $user->createToken('phone')->plainTextToken;
        $user->createToken('tablet');

        $this->withToken($phoneToken)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertSame(['tablet'], $user->tokens()->pluck('name')->all());
    }

    public function test_me_needs_a_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();

        Sanctum::actingAs($user = Customer::factory()->create());
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', $user->email);
    }
}
