<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_cannot_open_the_admin_panel(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get('/admin')->assertForbidden();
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

        $this->actingAs($admin)->get($url)->assertOk();
    }

    public function test_only_super_admins_can_manage_users(): void
    {
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($admin)->get('/admin/users')->assertForbidden();
        $this->actingAs($superAdmin)->get('/admin/users')->assertOk();
    }
}
