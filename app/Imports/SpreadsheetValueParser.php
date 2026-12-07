<?php

namespace App\Imports;

use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Turns raw spreadsheet cells (Excel serials, CSV strings) into clean PHP values.
 *
 * Every parser returns null for an empty cell and throws InvalidSpreadsheetValue
 * with an Indonesian message when the cell holds something it cannot read.
 */
class SpreadsheetValueParser
{
    public function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return $text === '' ? null : $text;
    }

    /**
     * Read free text that may span several lines, keeping the line breaks.
     */
    public function paragraph(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $lines = array_map(fn (string $line): string => trim(preg_replace('/[^\S\n]+/u', ' ', $line)), preg_split('/\r\n|\r|\n/', (string) $value));
        $text = trim(preg_replace('/\n{3,}/', "\n\n", implode("\n", $lines)));

        return $text === '' ? null : $text;
    }

    /**
     * Read a list written as "item; item; item" (a new line also separates items).
     *
     * @return list<string>|null
     */
    public function list(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $items = array_values(array_filter(
            array_map(fn (string $item): ?string => $this->text($item), preg_split('/[;\r\n]+/', (string) $value)),
            fn (?string $item): bool => $item !== null,
        ));

        return $items === [] ? null : $items;
    }

    /**
     * Read Ya / Tidak (also Y / T, Yes / No, 1 / 0).
     */
    public function boolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        return match (mb_strtolower($text)) {
            'ya', 'y', 'yes', '1', 'true' => true,
            'tidak', 't', 'no', 'n', '0', 'false' => false,
            default => throw new InvalidSpreadsheetValue("\"{$text}\" tidak dikenal, isi Ya atau Tidak"),
        };
    }

    public function upper(mixed $value): ?string
    {
        $text = $this->text($value);

        return $text === null ? null : mb_strtoupper($text);
    }

    /**
     * Read a DD/MM/YYYY date, an ISO date or an Excel date serial.
     */
    public function date(mixed $value): ?CarbonImmutable
    {
        if (is_int($value) || is_float($value)) {
            return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject($value))->startOfDay();
        }

        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $text);
            } catch (Throwable) {
                continue;
            }

            if ($date !== null && $date->format($format) === $text) {
                return $date;
            }

            if ($date !== null && $format === 'd/m/Y' && $date->format('j/n/Y') === $text) {
                return $date;
            }
        }

        throw new InvalidSpreadsheetValue("tanggal \"{$text}\" tidak valid, gunakan format DD/MM/YYYY");
    }

    /**
     * Read a HH:MM time, also accepting HH.MM or an Excel time fraction. Returns "HH:MM:00" as the database stores it.
     */
    public function time(mixed $value): ?string
    {
        if ((is_int($value) || is_float($value)) && $value >= 1) {
            $value = number_format((float) $value, 2, '.', '');
        }

        if (is_int($value) || is_float($value)) {
            $minutes = (int) round(fmod((float) $value, 1) * 24 * 60);

            return sprintf('%02d:%02d:00', intdiv($minutes, 60) % 24, $minutes % 60);
        }

        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        if (preg_match('/^(\d{1,2})[:.](\d{2})(?::\d{2})?$/', $text, $matches) === 1) {
            $hours = (int) $matches[1];
            $minutes = (int) $matches[2];

            if ($hours < 24 && $minutes < 60) {
                return sprintf('%02d:%02d:00', $hours, $minutes);
            }
        }

        throw new InvalidSpreadsheetValue("jam \"{$text}\" tidak valid, gunakan format HH:MM");
    }

    /**
     * Read a whole number, ignoring "Rp", dots and spaces used as thousand separators.
     */
    public function integer(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            if (floor($value) !== $value) {
                throw new InvalidSpreadsheetValue("angka \"{$value}\" harus bilangan bulat");
            }

            return (int) $value;
        }

        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        $digits = preg_replace('/^rp\.?\s*/i', '', $text);
        $digits = preg_replace('/[.\s]|,00$/', '', $digits);

        if (preg_match('/^\d+$/', $digits) !== 1) {
            throw new InvalidSpreadsheetValue("\"{$text}\" bukan angka");
        }

        return (int) $digits;
    }
}
