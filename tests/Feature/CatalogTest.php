<?php

namespace Tests\Feature;

use App\Models\Airline;
use App\Models\Airport;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_the_home_page_lists_popular_destinations_from_bookable_tickets(): void
    {
        Airport::factory()->create(['code' => 'JED', 'city' => 'Jeddah', 'photo_path' => 'airports/jeddah.jpg']);
        Airport::factory()->create(['code' => 'MED', 'city' => 'Madinah']);
        FlightTicket::factory()->count(2)->sequence(['price_adult' => 15_000_000], ['price_adult' => 11_200_000])
            ->create(['destination_code' => 'JED']);
        FlightTicket::factory()->create(['destination_code' => 'MED', 'price_adult' => 9_000_000]);
        FlightTicket::factory()->inactive()->create(['destination_code' => 'KUL']);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('popularDestinations', 2)
            ->where('popularDestinations.0.code', 'JED')
            ->where('popularDestinations.0.city', 'Jeddah')
            ->where('popularDestinations.0.ticket_count', 2)
            ->where('popularDestinations.0.starting_price', 11_200_000)
            ->where('popularDestinations.0.photo_url', Storage::disk('public')->url('airports/jeddah.jpg'))
            ->where('popularDestinations.1.code', 'MED')
            ->where('popularDestinations.1.photo_url', null));
    }

    public function test_the_home_page_lists_every_airline_as_a_partner(): void
    {
        Airline::factory()->create(['code' => 'MS', 'name' => 'EgyptAir']);
        Airline::factory()->create(['code' => 'GA', 'name' => 'Garuda Indonesia']);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('partners', 2)
            ->where('partners.0.code', 'MS')
            ->where('partners.1.code', 'GA'));
    }

    public function test_the_home_page_shows_tickets_for_the_chosen_month(): void
    {
        FlightTicket::factory()->create(['departure_date' => '2027-02-10']);
        $march = FlightTicket::factory()->create(['departure_date' => '2027-03-05']);

        $response = $this->get('/?bulan=2027-03');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('selectedMonth', '2027-03')
            ->has('flightTickets.data', 1)
            ->where('flightTickets.data.0.id', $march->id)
            ->where('searchOptions.months.0.count', 1)
            ->has('searchOptions.months', 2));
    }

    public function test_a_departure_on_the_last_day_of_the_month_counts_for_that_month(): void
    {
        $lastDay = FlightTicket::factory()->create(['departure_date' => '2027-03-31 14:30:00']);

        $response = $this->get('/tiket-pesawat?month=2027-03');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $lastDay->id));
    }

    public function test_the_home_page_defaults_to_the_earliest_month_with_tickets(): void
    {
        $february = FlightTicket::factory()->create(['departure_date' => '2027-02-10']);
        FlightTicket::factory()->create(['departure_date' => '2027-03-05']);

        $response = $this->get('/?bulan=2030-01');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('selectedMonth', '2027-02')
            ->where('flightTickets.data.0.id', $february->id));
    }

    public function test_tickets_without_enough_seats_for_the_party_are_hidden(): void
    {
        $roomy = FlightTicket::factory()->create(['total_seats' => 10]);
        FlightTicket::factory()->create(['total_seats' => 3]);

        $response = $this->get('/tiket-pesawat?passengers=4');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $roomy->id));
    }

    public function test_umroh_packages_can_be_filtered_by_departure_airport_and_party_size(): void
    {
        $match = UmrohPackage::factory()->create(['departure_airport_code' => 'SUB', 'total_seats' => 45]);
        UmrohPackage::factory()->create(['departure_airport_code' => 'CGK', 'total_seats' => 45]);
        UmrohPackage::factory()->create(['departure_airport_code' => 'SUB', 'total_seats' => 2]);

        $response = $this->get('/paket-umroh?origin=sub&pilgrims=4');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('packages.data', 1)
            ->where('packages.data.0.id', $match->id));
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

    public function test_tickets_can_be_searched_across_a_date_range(): void
    {
        FlightTicket::factory()->create(['departure_date' => '2027-01-31']);
        $first = FlightTicket::factory()->create(['departure_date' => '2027-02-01']);
        $last = FlightTicket::factory()->create(['departure_date' => '2027-07-31']);
        FlightTicket::factory()->create(['departure_date' => '2027-08-01']);

        $response = $this->get('/tiket-pesawat?date_from=2027-02-01&date_to=2027-07-31&sort=earliest');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 2)
            ->where('tickets.data.0.id', $first->id)
            ->where('tickets.data.1.id', $last->id)
            ->where('facets.total', 2));
    }

    public function test_an_end_date_alone_limits_the_search(): void
    {
        $soon = FlightTicket::factory()->create(['departure_date' => '2027-02-01']);
        FlightTicket::factory()->create(['departure_date' => '2027-09-01']);

        $response = $this->get('/tiket-pesawat?date_to=2027-03-01');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $soon->id));
    }

    public function test_a_date_range_ending_before_it_starts_is_rejected(): void
    {
        $response = $this->get('/tiket-pesawat?date_from=2027-03-01&date_to=2027-02-01');

        $response->assertSessionHasErrors('date_to');
    }

    public function test_results_can_be_narrowed_by_airline_trip_type_transit_and_price(): void
    {
        $saudia = Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $qatar = Airline::factory()->create(['code' => 'QR', 'name' => 'Qatar Airways']);
        $match = FlightTicket::factory()->roundTrip()->for($saudia)->create(['price_adult' => 13_000_000]);
        FlightTicket::factory()->roundTrip()->for($qatar)->create(['price_adult' => 13_000_000]);
        FlightTicket::factory()->for($saudia)->create(['price_adult' => 13_000_000]);
        FlightTicket::factory()->roundTrip()->for($saudia)->create(['price_adult' => 13_000_000, 'transit' => 'DOH']);
        FlightTicket::factory()->roundTrip()->for($saudia)->create(['price_adult' => 16_000_000]);

        $response = $this->get('/tiket-pesawat?airlines[]=SV&trip_type=round_trip&stops[]=direct&max_price=15000000');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $match->id)
            ->where('facets.total', 5)
            ->where('facets.airlines.0.code', 'QR')
            ->where('facets.airlines.0.count', 1)
            ->where('facets.airlines.1.count', 4)
            ->where('facets.price', ['min' => 13_000_000, 'max' => 16_000_000]));
    }

    public function test_results_can_be_sorted_by_seats_left_and_default_to_cheapest(): void
    {
        $cheap = FlightTicket::factory()->create(['price_adult' => 12_000_000, 'total_seats' => 10]);
        $roomy = FlightTicket::factory()->create(['price_adult' => 15_000_000, 'total_seats' => 40]);

        $this->get('/tiket-pesawat')->assertInertia(fn (Assert $page) => $page->where('tickets.data.0.id', $cheap->id));
        $this->get('/tiket-pesawat?sort=seats')->assertInertia(fn (Assert $page) => $page->where('tickets.data.0.id', $roomy->id));
    }

    public function test_the_date_strip_lists_each_departure_day_with_its_lowest_fare(): void
    {
        FlightTicket::factory()->create(['departure_date' => '2027-02-10', 'price_adult' => 14_000_000]);
        FlightTicket::factory()->create(['departure_date' => '2027-02-10', 'price_adult' => 13_500_000]);
        $other = FlightTicket::factory()->create(['departure_date' => '2027-02-15', 'price_adult' => 15_000_000]);

        $response = $this->get('/tiket-pesawat?date=2027-02-15');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $other->id)
            ->where('facets.dates', [
                ['date' => '2027-02-10', 'count' => 2, 'lowest_price' => 13_500_000],
                ['date' => '2027-02-15', 'count' => 1, 'lowest_price' => 15_000_000],
            ]));
    }

    public function test_child_tickets_without_their_own_price_cost_the_adult_price(): void
    {
        $ticket = FlightTicket::factory()->create(['price_adult' => 14_500_000, 'price_child' => null, 'price_infant' => null]);

        $response = $this->get("/tiket-pesawat/{$ticket->slug}");

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('FlightTickets/Show')
            ->where('ticket.slug', $ticket->slug)
            ->where('ticket.prices.child', 14_500_000)
            ->where('ticket.prices.infant', null));
    }

    public function test_public_product_detail_routes_use_slugs_instead_of_numeric_ids(): void
    {
        $ticket = FlightTicket::factory()->create();
        $package = UmrohPackage::factory()->create();

        $this->get("/tiket-pesawat/{$ticket->slug}")->assertOk();
        $this->get("/paket-umroh/{$package->slug}")->assertOk();

        $this->get("/tiket-pesawat/{$ticket->id}")->assertNotFound();
        $this->get("/paket-umroh/{$package->id}")->assertNotFound();
    }

    public function test_flight_ticket_slugs_are_opaque_and_umroh_package_slugs_remain_unique(): void
    {
        $ticket = FlightTicket::factory()->create(['pnr' => 'DUP 123']);
        $duplicateTicket = FlightTicket::factory()
            ->for($ticket->airline)
            ->create(['pnr' => 'DUP-123']);
        $package = UmrohPackage::factory()->create(['name' => 'Paket Umroh', 'code' => 'UMR 01']);
        $duplicatePackage = UmrohPackage::factory()->create(['name' => 'Paket Umroh', 'code' => 'UMR-01']);

        $this->assertNotSame($ticket->slug, $duplicateTicket->slug);
        $this->assertStringNotContainsString('dup-123', strtolower($ticket->slug));
        $this->assertStringNotContainsString('dup-123', strtolower($duplicateTicket->slug));
        $this->assertSame("{$package->slug}-2", $duplicatePackage->slug);
    }

    public function test_hidden_tickets_and_packages_are_not_found(): void
    {
        $ticket = FlightTicket::factory()->inactive()->create();
        $package = UmrohPackage::factory()->create(['status' => 'inactive']);

        $this->get("/tiket-pesawat/{$ticket->slug}")->assertNotFound();
        $this->get("/paket-umroh/{$package->slug}")->assertNotFound();
    }

    public function test_umroh_packages_only_offer_priced_room_types(): void
    {
        $package = UmrohPackage::factory()->create(['price_triple' => null, 'includes' => 'Tiket PP; Visa ;Hotel']);

        $response = $this->get("/paket-umroh/{$package->slug}");

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('umrohPackage.slug', $package->slug)
            ->component('UmrohPackages/Show')
            ->where('umrohPackage.room_prices.0.value', 'quad')
            ->where('umrohPackage.room_prices.1.value', 'double')
            ->has('umrohPackage.room_prices', 2)
            ->where('umrohPackage.includes', ['Tiket PP', 'Visa', 'Hotel']));
    }

    public function test_umroh_package_detail_shows_photo_description_and_numbered_itinerary(): void
    {
        $package = UmrohPackage::factory()->create([
            'image_path' => 'umroh-packages/kaaba.jpg',
            'description' => 'Program umroh bersama muthawwif berpengalaman.',
            'itinerary' => [
                ['title' => 'Berangkat dari Jakarta', 'description' => 'Kumpul di bandara.'],
                ['title' => '', 'description' => 'Item tanpa judul diabaikan.'],
                ['title' => 'Umroh pertama', 'description' => null],
            ],
        ]);

        $response = $this->get("/paket-umroh/{$package->slug}");

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('umrohPackage.image_url', Storage::disk('public')->url('umroh-packages/kaaba.jpg'))
            ->where('umrohPackage.description', 'Program umroh bersama muthawwif berpengalaman.')
            ->where('umrohPackage.itinerary', [
                ['day' => 1, 'title' => 'Berangkat dari Jakarta', 'description' => 'Kumpul di bandara.'],
                ['day' => 2, 'title' => 'Umroh pertama', 'description' => null],
            ]));
    }

    public function test_umroh_packages_without_a_photo_use_a_default_holy_city_photo(): void
    {
        $package = UmrohPackage::factory()->create();

        $this->get("/paket-umroh/{$package->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('umrohPackage.image_url', fn (string $url): bool => str_contains($url, '/images/umroh/'))
            ->where('umrohPackage.itinerary', []));
    }
}
