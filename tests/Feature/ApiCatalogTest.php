<?php

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\BankAccount;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_tickets_are_listed_with_filters_and_pagination(): void
    {
        $match = FlightTicket::factory()->create(['origin_code' => 'SUB', 'departure_date' => '2027-02-10']);
        FlightTicket::factory()->create(['origin_code' => 'CGK', 'departure_date' => '2027-02-10']);
        FlightTicket::factory()->inactive()->create(['origin_code' => 'SUB', 'departure_date' => '2027-02-10']);

        $response = $this->getJson('/api/v1/flight-tickets?origin=sub&month=2027-02');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_an_invalid_month_filter_is_rejected(): void
    {
        $this->getJson('/api/v1/flight-tickets?month=Februari')->assertUnprocessable()->assertJsonValidationErrors('month');
    }

    public function test_search_options_list_only_routes_with_bookable_tickets(): void
    {
        FlightTicket::factory()->create(['origin_code' => 'SUB', 'departure_date' => '2027-02-10']);
        FlightTicket::factory()->inactive()->create(['origin_code' => 'KNO']);

        $response = $this->getJson('/api/v1/flight-tickets/search-options');

        $response->assertOk()
            ->assertJsonPath('data.origins.0.code', 'SUB')
            ->assertJsonCount(1, 'data.origins')
            ->assertJsonPath('data.months.0.value', '2027-02');
    }

    public function test_facets_summarise_dates_and_airlines_for_the_searched_route(): void
    {
        FlightTicket::factory()->count(2)->sequence(['price_adult' => 14_000_000], ['price_adult' => 12_000_000])
            ->create(['destination_code' => 'JED', 'departure_date' => '2027-02-10']);
        FlightTicket::factory()->create(['destination_code' => 'JED', 'departure_date' => '2027-02-12', 'price_adult' => 13_000_000]);
        FlightTicket::factory()->create(['destination_code' => 'MED', 'departure_date' => '2027-02-10']);

        $response = $this->getJson('/api/v1/flight-tickets/facets?destination=jed');

        $response->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.dates.0', ['date' => '2027-02-10', 'count' => 2, 'lowest_price' => 12_000_000])
            ->assertJsonPath('data.dates.1.date', '2027-02-12')
            ->assertJsonPath('data.price', ['min' => 12_000_000, 'max' => 14_000_000]);
    }

    public function test_facets_reject_an_invalid_filter_with_422(): void
    {
        $this->getJson('/api/v1/flight-tickets/facets?month=Februari')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('month');
    }

    public function test_destinations_list_bookable_routes_busiest_first_with_photo_and_lowest_price(): void
    {
        Airport::factory()->create(['code' => 'JED', 'city' => 'Jeddah', 'photo_path' => 'airports/jeddah.jpg']);
        Airport::factory()->create(['code' => 'MED', 'city' => 'Madinah', 'photo_path' => null]);
        FlightTicket::factory()->count(2)->sequence(['price_adult' => 15_000_000], ['price_adult' => 12_500_000])
            ->create(['destination_code' => 'JED']);
        FlightTicket::factory()->create(['destination_code' => 'MED', 'price_adult' => 9_000_000]);
        FlightTicket::factory()->inactive()->create(['destination_code' => 'KUL']);
        FlightTicket::factory()->departed()->create(['destination_code' => 'DXB']);

        $response = $this->getJson('/api/v1/destinations');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'JED')
            ->assertJsonPath('data.0.city', 'Jeddah')
            ->assertJsonPath('data.0.ticket_count', 2)
            ->assertJsonPath('data.0.starting_price', 12_500_000)
            ->assertJsonPath('data.0.photo_url', Storage::disk('public')->url('airports/jeddah.jpg'))
            ->assertJsonPath('data.1.code', 'MED')
            ->assertJsonPath('data.1.photo_url', null);
    }

    public function test_hidden_products_are_not_found(): void
    {
        $ticket = FlightTicket::factory()->inactive()->create();
        $package = UmrohPackage::factory()->create(['status' => 'inactive']);

        $this->getJson("/api/v1/flight-tickets/{$ticket->id}")->assertNotFound();
        $this->getJson("/api/v1/umroh-packages/{$package->id}")->assertNotFound();
    }

    public function test_an_umroh_package_shows_its_room_prices(): void
    {
        $package = UmrohPackage::factory()->create(['price_quad' => 32_500_000, 'price_triple' => null, 'price_double' => null]);

        $response = $this->getJson("/api/v1/umroh-packages/{$package->id}");

        $response->assertOk()
            ->assertJsonCount(1, 'data.room_prices')
            ->assertJsonPath('data.room_prices.0.price', 32_500_000);
    }

    public function test_only_active_bank_accounts_are_listed(): void
    {
        $active = BankAccount::factory()->create();
        BankAccount::factory()->create(['is_active' => false]);

        $this->getJson('/api/v1/bank-accounts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.account_number', $active->account_number);
    }
}
