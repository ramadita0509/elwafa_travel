<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConfirmEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_verify_their_email_from_the_link(): void
    {
        Event::fake();
        $customer = Customer::factory()->unverified()->create();

        $this->get($this->confirmationUrl($customer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/EmailVerified')
                ->where('email', $customer->email));

        $this->assertTrue($customer->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_a_logged_in_customer_is_sent_to_the_dashboard(): void
    {
        $customer = Customer::factory()->unverified()->create();

        $this->actingAs($customer)
            ->get($this->confirmationUrl($customer))
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertTrue($customer->fresh()->hasVerifiedEmail());
    }

    public function test_a_link_with_the_wrong_hash_is_rejected(): void
    {
        $customer = Customer::factory()->unverified()->create();

        $this->get($this->confirmationUrl($customer, sha1('orang-lain@example.com')))->assertForbidden();

        $this->assertFalse($customer->fresh()->hasVerifiedEmail());
    }

    public function test_an_unsigned_or_expired_link_is_rejected(): void
    {
        $customer = Customer::factory()->unverified()->create();
        $hash = sha1($customer->email);

        $this->get(route('verification.confirm', ['customer' => $customer, 'hash' => $hash]))->assertForbidden();

        $expiredUrl = URL::temporarySignedRoute('verification.confirm', now()->subMinute(), ['customer' => $customer, 'hash' => $hash]);
        $this->get($expiredUrl)->assertForbidden();

        $this->assertFalse($customer->fresh()->hasVerifiedEmail());
    }

    private function confirmationUrl(Customer $customer, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.confirm', now()->addHour(), [
            'customer' => $customer,
            'hash' => $hash ?? sha1($customer->email),
        ]);
    }
}
