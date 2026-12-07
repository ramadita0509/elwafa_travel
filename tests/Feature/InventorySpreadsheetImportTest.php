<?php

namespace Tests\Feature;

use App\Enums\CatalogProductType;
use App\Enums\ImportStatus;
use App\Enums\TripType;
use App\Imports\InventorySpreadsheetImporter;
use App\Models\Airline;
use App\Models\CatalogProduct;
use App\Models\FlightTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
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

    public function test_it_creates_tickets_skips_example_rows_and_ignores_the_old_package_sheet(): void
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
        $this->assertSame(1, $import->created_count);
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

        $this->expectExceptionMessage('Sheet "Tiket Pesawat", "Tiket Group", "Paket LA" atau "Visa" tidak ditemukan');

        $this->importer()->analyze($path);
    }

    public function test_the_group_ticket_sheet_creates_group_tickets_with_region_and_minimum_pax(): void
    {
        Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $path = $this->storeSpreadsheet([], sheets: [
            'Tiket Group' => [
                $this->groupTicketRow(['PNR *' => 'CONTOH1']),
                $this->groupTicketRow(),
            ],
        ]);

        $import = $this->importer()->import('local', $path, 'group.xlsx', null);

        $this->assertSame(1, $import->created_count);
        $ticket = FlightTicket::sole();
        $this->assertSame('G7QX2P', $ticket->pnr);
        $this->assertSame('umroh', $ticket->group_region);
        $this->assertSame(30, $ticket->min_pax);
        $this->assertTrue($ticket->isGroupTicket());
    }

    public function test_a_pnr_cannot_move_between_the_ticket_and_group_ticket_sheets(): void
    {
        $saudia = Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        FlightTicket::factory()->for($saudia)->create(['pnr' => 'G7QX2P']);
        $path = $this->storeSpreadsheet([], sheets: ['Tiket Group' => [$this->groupTicketRow()]]);

        $import = $this->importer()->import('local', $path, 'group.xlsx', null);

        $this->assertSame(1, $import->failed_count);
        $this->assertSame('Tiket Group', $import->row_errors[0]['sheet']);
        $this->assertSame(['PNR ini terdaftar sebagai tiket pesawat biasa, ubah lewat sheet "Tiket Pesawat"'], $import->row_errors[0]['errors']);
        $this->assertNull(FlightTicket::sole()->group_region);
    }

    public function test_paket_la_and_visa_sheets_create_products_and_update_them_on_reupload(): void
    {
        $sheets = [
            'Paket LA' => [$this->paketLaRow(['Nama Paket *' => 'CONTOH - Mesir 8 Hari']), $this->paketLaRow()],
            'Visa' => [$this->visaRow()],
        ];
        $this->importer()->import('local', $this->storeSpreadsheet([], sheets: $sheets), 'produk.xlsx', null);

        $sheets['Paket LA'][1]['Harga per Pax (Rp) *'] = 9_000_000;
        $path = $this->storeSpreadsheet([], sheets: $sheets);
        $analysis = $this->importer()->analyze(Storage::disk('local')->path($path));
        $import = $this->importer()->import('local', $path, 'produk.xlsx', null);

        $this->assertSame(['Harga per Pax'], $analysis[InventorySpreadsheetImporter::PAKET_LA][0]['changes']);
        $this->assertSame('unchanged', $analysis[InventorySpreadsheetImporter::VISA][0]['action']);
        $this->assertSame(1, $import->updated_count);
        $this->assertSame(2, CatalogProduct::count());

        $package = CatalogProduct::where('type', CatalogProductType::PaketLa)->sole();
        $this->assertSame('abu-dhabi-dubai', $package->region);
        $this->assertSame(9_000_000, $package->price_per_pax);
        $this->assertSame(['6 hari', 'Hotel bintang 4'], $package->highlights);
        $this->assertSame(['Hotel', 'Bus AC', 'Tour guide'], $package->includes);
        $this->assertTrue($package->is_active);

        $visa = CatalogProduct::where('type', CatalogProductType::Visa)->sole();
        $this->assertSame('korea-selatan', $visa->region);
        $this->assertSame(14, $visa->processing_days);
        $this->assertSame('Visa elektronik', $visa->visa_kind);
        $this->assertTrue($visa->needs_appointment);
        $this->assertFalse($visa->needs_physical_passport);
        $this->assertFalse($visa->is_active);
    }

    public function test_invalid_product_choices_are_reported(): void
    {
        $path = $this->storeSpreadsheet([], sheets: [
            'Paket LA' => [$this->paketLaRow(['Tujuan *' => 'Jepang', 'Minimal Pax *' => 7])],
            'Visa' => [$this->visaRow(['Jenis Visa *' => 'Visa on arrival', 'Butuh Appointment' => 'Mungkin'])],
        ]);

        $import = $this->importer()->import('local', $path, 'produk.xlsx', null);

        $this->assertSame(2, $import->failed_count);
        $this->assertSame(0, CatalogProduct::count());
        $errors = collect($import->row_errors)->keyBy('sheet');
        $this->assertSame([
            'Tujuan: "Jepang" tidak dikenal, pilih: Mesir / Turki / Abu Dhabi - Dubai / Doha / Asia',
            'Minimal Pax: 7 tidak tersedia, pilih: 5 / 10 / 30 / 50 / 100',
        ], $errors['Paket LA']['errors']);
        $this->assertSame([
            'Jenis Visa: "Visa on arrival" tidak dikenal, pilih: Visa kertas/stiker / Visa elektronik',
            'Butuh Appointment: "Mungkin" tidak dikenal, isi Ya atau Tidak',
        ], $errors['Visa']['errors']);
    }

    public function test_every_sheet_of_the_real_template_is_read_and_its_example_rows_are_skipped(): void
    {
        Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $spreadsheet = IOFactory::load(public_path('templates/template-import-elwafa.xlsx'));
        $rows = [
            'Tiket Pesawat' => array_values($this->ticketRow()),
            'Tiket Group' => array_values($this->groupTicketRow()),
            'Paket LA' => array_values($this->paketLaRow()),
            'Visa' => array_values($this->visaRow()),
        ];

        foreach ($rows as $title => $row) {
            $sheet = $spreadsheet->getSheetByName($title);
            $sheet->fromArray($row, null, 'A'.($sheet->getHighestDataRow('A') + 1));
        }

        Storage::fake('local');
        $path = Storage::disk('local')->path('template.xlsx');
        (new Xlsx($spreadsheet))->save($path);

        $analysis = $this->importer()->analyze($path);

        foreach (InventorySpreadsheetImporter::SHEET_NAMES as $sheet => $title) {
            $this->assertCount(1, $analysis[$sheet], $title);
            $this->assertSame('create', $analysis[$sheet][0]['action'], $title.': '.implode('; ', $analysis[$sheet][0]['errors']));
        }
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
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function groupTicketRow(array $overrides = []): array
    {
        return array_replace(
            ['Wilayah *' => 'Tiket Umroh', 'Minimal Pax *' => 30],
            $this->ticketRow(['PNR *' => 'G7QX2P']),
            $overrides,
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function paketLaRow(array $overrides = []): array
    {
        return array_replace([
            'Nama Paket *' => 'LA Dubai 6 Hari',
            'Tujuan *' => 'Abu Dhabi - Dubai',
            'Keterangan Singkat' => 'Hotel dekat Dubai Mall',
            'Badge' => 'Promo',
            'Minimal Pax *' => 10,
            'Harga per Pax (Rp) *' => 8_500_000,
            'Info Singkat' => '6 hari; Hotel bintang 4',
            'Sudah Termasuk' => "Hotel; Bus AC\nTour guide",
            'Deskripsi' => 'City tour Dubai dan Abu Dhabi.',
            'Urutan Tampil' => null,
            'Status *' => 'Aktif',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function visaRow(array $overrides = []): array
    {
        return array_replace([
            'Nama Visa *' => 'Visa Turis Korea',
            'Negara *' => 'Korea Selatan',
            'Keterangan Singkat' => null,
            'Badge' => null,
            'Minimal Pax *' => 5,
            'Harga per Pax (Rp) *' => 1_500_000,
            'Harga Coret (Rp)' => 1_750_000,
            'Lama Proses (hari) *' => 14,
            'Masa Berlaku *' => '90 hari',
            'Jenis Visa *' => 'visa elektronik',
            'Butuh Appointment' => 'Ya',
            'Butuh Paspor Fisik' => 'Tidak',
            'Info Singkat' => null,
            'Persyaratan Dokumen' => 'Paspor; Pas foto; Rekening koran',
            'Deskripsi' => null,
            'Urutan Tampil' => 1,
            'Status *' => 'Nonaktif',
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
     * @param  array<string, list<array<string, mixed>>>  $sheets  extra sheets by title, headers taken from the first row's keys
     */
    private function storeSpreadsheet(array $tickets, array $packages = [], string $extension = 'xlsx', array $sheets = []): string
    {
        Storage::fake('local');

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()
            ->setTitle('Tiket Pesawat')
            ->fromArray([self::TICKET_HEADERS, ...array_map(fn (array $row): array => array_values($row), $tickets)]);

        foreach ($sheets as $title => $rows) {
            $spreadsheet->createSheet()
                ->setTitle($title)
                ->fromArray([array_keys($rows[0]), ...array_map(fn (array $row): array => array_values($row), $rows)]);
        }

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
