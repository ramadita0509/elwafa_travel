<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_register_and_receives_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia-sekali-123',
            'password_confirmation' => 'rahasia-sekali-123',
            'device_name' => 'Pixel 8',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'ahmad@example.com')
            ->assertJsonPath('user.phone', '081234567890');
        $this->assertNotEmpty($response->json('token'));

        $user = User::sole();
        $this->assertSame(UserRole::Customer, $user->fresh()->role);
        $this->assertSame('Pixel 8', $user->tokens()->sole()->name);
    }

    public function test_registering_cannot_set_the_role(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.com',
            'password' => 'rahasia-sekali-123',
            'password_confirmation' => 'rahasia-sekali-123',
            'device_name' => 'Pixel 8',
            'role' => 'super_admin',
        ])->assertCreated();

        $this->assertSame(UserRole::Customer, User::sole()->fresh()->role);
    }

    public function test_a_customer_logs_in_with_the_right_password(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'iPhone']);

        $response->assertOk()->assertJsonPath('user.id', $user->id);
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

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
        $user = User::factory()->create(['two_factor_secret' => encrypt('secret')]);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $response = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'iPhone']);

        $response->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_logging_out_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $phoneToken = $user->createToken('phone')->plainTextToken;
        $user->createToken('tablet');

        $this->withToken($phoneToken)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertSame(['tablet'], $user->tokens()->pluck('name')->all());
    }

    public function test_me_needs_a_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();

        Sanctum::actingAs($user = User::factory()->create());
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', $user->email);
    }
}
