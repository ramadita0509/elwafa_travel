<?php

namespace App\Filament\Actions;

use Closure;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Bulk action that writes the same values to every selected record. Every field is optional: only the fields
 * the admin fills in are changed, the rest keep each record's own value.
 */
class MassEditBulkAction
{
    /**
     * @param  list<Field>  $fields  Optional fields named after the model attributes they change.
     * @param  (Closure(Model, array<string, mixed>): ?string)|null  $skipReason  Returns why a record cannot take these changes, or null when it can.
     */
    public static function make(array $fields, ?Closure $skipReason = null): BulkAction
    {
        return BulkAction::make('massEdit')
            ->label('Ubah massal')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading(fn (Collection $records): string => "Ubah {$records->count()} data sekaligus")
            ->modalDescription('Isi hanya field yang ingin diubah. Field yang dikosongkan tidak akan berubah.')
            ->modalSubmitActionLabel('Simpan perubahan')
            ->schema(array_map(fn (Field $field): Field => $field->required(false), $fields))
            ->action(function (array $data, Collection $records, BulkAction $action) use ($skipReason): void {
                $changes = array_filter($data, fn (mixed $value): bool => filled($value));

                if ($changes === []) {
                    Notification::make()->warning()->title('Tidak ada yang diubah')->body('Isi minimal satu field.')->send();
                    $action->halt();
                }

                $skipped = [];

                DB::transaction(function () use ($records, $changes, $skipReason, &$skipped): void {
                    foreach ($records as $record) {
                        $reason = $skipReason?->__invoke($record, $changes);

                        if ($reason !== null) {
                            $skipped[] = $reason;

                            continue;
                        }

                        $record->update($changes);
                    }
                });

                $updatedCount = $records->count() - count($skipped);

                Notification::make()
                    ->title("{$updatedCount} data berhasil diubah")
                    ->body($skipped === [] ? null : count($skipped).' data dilewati: '.implode('; ', array_slice($skipped, 0, 5)).(count($skipped) > 5 ? '; ...' : ''))
                    ->status($skipped === [] ? 'success' : 'warning')
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Skips records that already have more seats booked than the new seat total.
     *
     * @return Closure(Model, array<string, mixed>): ?string
     */
    public static function keepBookedSeats(string $recordLabelAttribute): Closure
    {
        return fn (Model $record, array $changes): ?string => isset($changes['total_seats']) && (int) $changes['total_seats'] < $record->booked_seats
            ? "{$record->{$recordLabelAttribute}} sudah terbooking {$record->booked_seats} seat"
            : null;
    }
}
