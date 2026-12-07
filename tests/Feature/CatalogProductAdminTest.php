<?php

namespace Tests\Feature;

use App\Enums\CatalogProductType;
use App\Filament\Resources\FlightTickets\Pages\ListFlightTickets;
use App\Filament\Resources\GroupTickets\Pages\ListGroupTickets;
use App\Filament\Resources\PaketLaPackages\Pages\ManagePaketLaPackages;
use App\Models\CatalogProduct;
use App\Models\FlightTicket;
use App\Models\User;
use Filament\Actions\CreateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogProductAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_creates_a_paket_la_that_appears_only_in_its_own_menu(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $visa = CatalogProduct::factory()->create(['type' => CatalogProductType::Visa, 'region' => 'jepang']);

        Livewire::test(ManagePaketLaPackages::class)
            ->callAction(CreateAction::class, [
                'title' => 'Turki Hemat 7 Hari',
                'region' => 'turki',
                'min_pax' => 10,
                'price_per_pax' => 10_900_000,
                'sort_order' => 0,
                'is_active' => true,
            ])
            ->assertHasNoActionErrors()
            ->assertCanNotSeeTableRecords([$visa]);

        $package = CatalogProduct::query()->where('title', 'Turki Hemat 7 Hari')->sole();
        $this->assertSame(CatalogProductType::PaketLa, $package->type);
        $this->assertSame('turki-hemat-7-hari', $package->slug);
    }

    public function test_group_tickets_and_regular_flight_tickets_have_separate_admin_menus(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $flight = FlightTicket::factory()->create();
        $group = FlightTicket::factory()->create(['group_region' => 'umroh', 'min_pax' => 30]);

        Livewire::test(ListGroupTickets::class)
            ->assertCanSeeTableRecords([$group])
            ->assertCanNotSeeTableRecords([$flight]);

        Livewire::test(ListFlightTickets::class)
            ->assertCanSeeTableRecords([$flight])
            ->assertCanNotSeeTableRecords([$group]);
    }
}
