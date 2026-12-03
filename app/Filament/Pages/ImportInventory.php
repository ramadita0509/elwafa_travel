<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ImportHistory;
use App\Imports\InvalidSpreadsheetValue;
use App\Imports\InventorySpreadsheetImporter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * Upload a filled-in import template, review every row, then save the valid ones.
 *
 * @property-read Schema $form
 */
class ImportInventory extends Page implements HasTable
{
    use InteractsWithTable;

    private const string DISK = 'local';

    private const array ACTION_LABELS = [
        'create' => ['Baru', 'success'],
        'update' => ['Update', 'info'],
        'unchanged' => ['Tidak berubah', 'gray'],
        'error' => ['Error', 'danger'],
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'Produk';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Import Excel';

    protected static ?string $title = 'Import Excel / CSV';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public ?string $storedPath = null;

    public ?string $originalName = null;

    /**
     * Preview rows keyed "{sheet}-{row}", errors first.
     *
     * @var array<string, array{sheet: string, row: int, action: string, key: string, detail: string, note: string}>
     */
    public array $previewRows = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('spreadsheet')
                    ->hiddenLabel()
                    ->disk(self::DISK)
                    ->directory('imports')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/csv',
                        'text/plain',
                        'application/vnd.ms-excel',
                    ])
                    ->maxSize(10 * 1024)
                    ->storeFileNamesIn('original_name')
                    ->helperText('Format .xlsx atau .csv, maksimal 10 MB. Gunakan template agar kolomnya terbaca.')
                    ->required(),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Unggah file')
                    ->description('Isi template Excel, lalu unggah di sini. Data belum disimpan sampai Anda menekan tombol Import.')
                    ->headerActions([
                        Action::make('downloadTemplate')
                            ->label('Unduh template')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->color('gray')
                            ->url(asset('templates/template-import-elwafa.xlsx')),
                    ])
                    ->visible(fn (): bool => $this->storedPath === null)
                    ->components([
                        Form::make([EmbeddedSchema::make('form')])
                            ->livewireSubmitHandler('analyze')
                            ->footer([
                                Actions::make([
                                    Action::make('analyze')
                                        ->label('Periksa file')
                                        ->icon(Heroicon::OutlinedMagnifyingGlass)
                                        ->submit('analyze'),
                                ]),
                            ]),
                    ]),
                Section::make(fn (): string => "Hasil pemeriksaan: {$this->originalName}")
                    ->description(fn (): string => $this->summary())
                    ->visible(fn (): bool => $this->storedPath !== null)
                    ->components([
                        EmbeddedTable::make(),
                        Actions::make([
                            Action::make('import')
                                ->label(fn (): string => 'Import '.$this->importableCount().' baris')
                                ->icon(Heroicon::OutlinedCheck)
                                ->disabled(fn (): bool => $this->importableCount() === 0)
                                ->requiresConfirmation()
                                ->modalHeading('Simpan data ke website?')
                                ->modalDescription(fn (): string => $this->errorCount() > 0
                                    ? "{$this->errorCount()} baris error akan dilewati."
                                    : 'Semua baris valid.')
                                ->action(fn () => $this->import()),
                            Action::make('cancel')
                                ->label('Batal')
                                ->color('gray')
                                ->action(fn () => $this->discardUpload()),
                        ]),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->previewRows)
            ->paginated(false)
            ->emptyStateHeading('File tidak berisi baris data')
            ->emptyStateDescription('Baris contoh (kode diawali CONTOH) dan baris kosong tidak ikut dibaca.')
            ->columns([
                TextColumn::make('row')->label('Baris')->color('gray'),
                TextColumn::make('action')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::ACTION_LABELS[$state][0])
                    ->color(fn (string $state): string => self::ACTION_LABELS[$state][1]),
                TextColumn::make('sheet')->label('Sheet'),
                TextColumn::make('key')->label('PNR / Kode')->weight('bold'),
                TextColumn::make('detail')->label('Detail')->wrap(),
                TextColumn::make('note')
                    ->label('Keterangan')
                    ->wrap()
                    ->color(fn (array $record): string => $record['action'] === 'error' ? 'danger' : 'gray'),
            ]);
    }

    public function analyze(InventorySpreadsheetImporter $importer): void
    {
        $state = $this->form->getState();
        $path = $state['spreadsheet'];
        $originalName = $state['original_name'] ?? basename($path);

        try {
            $analysis = $importer->analyze(Storage::disk(self::DISK)->path($path));
        } catch (InvalidSpreadsheetValue $exception) {
            Storage::disk(self::DISK)->delete($path);
            $this->form->fill();

            Notification::make()
                ->title('File tidak bisa diproses')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->storedPath = $path;
        $this->originalName = $originalName;
        $this->previewRows = $this->toPreviewRows($analysis);
    }

    public function import(): void
    {
        if ($this->storedPath === null) {
            return;
        }

        $import = app(InventorySpreadsheetImporter::class)
            ->import(self::DISK, $this->storedPath, $this->originalName, Auth::user());

        Notification::make()
            ->title('Import selesai')
            ->body("{$import->created_count} baru, {$import->updated_count} diperbarui, {$import->failed_count} dilewati karena error.")
            ->success()
            ->send();

        $this->resetPreview();
        $this->dispatch('import-completed');
    }

    public function discardUpload(): void
    {
        if ($this->storedPath !== null) {
            Storage::disk(self::DISK)->delete($this->storedPath);
        }

        $this->resetPreview();
    }

    protected function getFooterWidgets(): array
    {
        return [ImportHistory::class];
    }

    private function resetPreview(): void
    {
        $this->storedPath = null;
        $this->originalName = null;
        $this->previewRows = [];
        $this->form->fill();
    }

    private function importableCount(): int
    {
        return collect($this->previewRows)->whereIn('action', ['create', 'update'])->count();
    }

    private function errorCount(): int
    {
        return collect($this->previewRows)->where('action', 'error')->count();
    }

    private function summary(): string
    {
        $counts = collect($this->previewRows)->countBy('action');

        return sprintf(
            '%d baris dibaca: %d baru, %d update, %d tidak berubah, %d error.',
            count($this->previewRows),
            $counts['create'] ?? 0,
            $counts['update'] ?? 0,
            $counts['unchanged'] ?? 0,
            $counts['error'] ?? 0,
        );
    }

    /**
     * Flatten the importer's analysis into display rows; the parsed attributes stay on the server.
     *
     * @param  array<string, list<array<string, mixed>>>  $analysis
     * @return array<string, array{sheet: string, row: int, action: string, key: string, detail: string, note: string}>
     */
    private function toPreviewRows(array $analysis): array
    {
        $sheetNames = [
            InventorySpreadsheetImporter::FLIGHT_TICKETS => 'Tiket Pesawat',
            InventorySpreadsheetImporter::UMROH_PACKAGES => 'Paket Umroh',
        ];

        return collect($analysis)
            ->flatMap(fn (array $rows, string $sheet) => collect($rows)->mapWithKeys(fn (array $row): array => [
                "{$sheet}-{$row['row']}" => [
                    'sheet' => $sheetNames[$sheet],
                    'row' => $row['row'],
                    'action' => $row['action'],
                    'key' => $row['key'],
                    'detail' => implode(' · ', $row['summary']),
                    'note' => match ($row['action']) {
                        'error' => implode('; ', $row['errors']),
                        'update' => 'Berubah: '.implode(', ', $row['changes']),
                        default => '',
                    },
                ],
            ]))
            ->sortBy(fn (array $row): string => ($row['action'] === 'error' ? '0' : '1').$row['sheet'].str_pad((string) $row['row'], 6, '0', STR_PAD_LEFT))
            ->all();
    }
}
