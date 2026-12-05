<?php

namespace App\Filament\Resources\BankAccounts\Pages;

use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Actions\MassEditBulkAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\BankAccounts\BankAccountResource;
use App\Models\BankAccount;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ManageBankAccounts extends ManageRecords
{
    use SearchesManyTerms;

    protected static string $resource = BankAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Rekening Bank', static::exportColumns(), dateLabel: 'Tanggal ditambahkan'),
            CreateAction::make(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Rekening Bank', static::exportColumns()),
                MassEditBulkAction::make([
                    Select::make('is_active')->label('Status rekening')->options(['1' => 'Aktif', '0' => 'Nonaktif'])->placeholder('Tidak diubah'),
                ]),
            ]),
        ]);
    }

    /**
     * Columns of both the Export button and "Export yang dipilih".
     *
     * @return array<string, Closure(Model): (string|int|float|null)>
     */
    public static function exportColumns(): array
    {
        return [
            'Bank' => fn (BankAccount $record): string => $record->bank_name,
            'No. rekening' => fn (BankAccount $record): string => $record->account_number,
            'Atas nama' => fn (BankAccount $record): string => $record->account_name,
            'Aktif' => fn (BankAccount $record): string => $record->is_active ? 'Ya' : 'Tidak',
        ];
    }
}
