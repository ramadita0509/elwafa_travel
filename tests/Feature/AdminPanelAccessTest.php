<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_cannot_open_the_admin_panel(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($customer, 'admin')->get('/admin')->assertForbidden();
    }

    public function test_a_public_website_login_does_not_open_the_admin_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'web')->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admins_cannot_log_in_through_the_public_login_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun admin hanya bisa masuk melalui panel admin.']);

        $this->assertGuest('web');
    }

    public function test_logging_out_of_the_admin_panel_keeps_the_website_session(): void
    {
        $customer = Customer::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($customer, 'web')->actingAs($admin, 'admin')
            ->post('/admin/logout');

        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($customer, 'web');
    }

    public function test_logging_out_of_the_website_keeps_the_admin_session(): void
    {
        $customer = Customer::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'admin')->actingAs($customer, 'web')
            ->post('/logout');

        $this->assertGuest('web');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'tiket pesawat' => ['/admin/flight-tickets'],
            'tambah tiket' => ['/admin/flight-tickets/create'],
            'paket umroh' => ['/admin/umroh-packages'],
            'tambah paket' => ['/admin/umroh-packages/create'],
            'pesanan' => ['/admin/bookings'],
            'pelanggan' => ['/admin/customers'],
            'import' => ['/admin/import-inventory'],
            'rekening bank' => ['/admin/bank-accounts'],
            'maskapai' => ['/admin/airlines'],
            'bandara' => ['/admin/airports'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_admins_can_open_admin_pages(string $url): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'admin')->get($url)->assertOk();
    }

    public function test_admin_product_edit_pages_resolve_slugs_and_reject_numeric_ids(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = FlightTicket::factory()->create();
        $package = UmrohPackage::factory()->create();

        $ticketEditUrl = route('filament.admin.resources.flight-tickets.edit', $ticket);
        $packageEditUrl = route('filament.admin.resources.umroh-packages.edit', $package);

        $this->assertStringContainsString("/admin/flight-tickets/{$ticket->slug}/edit", $ticketEditUrl);
        $this->assertStringContainsString("/admin/umroh-packages/{$package->slug}/edit", $packageEditUrl);

        $this->actingAs($admin, 'admin')->get($ticketEditUrl)->assertOk();
        $this->get($packageEditUrl)->assertOk();
        $this->get("/admin/flight-tickets/{$ticket->id}/edit")->assertNotFound();
        $this->get("/admin/umroh-packages/{$package->id}/edit")->assertNotFound();
    }

    public function test_only_super_admins_can_manage_users(): void
    {
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($admin, 'admin')->get('/admin/users')->assertForbidden();
        $this->actingAs($superAdmin, 'admin')->get('/admin/users')->assertOk();
    }

    public function test_admin_and_customer_directories_show_only_their_own_account_types(): void
    {
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($admin, 'admin')->get('/admin/customers')->assertOk();

        Livewire::test(ListCustomers::class)
            ->assertSee($customer->email)
            ->assertDontSee($admin->email);

        $this->actingAs($superAdmin, 'admin');
        Livewire::test(ManageUsers::class)
            ->assertSee($admin->email)
            ->assertDontSee($customer->email);
    }

    public function test_customer_directory_only_shows_customers_with_verified_emails(): void
    {
        $admin = User::factory()->admin()->create();
        $verifiedCustomer = Customer::factory()->create();
        $unverifiedCustomer = Customer::factory()->unverified()->create();

        $this->actingAs($admin, 'admin')->get('/admin/customers')->assertOk();

        Livewire::test(ListCustomers::class)
            ->assertSee($verifiedCustomer->email)
            ->assertDontSee($unverifiedCustomer->email);
    }
}
