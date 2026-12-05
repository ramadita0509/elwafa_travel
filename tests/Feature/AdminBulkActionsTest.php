<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Filament\Resources\BankAccounts\Pages\ManageBankAccounts;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\FlightTickets\Pages\ListFlightTickets;
use App\Filament\Resources\UmrohPackages\Pages\ListUmrohPackages;
use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminBulkActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    public function test_admins_can_export_only_the_selected_bookings(): void
    {
        $selected = Booking::factory()->count(2)->create();
        Booking::factory()->create(['code' => 'EWF-NOTSEL']);

        $component = Livewire::test(ListBookings::class)
            ->callTableBulkAction('exportSelected', $selected, data: ['format' => 'xlsx']);

        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
        file_put_contents($path, base64_decode(data_get($component->effects, 'download.content')));
        $exportedCodes = array_column(array_slice(IOFactory::load($path)->getActiveSheet()->toArray(), 4), 0);
        unlink($path);

        sort($exportedCodes);
        $this->assertSame($selected->pluck('code')->sort()->values()->all(), $exportedCodes);
    }

    public function test_mass_edit_changes_only_the_filled_fields_of_the_selected_tickets(): void
    {
        $selected = FlightTicket::factory()->count(2)->create(['price_adult' => 14_500_000, 'total_seats' => 40]);
        $untouched = FlightTicket::factory()->create(['price_adult' => 14_500_000]);

        Livewire::test(ListFlightTickets::class)
            ->callTableBulkAction('massEdit', $selected, data: ['status' => TicketStatus::Inactive->value, 'price_adult' => 13_000_000])
            ->assertHasNoTableBulkActionErrors();

        foreach ($selected as $ticket) {
            $ticket->refresh();
            $this->assertSame(TicketStatus::Inactive, $ticket->status);
            $this->assertSame(13_000_000, $ticket->price_adult);
            $this->assertSame(40, $ticket->total_seats);
        }

        $this->assertSame(14_500_000, $untouched->fresh()->price_adult);
        $this->assertSame(TicketStatus::Active, $untouched->fresh()->status);
    }

    public function test_mass_edit_skips_packages_with_more_seats_booked_than_the_new_total(): void
    {
        $roomy = UmrohPackage::factory()->create(['total_seats' => 45, 'booked_seats' => 5]);
        $busy = UmrohPackage::factory()->create(['total_seats' => 45, 'booked_seats' => 30]);

        Livewire::test(ListUmrohPackages::class)
            ->callTableBulkAction('massEdit', [$roomy, $busy], data: ['total_seats' => 20]);

        $this->assertSame(20, $roomy->fresh()->total_seats);
        $this->assertSame(45, $busy->fresh()->total_seats);
    }

    public function test_mass_edit_can_deactivate_bank_accounts(): void
    {
        $accounts = BankAccount::factory()->count(2)->create(['is_active' => true]);

        Livewire::test(ManageBankAccounts::class)
            ->callTableBulkAction('massEdit', $accounts, data: ['is_active' => '0']);

        $accounts->each(fn (BankAccount $account) => $this->assertFalse($account->fresh()->is_active));
    }

    public function test_mass_edit_without_any_field_changes_nothing(): void
    {
        $ticket = FlightTicket::factory()->create(['price_adult' => 14_500_000, 'status' => TicketStatus::Active]);

        Livewire::test(ListFlightTickets::class)
            ->callTableBulkAction('massEdit', [$ticket], data: []);

        $this->assertSame(14_500_000, $ticket->fresh()->price_adult);
        $this->assertSame(TicketStatus::Active, $ticket->fresh()->status);
    }
}
