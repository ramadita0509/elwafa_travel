<?php

namespace Tests\Feature;

use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_lists_only_bookable_products(): void
    {
        $bookable = FlightTicket::factory()->create();
        FlightTicket::factory()->inactive()->create();
        FlightTicket::factory()->departed()->create();
        FlightTicket::factory()->soldOut()->create();
        $package = UmrohPackage::factory()->create();

        $response = $this->get('/');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('flightTickets.data', 1)
            ->where('flightTickets.data.0.id', $bookable->id)
            ->has('umrohPackages.data', 1)
            ->where('umrohPackages.data.0.id', $package->id));
    }

    public function test_tickets_can_be_filtered_by_route_and_month(): void
    {
        $match = FlightTicket::factory()->create(['origin_code' => 'SUB', 'departure_date' => '2027-02-10']);
        FlightTicket::factory()->create(['origin_code' => 'CGK', 'departure_date' => '2027-02-10']);
        FlightTicket::factory()->create(['origin_code' => 'SUB', 'departure_date' => '2027-03-01']);

        $response = $this->get('/tiket-pesawat?origin=SUB&destination=JED&month=2027-02');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('FlightTickets/Index')
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $match->id));
    }

    public function test_child_tickets_without_their_own_price_cost_the_adult_price(): void
    {
        $ticket = FlightTicket::factory()->create(['price_adult' => 14_500_000, 'price_child' => null, 'price_infant' => null]);

        $response = $this->get("/tiket-pesawat/{$ticket->id}");

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('FlightTickets/Show')
            ->where('ticket.prices.child', 14_500_000)
            ->where('ticket.prices.infant', null));
    }

    public function test_hidden_tickets_and_packages_are_not_found(): void
    {
        $ticket = FlightTicket::factory()->inactive()->create();
        $package = UmrohPackage::factory()->create(['status' => 'inactive']);

        $this->get("/tiket-pesawat/{$ticket->id}")->assertNotFound();
        $this->get("/paket-umroh/{$package->id}")->assertNotFound();
    }

    public function test_umroh_packages_only_offer_priced_room_types(): void
    {
        $package = UmrohPackage::factory()->create(['price_triple' => null, 'includes' => 'Tiket PP; Visa ;Hotel']);

        $response = $this->get("/paket-umroh/{$package->id}");

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('UmrohPackages/Show')
            ->where('umrohPackage.room_prices.0.value', 'quad')
            ->where('umrohPackage.room_prices.1.value', 'double')
            ->has('umrohPackage.room_prices', 2)
            ->where('umrohPackage.includes', ['Tiket PP', 'Visa', 'Hotel']));
    }
}
