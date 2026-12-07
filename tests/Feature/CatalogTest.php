<?php

namespace Tests\Feature;

use App\Models\Airline;
use App\Models\CatalogProduct;
use App\Models\Customer;
use App\Models\FlightTicket;
use Database\Seeders\CatalogProductSeeder;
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

        $response = $this->get('/');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('flightTickets.data', 1)
            ->where('flightTickets.data.0.id', $bookable->id));
    }

    public function test_popular_destinations_link_to_paket_la(): void
    {
        $this->seed(CatalogProductSeeder::class);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('popularDestinations', 5)
            ->where('popularDestinations.0.slug', 'mesir')
            ->where('popularDestinations.0.package_count', 2));

        $this->get(route('catalog.paket-la', ['slug' => 'mesir']))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->where('region', 'mesir')
            ->has('items', 2));
    }

    public function test_catalog_hides_products_whose_minimum_group_is_larger_than_the_chosen_pax(): void
    {
        $this->seed(CatalogProductSeeder::class);

        $this->get(route('catalog.paket-la', ['slug' => 'mesir', 'pax' => 10]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('pax', 10)
            ->has('items', 1)
            ->where('items.0.min_pax', 10)
            ->where('items.0.price_tier', 10));

        $this->get(route('catalog.visa', ['pax' => 5]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('items', 6));
    }

    public function test_catalog_accepts_a_typed_pax_count_and_prices_it_at_the_lower_tier(): void
    {
        $this->seed(CatalogProductSeeder::class);

        $this->get(route('catalog.paket-la', ['slug' => 'mesir', 'pax' => 23]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('pax', 23)
            ->has('items', 1)
            ->where('items.0.price_tier', 10));

        $this->get(route('catalog.paket-la', ['pax' => 0]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('pax', null));
        $this->get(route('catalog.paket-la', ['pax' => 501]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('pax', null));
    }

    public function test_a_catalog_product_opens_its_detail_page_with_group_prices(): void
    {
        $product = CatalogProduct::factory()->create([
            'title' => 'Cairo Explorer',
            'min_pax' => 10,
            'price_per_pax' => 10_000_000,
            'itinerary' => [['title' => 'Tiba di Kairo', 'description' => 'Check-in hotel.', 'meals' => 'Malam']],
        ]);

        $this->get(route('catalog.show', $product))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Show')
            ->where('product.title', 'Cairo Explorer')
            ->where('product.price_per_pax', 9_700_000)
            ->has('product.tier_prices', 4)
            ->where('product.tier_prices.3.price', 9_000_000)
            ->where('product.image_url', '/images/destinations/mesir.jpg')
            ->where('product.itinerary.0.title', 'Tiba di Kairo'));
    }

    public function test_an_uploaded_photo_replaces_the_stock_destination_photo(): void
    {
        $visa = CatalogProduct::factory()->create([
            'type' => 'visa',
            'region' => 'jepang',
            'image_path' => 'catalog/jepang.jpg',
        ]);

        $this->get(route('catalog.show', $visa))->assertInertia(fn (Assert $page) => $page
            ->where('product.image_url', Storage::disk('public')->url('catalog/jepang.jpg')));
    }

    public function test_inactive_catalog_products_are_hidden(): void
    {
        $product = CatalogProduct::factory()->inactive()->create();

        $this->get(route('catalog.show', $product))->assertNotFound();
        $this->get(route('catalog.paket-la'))->assertInertia(fn (Assert $page) => $page->has('items', 0));
    }

    public function test_the_order_button_opens_the_inquiry_form_for_each_product_type(): void
    {
        CatalogProduct::factory()->create(['type' => 'visa', 'region' => 'jepang', 'title' => 'Visa Jepang']);

        $this->get(route('inquiry.group', ['slug' => 'asia']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Inquiry/Create')->where('type', 'group')->where('destination', 'Asia'));
        $this->get(route('inquiry.paket-la', ['slug' => 'mesir']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('type', 'paket-la')->where('destination', 'Mesir'));
        $this->get(route('inquiry.visa', ['slug' => 'jepang']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('type', 'visa')->where('destination', 'Visa Jepang'));
        $this->get(route('inquiry.visa', ['slug' => 'antartika']))->assertNotFound();
    }

    public function test_the_group_page_lists_only_group_tickets_for_the_region_and_group_size(): void
    {
        $regular = FlightTicket::factory()->create();
        $asiaForTen = FlightTicket::factory()->create(['group_region' => 'asia', 'min_pax' => 10]);
        $asiaForFifty = FlightTicket::factory()->create(['group_region' => 'asia', 'min_pax' => 50]);
        $umroh = FlightTicket::factory()->create(['group_region' => 'umroh', 'min_pax' => 10]);

        $this->get(route('catalog.group', ['slug' => 'asia', 'passengers' => 30]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('FlightTickets/Index')
            ->where('group.region', 'asia')
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $asiaForTen->id)
            ->where('tickets.data.0.min_pax', 10));

        $this->get(route('catalog.group'))->assertInertia(fn (Assert $page) => $page->has('tickets.data', 3));

        $this->get(route('flight-tickets.index'))->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $regular->id));
    }

    public function test_sold_out_tickets_stay_searchable_but_are_listed_last_and_cannot_be_booked(): void
    {
        $soldOut = FlightTicket::factory()->soldOut()->create(['price_adult' => 1_000_000]);
        $available = FlightTicket::factory()->create(['price_adult' => 9_000_000]);

        $this->get(route('flight-tickets.index', ['passengers' => 5]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 2)
            ->where('tickets.data.0.id', $available->id)
            ->where('tickets.data.0.sold_out', false)
            ->where('tickets.data.1.id', $soldOut->id)
            ->where('tickets.data.1.sold_out', true));

        $this->get(route('flight-tickets.show', $soldOut))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('ticket.sold_out', true)
            ->where('ticket.is_bookable', false));

        $this->actingAs(Customer::factory()->create())
            ->get(route('flight-bookings.create', $soldOut))
            ->assertRedirect(route('flight-tickets.show', $soldOut));
    }

    public function test_a_group_ticket_with_fewer_seats_left_than_its_minimum_group_is_sold_out(): void
    {
        $ticket = FlightTicket::factory()->create(['group_region' => 'asia', 'min_pax' => 50, 'total_seats' => 60, 'booked_seats' => 39]);

        $this->get(route('flight-tickets.show', $ticket))->assertInertia(fn (Assert $page) => $page
            ->where('ticket.available_seats', 21)
            ->where('ticket.sold_out', true)
            ->where('ticket.is_bookable', false));

        $this->get(route('catalog.group'))->assertInertia(fn (Assert $page) => $page->where('tickets.data.0.sold_out', true));
    }

    public function test_unknown_catalog_regions_are_not_found(): void
    {
        $this->get('/group/antartika')->assertNotFound();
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

        $this->get("/tiket-pesawat/{$ticket->slug}")->assertOk();
        $this->get("/tiket-pesawat/{$ticket->id}")->assertNotFound();
    }

    public function test_flight_ticket_slugs_are_opaque(): void
    {
        $ticket = FlightTicket::factory()->create(['pnr' => 'DUP 123']);
        $duplicateTicket = FlightTicket::factory()
            ->for($ticket->airline)
            ->create(['pnr' => 'DUP-123']);

        $this->assertNotSame($ticket->slug, $duplicateTicket->slug);
        $this->assertStringNotContainsString('dup-123', strtolower($ticket->slug));
        $this->assertStringNotContainsString('dup-123', strtolower($duplicateTicket->slug));
    }

    public function test_hidden_tickets_are_not_found(): void
    {
        $ticket = FlightTicket::factory()->inactive()->create();

        $this->get("/tiket-pesawat/{$ticket->slug}")->assertNotFound();
    }
}
