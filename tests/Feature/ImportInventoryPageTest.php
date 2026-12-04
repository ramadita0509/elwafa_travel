<?php

namespace Tests\Feature;

use App\Filament\Pages\ImportInventory;
use App\Models\Airline;
use App\Models\FlightTicket;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ImportInventoryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_previews_then_imports_the_filled_in_template(): void
    {
        Storage::fake('local');
        Airline::factory()->create(['code' => 'SV', 'name' => 'Saudia']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'admin');
        $page = Livewire::test(ImportInventory::class)
            ->fillForm(['spreadsheet' => $this->filledTemplate()])
            ->call('analyze')
            ->assertSet('originalName', 'jadwal-februari.xlsx')
            ->assertCount('previewRows', 1)
            ->assertSee('6XQ2PL');

        $this->assertSame(0, FlightTicket::count());

        $page->call('import')->assertNotified('Import selesai')->assertSet('previewRows', []);

        $this->assertSame('6XQ2PL', FlightTicket::sole()->pnr);
        $import = Import::sole();
        $this->assertSame('jadwal-februari.xlsx', $import->file_name);
        $this->assertTrue($import->user->is($admin));
        Storage::disk('local')->assertExists($import->file_path);
    }

    public function test_a_file_that_is_not_the_template_is_refused(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create(), 'admin');

        Livewire::test(ImportInventory::class)
            ->fillForm(['spreadsheet' => UploadedFile::fake()->createWithContent('acak.csv', "nama,alamat\nBudi,Jakarta\n")])
            ->call('analyze')
            ->assertNotified('File tidak bisa diproses')
            ->assertSet('storedPath', null);

        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
    }

    /**
     * The real template from public/templates with one data row added below the example rows.
     */
    private function filledTemplate(): UploadedFile
    {
        $spreadsheet = IOFactory::createReader('Xlsx')
            ->setReadDataOnly(true)
            ->load(public_path('templates/template-import-elwafa.xlsx'));
        $spreadsheet->getSheetByName('Tiket Pesawat')->fromArray([
            '6XQ2PL', 'Saudia', 'Sekali Jalan', 'CGK', 'JED', '10/02/2027', 'SV 817', '17:30', '23:10',
            null, null, null, null, null, 'Ekonomi', 46, 45, 14500000, null, null, null, 'Aktif', null,
        ], null, 'A4');

        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);

        return UploadedFile::fake()->createWithContent('jadwal-februari.xlsx', file_get_contents($path));
    }
}
