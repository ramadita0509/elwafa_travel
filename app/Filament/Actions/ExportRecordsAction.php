<?php

namespace App\Filament\Actions;

use Barryvdh\DomPDF\Facade\Pdf;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Header action that downloads the rows of an admin table as Excel or PDF. It starts from the table's own query,
 * so the active tab, filters, search (including several codes at once) and sort all carry over, then narrows it
 * to the chosen date range. The bulk variant exports only the selected rows.
 */
class ExportRecordsAction
{
    /**
     * @param  array<string, Closure(Model): (string|int|float|null)>  $columns  Heading => value of that column for one record; return amounts as int so Excel can sum them.
     */
    public static function make(string $title, array $columns, string $dateColumn = 'created_at', string $dateLabel = 'Tanggal dibuat'): Action
    {
        return Action::make('export')
            ->label('Export')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->modalHeading("Export {$title}")
            ->modalDescription('Data mengikuti tab, filter, dan pencarian tabel yang sedang aktif. Kosongkan tanggal untuk mengexport semuanya.')
            ->modalSubmitActionLabel('Download')
            ->modalWidth('md')
            ->schema([
                static::formatField(),
                DatePicker::make('from')
                    ->label("{$dateLabel} dari"),
                DatePicker::make('until')
                    ->label("{$dateLabel} sampai")
                    ->afterOrEqual('from'),
            ])
            ->action(function (array $data, HasTable $livewire) use ($title, $columns, $dateColumn, $dateLabel): StreamedResponse {
                $from = filled($data['from'] ?? null) ? Carbon::parse($data['from']) : null;
                $until = filled($data['until'] ?? null) ? Carbon::parse($data['until']) : null;

                $query = $livewire->getFilteredSortedTableQuery();
                $qualifiedDateColumn = $query->getModel()->qualifyColumn($dateColumn);

                $records = $query
                    ->when($from, fn (Builder $query, Carbon $from): Builder => $query->whereDate($qualifiedDateColumn, '>=', $from))
                    ->when($until, fn (Builder $query, Carbon $until): Builder => $query->whereDate($qualifiedDateColumn, '<=', $until))
                    ->get();

                return static::download($data['format'], $title, static::periodLabel($dateLabel, $from, $until), $columns, $records);
            });
    }

    /**
     * Bulk action that downloads only the rows ticked in the table, or every row after "Pilih semua".
     *
     * @param  array<string, Closure(Model): (string|int|float|null)>  $columns
     */
    public static function bulk(string $title, array $columns): BulkAction
    {
        return BulkAction::make('exportSelected')
            ->label('Export yang dipilih')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->modalHeading("Export {$title} yang dipilih")
            ->modalSubmitActionLabel('Download')
            ->modalWidth('md')
            ->schema([static::formatField()])
            ->action(fn (array $data, Collection $records): StreamedResponse => static::download(
                $data['format'],
                $title,
                "{$records->count()} data dipilih",
                $columns,
                $records,
            ));
    }

    private static function formatField(): ToggleButtons
    {
        return ToggleButtons::make('format')
            ->label('Format')
            ->options(['xlsx' => 'Excel', 'pdf' => 'PDF'])
            ->icons(['xlsx' => Heroicon::OutlinedTableCells, 'pdf' => Heroicon::OutlinedDocumentText])
            ->default('xlsx')
            ->inline()
            ->required();
    }

    /**
     * @param  array<string, Closure(Model): (string|int|float|null)>  $columns
     * @param  Collection<int, Model>  $records
     */
    private static function download(string $format, string $title, string $period, array $columns, Collection $records): StreamedResponse
    {
        $rows = $records
            ->map(fn (Model $record): array => array_map(fn (Closure $value): string|int|float|null => $value($record), array_values($columns)))
            ->values()
            ->all();

        $fileName = Str::slug($title).'-'.now()->format('Ymd-His');

        return $format === 'pdf'
            ? static::pdf($title, $period, array_keys($columns), $rows, "{$fileName}.pdf")
            : static::spreadsheet($title, $period, array_keys($columns), $rows, "{$fileName}.xlsx");
    }

    private static function periodLabel(string $dateLabel, ?Carbon $from, ?Carbon $until): string
    {
        return match (true) {
            $from !== null && $until !== null => "{$dateLabel}: {$from->translatedFormat('d M Y')} - {$until->translatedFormat('d M Y')}",
            $from !== null => "{$dateLabel}: sejak {$from->translatedFormat('d M Y')}",
            $until !== null => "{$dateLabel}: sampai {$until->translatedFormat('d M Y')}",
            default => "{$dateLabel}: semua tanggal",
        };
    }

    /**
     * @param  list<string>  $headings
     * @param  list<list<string|int|float|null>>  $rows
     */
    private static function spreadsheet(string $title, string $period, array $headings, array $rows, string $fileName): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(Str::limit($title, 31, ''));

        $lastColumn = Coordinate::stringFromColumnIndex(count($headings));

        $sheet->setCellValue('A1', config('app.name')." - {$title}");
        $sheet->setCellValue('A2', $period.' · Diexport '.now()->translatedFormat('d M Y H:i'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->fromArray($headings, null, 'A4');
        $sheet->getStyle("A4:{$lastColumn}4")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1B2A4A']],
        ]);

        foreach ($rows as $rowOffset => $row) {
            foreach (array_values($row) as $columnOffset => $value) {
                if ($value === null) {
                    continue;
                }

                // Text stays text so phone and account numbers keep their leading zeros; numbers stay summable.
                $sheet->setCellValueExplicit(
                    [$columnOffset + 1, $rowOffset + 5],
                    $value,
                    is_int($value) || is_float($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING,
                );
            }
        }

        $sheet->getStyle('A5:'.$lastColumn.max(5, 4 + count($rows)))->getNumberFormat()->setFormatCode('#,##0');

        foreach (range(1, count($headings)) as $columnIndex) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex))->setAutoSize(true);
        }

        $sheet->setAutoFilter("A4:{$lastColumn}".(4 + count($rows)));
        $sheet->freezePane('A5');

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            $fileName,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * @param  list<string>  $headings
     * @param  list<list<string|int|float|null>>  $rows
     */
    private static function pdf(string $title, string $period, array $headings, array $rows, string $fileName): StreamedResponse
    {
        $pdf = Pdf::loadView('exports.table', [
            'title' => $title,
            'period' => $period,
            'headings' => $headings,
            'rows' => $rows,
            'companyName' => config('app.name'),
            'logoPath' => public_path('images/brand/elwafa-logo.png'),
        ])->setPaper('a4', count($headings) > 5 ? 'landscape' : 'portrait');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $fileName,
            ['Content-Type' => 'application/pdf'],
        );
    }
}
