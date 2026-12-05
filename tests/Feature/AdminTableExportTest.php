<?php

namespace Tests\Feature;

use App\Filament\Resources\Airlines\Pages\ManageAirlines;
use App\Filament\Resources\Airports\Pages\ManageAirports;
use App\Filament\Resources\BankAccounts\Pages\ManageBankAccounts;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\FlightTickets\Pages\ListFlightTickets;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\UmrohPackages\Pages\ListUmrohPackages;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\Invoice;
use App\Models\UmrohPackage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTableExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->superAdmin()->create(), 'admin');
    }

    public function test_admins_can_search_bookings_by_several_codes_at_once(): void
    {
        $wanted = collect(['EWF-MFPPXL', 'EWF-EDXNT7', 'EWF-MNF5HZ'])
            ->map(fn (string $code): Booking => Booking::factory()->create(['code' => $code]));
        $other = Booking::factory()->create(['code' => 'EWF-OTHER1']);

        Livewire::test(ListBookings::class)
            ->searchTable('EWF-MFPPXL,EWF-EDXNT7, EWF-MNF5HZ')
            ->assertCanSeeTableRecords($wanted)
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_admins_can_search_invoices_by_several_numbers_at_once(): void
    {
        $first = Invoice::factory()->create(['invoice_number' => 'INV-20261201-0001']);
        $second = Invoice::factory()->create(['invoice_number' => 'INV-20261201-0002']);
        $other = Invoice::factory()->create(['invoice_number' => 'INV-20261201-0003']);

        Livewire::test(ListInvoices::class)
            ->searchTable("INV-20261201-0001\nINV-20261201-0002")
            ->assertCanSeeTableRecords([$first, $second])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_the_excel_export_only_contains_bookings_in_the_chosen_date_range(): void
    {
        Booking::factory()->create(['code' => 'EWF-BEFORE', 'created_at' => '2026-11-30 23:00:00']);
        Booking::factory()->create(['code' => 'EWF-INSIDE', 'created_at' => '2026-12-02 10:00:00', 'contact_phone' => '081234567890']);
        Booking::factory()->create(['code' => 'EWF-AFTERS', 'created_at' => '2026-12-04 08:00:00']);

        $component = Livewire::test(ListBookings::class)
            ->callAction('export', data: ['format' => 'xlsx', 'from' => '2026-12-01', 'until' => '2026-12-03'])
            ->assertHasNoActionErrors();

        $rows = $this->downloadedSpreadsheetRows($component);

        $this->assertSame('Kode booking', $rows[3][0]);
        $this->assertSame(['EWF-INSIDE'], array_column(array_slice($rows, 4), 0));
        $this->assertSame('081234567890', $rows[4][4]);
    }

    public function test_the_export_follows_the_table_search(): void
    {
        Invoice::factory()->create(['invoice_number' => 'INV-20261201-0001']);
        Invoice::factory()->create(['invoice_number' => 'INV-20261201-0002']);
        Invoice::factory()->create(['invoice_number' => 'INV-20261201-0003']);

        $component = Livewire::test(ListInvoices::class)
            ->searchTable('INV-20261201-0001, INV-20261201-0003')
            ->callAction('export', data: ['format' => 'xlsx']);

        $exportedNumbers = array_column(array_slice($this->downloadedSpreadsheetRows($component), 4), 0);
        sort($exportedNumbers);

        $this->assertSame(['INV-20261201-0001', 'INV-20261201-0003'], $exportedNumbers);
    }

    public function test_admins_can_export_as_pdf(): void
    {
        Booking::factory()->create();

        $component = Livewire::test(ListBookings::class)
            ->callAction('export', data: ['format' => 'pdf']);

        $this->assertStringEndsWith('.pdf', data_get($component->effects, 'download.name'));
        $this->assertStringStartsWith('%PDF', base64_decode(data_get($component->effects, 'download.content')));
    }

    public function test_the_end_date_cannot_be_before_the_start_date(): void
    {
        Livewire::test(ListBookings::class)
            ->callAction('export', data: ['format' => 'xlsx', 'from' => '2026-12-05', 'until' => '2026-12-01'])
            ->assertHasActionErrors(['until'])
            ->assertNoFileDownloaded();
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('adminTablePages')]
    public function test_every_admin_table_exports_its_records(string $page, string $model): void
    {
        $record = $model::factory()->create();

        $rows = $this->downloadedSpreadsheetRows(Livewire::test($page)->callAction('export', data: ['format' => 'xlsx']));
        $this->assertGreaterThanOrEqual(1, count(array_slice($rows, 4)));

        $selectedRows = $this->downloadedSpreadsheetRows(Livewire::test($page)->callTableBulkAction('exportSelected', [$record], data: ['format' => 'xlsx']));
        $this->assertCount(1, array_slice($selectedRows, 4));
    }

    /**
     * @return array<string, array{class-string, class-string}>
     */
    public static function adminTablePages(): array
    {
        return [
            'pesanan' => [ListBookings::class, Booking::class],
            'invoice' => [ListInvoices::class, Invoice::class],
            'pelanggan' => [ListCustomers::class, Customer::class],
            'admin' => [ManageUsers::class, User::class],
            'maskapai' => [ManageAirlines::class, Airline::class],
            'bandara' => [ManageAirports::class, Airport::class],
            'rekening bank' => [ManageBankAccounts::class, BankAccount::class],
            'tiket pesawat' => [ListFlightTickets::class, FlightTicket::class],
            'paket umroh' => [ListUmrohPackages::class, UmrohPackage::class],
        ];
    }

    /**
     * @return list<list<mixed>>
     */
    private function downloadedSpreadsheetRows(Testable $component): array
    {
        $this->assertStringEndsWith('.xlsx', data_get($component->effects, 'download.name'));

        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
        file_put_contents($path, base64_decode(data_get($component->effects, 'download.content')));

        try {
            return IOFactory::load($path)->getActiveSheet()->toArray(formatData: false);
        } finally {
            unlink($path);
        }
    }
}
