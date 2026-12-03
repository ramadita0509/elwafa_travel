<?php

namespace App\Filament\Widgets;

use App\Models\Import;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Past spreadsheet uploads, shown below the import page.
 */
class ImportHistory extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Riwayat import';

    #[On('import-completed')]
    public function refreshHistory(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Import::query()->with('user'))
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25])
            ->emptyStateHeading('Belum ada import')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y, H:i'),
                TextColumn::make('file_name')->label('File')->weight('bold'),
                TextColumn::make('user.name')->label('Oleh')->placeholder('-'),
                TextColumn::make('created_count')->label('Baru'),
                TextColumn::make('updated_count')->label('Update'),
                TextColumn::make('failed_count')
                    ->label('Error')
                    ->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray'),
            ])
            ->recordActions([
                Action::make('errors')
                    ->label('Lihat error')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger')
                    ->visible(fn (Import $record): bool => $record->failed_count > 0)
                    ->modalHeading(fn (Import $record): string => "Baris error di {$record->file_name}")
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->schema([
                        RepeatableEntry::make('row_errors')
                            ->hiddenLabel()
                            ->columns(3)
                            ->components([
                                TextEntry::make('sheet')->label('Sheet'),
                                TextEntry::make('row')->label('Baris'),
                                TextEntry::make('key')->label('PNR / Kode'),
                                TextEntry::make('errors')->label('Error')->listWithLineBreaks()->columnSpanFull()->color('danger'),
                            ]),
                    ]),
                Action::make('download')
                    ->label('Unduh file')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->visible(fn (Import $record): bool => Storage::disk('local')->exists($record->file_path))
                    ->action(fn (Import $record): StreamedResponse => Storage::disk('local')->download($record->file_path, $record->file_name)),
            ]);
    }
}
