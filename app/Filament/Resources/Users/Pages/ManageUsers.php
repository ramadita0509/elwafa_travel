<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ManageUsers extends ManageRecords
{
    use SearchesManyTerms;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Admin', static::exportColumns(), dateLabel: 'Tanggal daftar'),
            CreateAction::make(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Admin', static::exportColumns()),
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
            'Nama' => fn (User $record): string => $record->name,
            'Email' => fn (User $record): string => $record->email,
            'WhatsApp' => fn (User $record): ?string => $record->phone,
            'Peran' => fn (User $record): string => $record->role->getLabel(),
            'Terdaftar' => fn (User $record): string => $record->created_at->translatedFormat('d M Y'),
        ];
    }
}
