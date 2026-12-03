<?php

namespace Tests\Feature;

use App\Enums\ImportStatus;
use App\Enums\TripType;
use App\Imports\InventorySpreadsheetImporter;
use App\Models\Airline;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class InventorySpreadsheetImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Headers exactly as they appear in public/templates/template-import-elwafa.xlsx.
     */
    private const array TICKET_HEADERS = [
        'PNR *', 'Maskapai *', 'Tipe Perjalanan *', 'Asal *', 'Tujuan *', 'Tgl Berangkat *', 'No Penerbangan Pergi *',
        'Jam Berangkat *', 'Jam Tiba *', 'Transit', 'Tgl Pulang', 'No Penerbangan Pulang', 'Jam Berangkat Pulang',
        'Jam Tiba Pulang', 'Kelas', 'Bagasi (kg)', 'Jumlah Seat *', 'Harga Dewasa (Rp) *', 'Harga Anak (Rp)',
        'Harga Bayi (Rp)', 'Batas Pelunasan', 'Status *', 'Catatan',
    ];

    private const array PACKAGE_HEADERS = [
        'Kode Paket *', 'Nama Paket *', 'Jumlah Hari *', 'Tgl Berangkat *', 'Tgl Pulang *', 'Maskapai *', 'PNR',
        'Bandara Keberangkatan *', 'Rute', 'Hotel Makkah', 'Bintang Makkah', 'Hotel Madinah', 'Bintang Madinah',
        'Jumlah Seat *', 'Harga Quad (Rp) *', 'Harga Triple (Rp)', 'Harga Double (Rp)', 'Termasuk', 'Tidak Termasuk',
        'Uang Muka (Rp)', 'Batas Pelunasan', 'Status *', 'Catatan',
    ];

    public function test_it_creates_tickets_and_packages_and_skips_example_rows(): void
    {
        $saudia = Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $admin = User::factory()->admin()->create();
        $path = $this->storeSpreadsheet(
            tickets: [
                $this->ticketRow(['PNR *' => 'CONTOH1']),
                $this->ticketRow(),
            ],
            packages: [$this->packageRow()],
        );

        $import = $this->importer()->import('local', $path, 'jadwal.xlsx', $admin);

        $this->assertSame(ImportStatus::Completed, $import->status);
        $this->assertSame(2, $import->created_count);
        $this->assertSame(0, $import->failed_count);
        $this->assertTrue($import->user->is($admin));

        $ticket = FlightTicket::sole();
        $this->assertSame('6XQ2PL', $ticket->pnr);
        $this->assertTrue($ticket->airline->is($saudia));
        $this->assertSame(TripType::RoundTrip, $ticket->trip_type);
        $this->assertSame('2027-02-10', $ticket->departure_date->toDateString());
        $this->assertSame('2027-02-24', $ticket->return_date->toDateString());
        $this->assertSame('17:30:00', $ticket->departure_time);
        $this->assertSame(14_500_000, $ticket->price_adult);
        $this->assertTrue($ticket->import->is($import));

        $package = UmrohPackage::sole();
        $this->assertSame('UMR-FEB27-12', $package->code);
        $this->assertSame(32_500_000, $package->price_quad);
    }

    public function test_uploading_the_same_pnr_again_updates_the_ticket_instead_of_duplicating_it(): void
    {
        Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $this->importer()->import('local', $this->storeSpreadsheet([$this->ticketRow()]), 'pertama.xlsx', null);

        $path = $this->storeSpreadsheet([$this->ticketRow(['Harga Dewasa (Rp) *' => 15_000_000])]);
        $analysis = $this->importer()->analyze(Storage::disk('local')->path($path));
        $import = $this->importer()->import('local', $path, 'kedua.xlsx', null);

        $this->assertSame('update', $analysis[InventorySpreadsheetImporter::FLIGHT_TICKETS][0]['action']);
        $this->assertSame(['Harga Dewasa'], $analysis[InventorySpreadsheetImporter::FLIGHT_TICKETS][0]['changes']);
        $this->assertSame(0, $import->created_count);
        $this->assertSame(1, $import->updated_count);
        $this->assertSame(15_000_000, FlightTicket::sole()->price_adult);
    }

    public function test_an_identical_upload_is_reported_as_unchanged(): void
    {
        Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $path = $this->storeSpreadsheet([$this->ticketRow()]);
        $this->importer()->import('local', $path, 'jadwal.xlsx', null);

        $import = $this->importer()->import('local', $path, 'jadwal.xlsx', null);

        $this->assertSame(0, $import->created_count);
        $this->assertSame(0, $import->updated_count);
        $this->assertSame(1, FlightTicket::count());
    }

    public function test_invalid_rows_are_reported_and_skipped_while_valid_rows_are_saved(): void
    {
        Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $path = $this->storeSpreadsheet([
            $this->ticketRow(['PNR *' => 'K7M2QA', 'Tgl Berangkat *' => '31/02/2027']),
            $this->ticketRow(['PNR *' => null]),
            $this->ticketRow(['PNR *' => 'P3ZD8W', 'Maskapai *' => 'Maskapai Fiktif']),
            $this->ticketRow(['PNR *' => 'B4KQ7R', 'Tipe Perjalanan *' => 'Pulang Pergi', 'Tgl Pulang' => null]),
            $this->ticketRow(['PNR *' => 'VALID1']),
        ]);

        $import = $this->importer()->import('local', $path, 'jadwal.xlsx', null);

        $this->assertSame(1, $import->created_count);
        $this->assertSame(4, $import->failed_count);
        $this->assertSame('VALID1', FlightTicket::sole()->pnr);

        $errors = collect($import->row_errors)->keyBy('row');
        $this->assertStringContainsString('Tgl Berangkat: tanggal "31/02/2027" tidak valid', $errors[2]['errors'][0]);
        $this->assertContains('PNR wajib diisi', $errors[3]['errors']);
        $this->assertStringContainsString('Maskapai "Maskapai Fiktif" belum terdaftar', $errors[4]['errors'][0]);
        $this->assertContains('Tgl Pulang wajib diisi', $errors[5]['errors']);
    }

    public function test_a_duplicate_pnr_within_one_file_is_rejected(): void
    {
        Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $path = $this->storeSpreadsheet([$this->ticketRow(), $this->ticketRow()]);

        $import = $this->importer()->import('local', $path, 'jadwal.xlsx', null);

        $this->assertSame(1, $import->created_count);
        $this->assertSame(['Duplikat dengan baris 2 di file yang sama'], $import->row_errors[0]['errors']);
    }

    public function test_total_seats_cannot_drop_below_seats_already_booked(): void
    {
        $saudia = Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $ticket = FlightTicket::factory()->for($saudia)->create(['pnr' => '6XQ2PL', 'total_seats' => 45]);
        $ticket->forceFill(['booked_seats' => 33])->save();

        $path = $this->storeSpreadsheet([$this->ticketRow(['Jumlah Seat *' => 20])]);
        $import = $this->importer()->import('local', $path, 'jadwal.xlsx', null);

        $this->assertSame(1, $import->failed_count);
        $this->assertSame(['Jumlah Seat (20) lebih kecil dari seat yang sudah terbooking (33)'], $import->row_errors[0]['errors']);
        $this->assertSame(45, $ticket->fresh()->total_seats);
    }

    public function test_a_semicolon_csv_with_formatted_prices_is_imported(): void
    {
        Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $path = $this->storeSpreadsheet(
            [$this->ticketRow(['Harga Dewasa (Rp) *' => 'Rp 14.500.000', 'Jam Berangkat *' => '17.30'])],
            extension: 'csv',
        );

        $import = $this->importer()->import('local', $path, 'jadwal.csv', null);

        $this->assertSame(1, $import->created_count);
        $ticket = FlightTicket::sole();
        $this->assertSame(14_500_000, $ticket->price_adult);
        $this->assertSame('17:30:00', $ticket->departure_time);
    }

    public function test_a_file_without_a_known_sheet_is_refused(): void
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([['Nama', 'Alamat'], ['Budi', 'Jakarta']]);
        Storage::fake('local');
        $path = Storage::disk('local')->path('lain.xlsx');
        (new Xlsx($spreadsheet))->save($path);

        $this->expectExceptionMessage('Sheet "Tiket Pesawat" atau "Paket Umroh" tidak ditemukan');

        $this->importer()->analyze($path);
    }

    private function importer(): InventorySpreadsheetImporter
    {
        return $this->app->make(InventorySpreadsheetImporter::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function ticketRow(array $overrides = []): array
    {
        return array_replace([
            'PNR *' => '6XQ2PL',
            'Maskapai *' => 'Saudia',
            'Tipe Perjalanan *' => 'Pulang Pergi',
            'Asal *' => 'CGK',
            'Tujuan *' => 'JED',
            'Tgl Berangkat *' => '10/02/2027',
            'No Penerbangan Pergi *' => 'SV 817',
            'Jam Berangkat *' => '17:30',
            'Jam Tiba *' => '23:10',
            'Transit' => null,
            'Tgl Pulang' => '24/02/2027',
            'No Penerbangan Pulang' => 'SV 816',
            'Jam Berangkat Pulang' => '01:15',
            'Jam Tiba Pulang' => '15:40',
            'Kelas' => 'Ekonomi',
            'Bagasi (kg)' => 46,
            'Jumlah Seat *' => 45,
            'Harga Dewasa (Rp) *' => 14_500_000,
            'Harga Anak (Rp)' => null,
            'Harga Bayi (Rp)' => null,
            'Batas Pelunasan' => '10/01/2027',
            'Status *' => 'Aktif',
            'Catatan' => null,
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function packageRow(): array
    {
        return [
            'Kode Paket *' => 'UMR-FEB27-12',
            'Nama Paket *' => 'Umroh Reguler 12 Hari Februari',
            'Jumlah Hari *' => 12,
            'Tgl Berangkat *' => '10/02/2027',
            'Tgl Pulang *' => '21/02/2027',
            'Maskapai *' => 'SV',
            'PNR' => '6XQ2PL',
            'Bandara Keberangkatan *' => 'CGK',
            'Rute' => 'CGK-JED // MED-CGK',
            'Hotel Makkah' => 'Elaf Al Mashaer',
            'Bintang Makkah' => 4,
            'Hotel Madinah' => 'Al Haram Madinah',
            'Bintang Madinah' => 4,
            'Jumlah Seat *' => 45,
            'Harga Quad (Rp) *' => 32_500_000,
            'Harga Triple (Rp)' => 34_500_000,
            'Harga Double (Rp)' => 37_000_000,
            'Termasuk' => 'Tiket PP; Visa umroh; Hotel',
            'Tidak Termasuk' => 'Paspor',
            'Uang Muka (Rp)' => 10_000_000,
            'Batas Pelunasan' => '10/01/2027',
            'Status *' => 'Aktif',
            'Catatan' => null,
        ];
    }

    /**
     * Write a template-shaped spreadsheet to the fake local disk and return its path on that disk.
     *
     * @param  list<array<string, mixed>>  $tickets
     * @param  list<array<string, mixed>>  $packages
     */
    private function storeSpreadsheet(array $tickets, array $packages = [], string $extension = 'xlsx'): string
    {
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()
            ->setTitle('Tiket Pesawat')
            ->fromArray([self::TICKET_HEADERS, ...array_map(fn (array $row): array => array_values($row), $tickets)]);

        if ($packages !== []) {
            $spreadsheet->createSheet()
                ->setTitle('Paket Umroh')
                ->fromArray([self::PACKAGE_HEADERS, ...array_map(fn (array $row): array => array_values($row), $packages)]);
        }

        $path = 'imports/test-'.uniqid().'.'.$extension;
        Storage::disk('local')->makeDirectory('imports');

        $writer = $extension === 'csv' ? (new Csv($spreadsheet))->setDelimiter(';') : new Xlsx($spreadsheet);
        $writer->save(Storage::disk('local')->path($path));

        return $path;
    }
}
