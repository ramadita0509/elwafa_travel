<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Laravel\Jetstream\Jetstream;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        if (! Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is not enabled.');
        }

        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_registration_screen_cannot_be_rendered_if_support_is_disabled(): void
    {
        if (Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is enabled.');
        }

        $response = $this->get('/register');

        $response->assertStatus(404);
    }

    public function test_new_users_can_register(): void
    {
        if (! Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is not enabled.');
        }

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registered_users_are_customers_without_admin_panel_access(): void
    {
        $this->post('/register', [
            'name' => 'Calon Jamaah',
            'email' => 'jamaah@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'super_admin',
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        ]);

        $user = Customer::where('email', 'jamaah@example.com')->firstOrFail();

        $this->assertSame('081234567890', $user->phone);
        $this->assertDatabaseHas('customers', ['email' => 'jamaah@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'jamaah@example.com']);
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
    }

    public function test_registration_cannot_reuse_an_admin_email(): void
    {
        User::factory()->admin()->create(['email' => 'same@example.com']);

        $this->post('/register', [
            'name' => 'Calon Jamaah',
            'email' => 'same@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors(['email']);

        $this->assertDatabaseMissing('customers', ['email' => 'same@example.com']);
    }

    public function test_new_users_are_emailed_a_verification_link(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Calon Jamaah',
            'email' => 'jamaah@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        ]);

        Notification::assertSentTo(Customer::where('email', 'jamaah@example.com')->sole(), VerifyEmail::class);
    }
}
