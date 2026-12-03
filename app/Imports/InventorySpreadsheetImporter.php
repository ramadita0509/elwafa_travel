<?php

namespace App\Imports;

use App\Enums\CabinClass;
use App\Enums\ImportStatus;
use App\Enums\TicketStatus;
use App\Enums\TripType;
use App\Models\Airline;
use App\Models\FlightTicket;
use App\Models\Import;
use App\Models\UmrohPackage;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use Throwable;

/**
 * Reads the "Tiket Pesawat" and "Paket Umroh" sheets of the import template,
 * validates every row, and creates or updates the matching records.
 *
 * Flight tickets are matched on PNR + airline, umroh packages on their code,
 * so uploading the same file twice updates rather than duplicates.
 *
 * @phpstan-type RowResult array{
 *     row: int,
 *     action: 'create'|'update'|'unchanged'|'error',
 *     key: string,
 *     summary: array<string, string>,
 *     changes: list<string>,
 *     errors: list<string>,
 *     attributes: array<string, mixed>,
 * }
 * @phpstan-type Analysis array{flight_tickets: list<RowResult>, umroh_packages: list<RowResult>}
 */
class InventorySpreadsheetImporter
{
    public const string FLIGHT_TICKETS = 'flight_tickets';

    public const string UMROH_PACKAGES = 'umroh_packages';

    /**
     * Template header (lower case, without the required "*") => model attribute.
     *
     * @var array<string, string>
     */
    private const array FLIGHT_TICKET_COLUMNS = [
        'pnr' => 'pnr',
        'maskapai' => 'airline',
        'tipe perjalanan' => 'trip_type',
        'asal' => 'origin_code',
        'tujuan' => 'destination_code',
        'tgl berangkat' => 'departure_date',
        'no penerbangan pergi' => 'departure_flight_number',
        'jam berangkat' => 'departure_time',
        'jam tiba' => 'arrival_time',
        'transit' => 'transit',
        'tgl pulang' => 'return_date',
        'no penerbangan pulang' => 'return_flight_number',
        'jam berangkat pulang' => 'return_departure_time',
        'jam tiba pulang' => 'return_arrival_time',
        'kelas' => 'cabin_class',
        'bagasi (kg)' => 'baggage_kg',
        'jumlah seat' => 'total_seats',
        'harga dewasa (rp)' => 'price_adult',
        'harga anak (rp)' => 'price_child',
        'harga bayi (rp)' => 'price_infant',
        'batas pelunasan' => 'payment_deadline',
        'status' => 'status',
        'catatan' => 'notes',
    ];

    /**
     * @var array<string, string>
     */
    private const array UMROH_PACKAGE_COLUMNS = [
        'kode paket' => 'code',
        'nama paket' => 'name',
        'jumlah hari' => 'duration_days',
        'tgl berangkat' => 'departure_date',
        'tgl pulang' => 'return_date',
        'maskapai' => 'airline',
        'pnr' => 'pnr',
        'bandara keberangkatan' => 'departure_airport_code',
        'rute' => 'route',
        'hotel makkah' => 'hotel_makkah',
        'bintang makkah' => 'hotel_makkah_stars',
        'hotel madinah' => 'hotel_madinah',
        'bintang madinah' => 'hotel_madinah_stars',
        'jumlah seat' => 'total_seats',
        'harga quad (rp)' => 'price_quad',
        'harga triple (rp)' => 'price_triple',
        'harga double (rp)' => 'price_double',
        'termasuk' => 'includes',
        'tidak termasuk' => 'excludes',
        'uang muka (rp)' => 'down_payment',
        'batas pelunasan' => 'payment_deadline',
        'status' => 'status',
        'catatan' => 'notes',
    ];

    /**
     * Attribute => label shown to the admin, used for change lists.
     *
     * @var array<string, string>
     */
    private const array LABELS = [
        'pnr' => 'PNR',
        'code' => 'Kode Paket',
        'name' => 'Nama Paket',
        'airline_id' => 'Maskapai',
        'trip_type' => 'Tipe Perjalanan',
        'origin_code' => 'Asal',
        'destination_code' => 'Tujuan',
        'departure_date' => 'Tgl Berangkat',
        'departure_flight_number' => 'No Penerbangan Pergi',
        'departure_time' => 'Jam Berangkat',
        'arrival_time' => 'Jam Tiba',
        'transit' => 'Transit',
        'return_date' => 'Tgl Pulang',
        'return_flight_number' => 'No Penerbangan Pulang',
        'return_departure_time' => 'Jam Berangkat Pulang',
        'return_arrival_time' => 'Jam Tiba Pulang',
        'cabin_class' => 'Kelas',
        'baggage_kg' => 'Bagasi',
        'total_seats' => 'Jumlah Seat',
        'price_adult' => 'Harga Dewasa',
        'price_child' => 'Harga Anak',
        'price_infant' => 'Harga Bayi',
        'payment_deadline' => 'Batas Pelunasan',
        'status' => 'Status',
        'notes' => 'Catatan',
        'duration_days' => 'Jumlah Hari',
        'departure_airport_code' => 'Bandara Keberangkatan',
        'route' => 'Rute',
        'hotel_makkah' => 'Hotel Makkah',
        'hotel_makkah_stars' => 'Bintang Makkah',
        'hotel_madinah' => 'Hotel Madinah',
        'hotel_madinah_stars' => 'Bintang Madinah',
        'price_quad' => 'Harga Quad',
        'price_triple' => 'Harga Triple',
        'price_double' => 'Harga Double',
        'includes' => 'Termasuk',
        'excludes' => 'Tidak Termasuk',
        'down_payment' => 'Uang Muka',
    ];

    /**
     * @var Collection<int, Airline>|null
     */
    private ?Collection $airlines = null;

    public function __construct(private SpreadsheetValueParser $parser) {}

    /**
     * Validate a spreadsheet without saving anything.
     *
     * @return Analysis
     *
     * @throws InvalidSpreadsheetValue when the file cannot be read or holds no known sheet
     */
    public function analyze(string $absolutePath): array
    {
        return $this->analyzeSheets($this->readSheets($absolutePath), lockExisting: false);
    }

    /**
     * Validate the stored spreadsheet again and save every valid row in one transaction.
     */
    public function import(string $disk, string $path, string $originalName, ?User $user): Import
    {
        $sheets = $this->readSheets(Storage::disk($disk)->path($path));

        return DB::transaction(function () use ($sheets, $path, $originalName, $user): Import {
            $analysis = $this->analyzeSheets($sheets, lockExisting: true);

            $import = Import::create([
                'user_id' => $user?->id,
                'file_name' => $originalName,
                'file_path' => $path,
                'status' => ImportStatus::Completed,
            ]);

            $counts = ['create' => 0, 'update' => 0, 'error' => 0];
            $rowErrors = [];

            foreach ($analysis as $sheet => $rows) {
                foreach ($rows as $row) {
                    if ($row['action'] === 'error') {
                        $counts['error']++;
                        $rowErrors[] = [
                            'sheet' => $sheet === self::FLIGHT_TICKETS ? 'Tiket Pesawat' : 'Paket Umroh',
                            'row' => $row['row'],
                            'key' => $row['key'],
                            'errors' => $row['errors'],
                        ];

                        continue;
                    }

                    if ($row['action'] === 'unchanged') {
                        continue;
                    }

                    $this->persist($sheet, $row['attributes'] + ['import_id' => $import->id]);
                    $counts[$row['action']]++;
                }
            }

            $import->update([
                'created_count' => $counts['create'],
                'updated_count' => $counts['update'],
                'failed_count' => $counts['error'],
                'row_errors' => $rowErrors,
            ]);

            return $import;
        });
    }

    /**
     * @param  array<string, list<array{row: int, values: array<string, mixed>}>>  $sheets
     * @return Analysis
     */
    private function analyzeSheets(array $sheets, bool $lockExisting): array
    {
        $this->airlines = Airline::all();

        $analysis = [self::FLIGHT_TICKETS => [], self::UMROH_PACKAGES => []];
        $seenKeys = [];

        foreach ($sheets[self::FLIGHT_TICKETS] ?? [] as $row) {
            $analysis[self::FLIGHT_TICKETS][] = $this->analyzeFlightTicketRow($row['row'], $row['values'], $seenKeys, $lockExisting);
        }

        foreach ($sheets[self::UMROH_PACKAGES] ?? [] as $row) {
            $analysis[self::UMROH_PACKAGES][] = $this->analyzeUmrohPackageRow($row['row'], $row['values'], $seenKeys, $lockExisting);
        }

        return $analysis;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, int>  $seenKeys
     * @return RowResult
     */
    private function analyzeFlightTicketRow(int $rowNumber, array $values, array &$seenKeys, bool $lockExisting): array
    {
        $errors = [];
        $read = $this->reader($values, $errors);

        $pnr = $read('pnr', 'PNR', 'upper', required: true);
        $airline = $this->resolveAirline($read('airline', 'Maskapai', 'text', required: true), $errors);
        $tripType = $read('trip_type', 'Tipe Perjalanan', fn ($value): ?TripType => $this->enum(TripType::class, $value), required: true);

        $attributes = [
            'pnr' => $pnr,
            'airline_id' => $airline?->id,
            'trip_type' => $tripType,
            'origin_code' => $read('origin_code', 'Asal', fn ($value): ?string => $this->airportCode($value), required: true),
            'destination_code' => $read('destination_code', 'Tujuan', fn ($value): ?string => $this->airportCode($value), required: true),
            'departure_date' => $read('departure_date', 'Tgl Berangkat', 'date', required: true),
            'departure_flight_number' => $read('departure_flight_number', 'No Penerbangan Pergi', 'upper', required: true),
            'departure_time' => $read('departure_time', 'Jam Berangkat', 'time', required: true),
            'arrival_time' => $read('arrival_time', 'Jam Tiba', 'time', required: true),
            'transit' => $read('transit', 'Transit', 'upper'),
            'return_date' => null,
            'return_flight_number' => null,
            'return_departure_time' => null,
            'return_arrival_time' => null,
            'cabin_class' => $read('cabin_class', 'Kelas', fn ($value): ?CabinClass => $this->enum(CabinClass::class, $value)) ?? CabinClass::Economy,
            'baggage_kg' => $read('baggage_kg', 'Bagasi (kg)', 'integer'),
            'total_seats' => $read('total_seats', 'Jumlah Seat', 'integer', required: true),
            'price_adult' => $read('price_adult', 'Harga Dewasa', 'integer', required: true),
            'price_child' => $read('price_child', 'Harga Anak', 'integer'),
            'price_infant' => $read('price_infant', 'Harga Bayi', 'integer'),
            'payment_deadline' => $read('payment_deadline', 'Batas Pelunasan', 'date'),
            'status' => $read('status', 'Status', fn ($value): ?TicketStatus => $this->enum(TicketStatus::class, $value), required: true),
            'notes' => $read('notes', 'Catatan', 'text'),
        ];

        if ($tripType === TripType::RoundTrip) {
            $attributes['return_date'] = $read('return_date', 'Tgl Pulang', 'date', required: true);
            $attributes['return_flight_number'] = $read('return_flight_number', 'No Penerbangan Pulang', 'upper', required: true);
            $attributes['return_departure_time'] = $read('return_departure_time', 'Jam Berangkat Pulang', 'time', required: true);
            $attributes['return_arrival_time'] = $read('return_arrival_time', 'Jam Tiba Pulang', 'time', required: true);
        }

        if ($pnr !== null && preg_match('/^[A-Z0-9]{5,10}$/', $pnr) !== 1) {
            $errors[] = 'PNR harus 5-10 huruf/angka tanpa spasi';
        }

        if ($attributes['origin_code'] !== null && $attributes['origin_code'] === $attributes['destination_code']) {
            $errors[] = 'Asal dan Tujuan tidak boleh sama';
        }

        $this->checkDateOrder($attributes['departure_date'], $attributes['return_date'], $errors);
        $this->checkPositive($attributes['total_seats'], 'Jumlah Seat', $errors);
        $this->checkPositive($attributes['price_adult'], 'Harga Dewasa', $errors);
        $this->checkMaxLength($attributes, ['departure_flight_number' => 50, 'return_flight_number' => 50, 'transit' => 50], $errors);

        $key = $pnr !== null && $airline !== null ? "{$pnr} / {$airline->name}" : ($pnr ?? '(kosong)');
        $existing = null;

        if ($pnr !== null && $airline !== null) {
            $this->checkDuplicate("ticket:{$pnr}:{$airline->id}", $rowNumber, $seenKeys, $errors);
            $existing = FlightTicket::where('pnr', $pnr)->whereBelongsTo($airline)
                ->when($lockExisting, fn ($query) => $query->lockForUpdate())
                ->first();
        }

        $summary = [
            'Maskapai' => $airline->name ?? '-',
            'Rute' => ($attributes['origin_code'] ?? '?').' → '.($attributes['destination_code'] ?? '?'),
            'Tgl Berangkat' => $attributes['departure_date']?->format('d/m/Y') ?? '-',
            'Seat' => (string) ($attributes['total_seats'] ?? '-'),
            'Harga' => $this->money($attributes['price_adult']),
        ];

        return $this->result($rowNumber, $key, $summary, $attributes, $errors, $existing ?? new FlightTicket);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, int>  $seenKeys
     * @return RowResult
     */
    private function analyzeUmrohPackageRow(int $rowNumber, array $values, array &$seenKeys, bool $lockExisting): array
    {
        $errors = [];
        $read = $this->reader($values, $errors);

        $code = $read('code', 'Kode Paket', 'upper', required: true);
        $airline = $this->resolveAirline($read('airline', 'Maskapai', 'text', required: true), $errors);

        $attributes = [
            'code' => $code,
            'name' => $read('name', 'Nama Paket', 'text', required: true),
            'duration_days' => $read('duration_days', 'Jumlah Hari', 'integer', required: true),
            'departure_date' => $read('departure_date', 'Tgl Berangkat', 'date', required: true),
            'return_date' => $read('return_date', 'Tgl Pulang', 'date', required: true),
            'airline_id' => $airline?->id,
            'pnr' => $read('pnr', 'PNR', 'upper'),
            'departure_airport_code' => $read('departure_airport_code', 'Bandara Keberangkatan', fn ($value): ?string => $this->airportCode($value), required: true),
            'route' => $read('route', 'Rute', 'upper'),
            'hotel_makkah' => $read('hotel_makkah', 'Hotel Makkah', 'text'),
            'hotel_makkah_stars' => $read('hotel_makkah_stars', 'Bintang Makkah', fn ($value): ?int => $this->stars($value)),
            'hotel_madinah' => $read('hotel_madinah', 'Hotel Madinah', 'text'),
            'hotel_madinah_stars' => $read('hotel_madinah_stars', 'Bintang Madinah', fn ($value): ?int => $this->stars($value)),
            'total_seats' => $read('total_seats', 'Jumlah Seat', 'integer', required: true),
            'price_quad' => $read('price_quad', 'Harga Quad', 'integer', required: true),
            'price_triple' => $read('price_triple', 'Harga Triple', 'integer'),
            'price_double' => $read('price_double', 'Harga Double', 'integer'),
            'includes' => $read('includes', 'Termasuk', 'text'),
            'excludes' => $read('excludes', 'Tidak Termasuk', 'text'),
            'down_payment' => $read('down_payment', 'Uang Muka', 'integer'),
            'payment_deadline' => $read('payment_deadline', 'Batas Pelunasan', 'date'),
            'status' => $read('status', 'Status', fn ($value): ?TicketStatus => $this->enum(TicketStatus::class, $value), required: true),
            'notes' => $read('notes', 'Catatan', 'text'),
        ];

        $this->checkMaxLength($attributes, ['code' => 50, 'pnr' => 10, 'name' => 255, 'route' => 255, 'hotel_makkah' => 255, 'hotel_madinah' => 255], $errors);

        $this->checkDateOrder($attributes['departure_date'], $attributes['return_date'], $errors);
        $this->checkPositive($attributes['duration_days'], 'Jumlah Hari', $errors);
        $this->checkPositive($attributes['total_seats'], 'Jumlah Seat', $errors);
        $this->checkPositive($attributes['price_quad'], 'Harga Quad', $errors);

        $existing = null;

        if ($code !== null) {
            $this->checkDuplicate("package:{$code}", $rowNumber, $seenKeys, $errors);
            $existing = UmrohPackage::where('code', $code)
                ->when($lockExisting, fn ($query) => $query->lockForUpdate())
                ->first();
        }

        $summary = [
            'Nama' => $attributes['name'] ?? '-',
            'Maskapai' => $airline->name ?? '-',
            'Tgl Berangkat' => $attributes['departure_date']?->format('d/m/Y') ?? '-',
            'Seat' => (string) ($attributes['total_seats'] ?? '-'),
            'Harga' => $this->money($attributes['price_quad']),
        ];

        return $this->result($rowNumber, $code ?? '(kosong)', $summary, $attributes, $errors, $existing ?? new UmrohPackage);
    }

    /**
     * Decide whether a validated row creates, updates or leaves a record untouched.
     *
     * @param  array<string, string>  $summary
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $errors
     * @return RowResult
     */
    private function result(int $rowNumber, string $key, array $summary, array $attributes, array $errors, FlightTicket|UmrohPackage $model): array
    {
        $changes = [];

        if ($errors === [] && $model->exists && $attributes['total_seats'] < $model->booked_seats) {
            $errors[] = "Jumlah Seat ({$attributes['total_seats']}) lebih kecil dari seat yang sudah terbooking ({$model->booked_seats})";
        }

        if ($errors === []) {
            $preview = clone $model;
            $preview->fill($attributes);
            $changes = array_values(array_map(fn (string $attribute): string => self::LABELS[$attribute] ?? $attribute, array_keys($preview->getDirty())));
        }

        $action = match (true) {
            $errors !== [] => 'error',
            ! $model->exists => 'create',
            $changes === [] => 'unchanged',
            default => 'update',
        };

        return [
            'row' => $rowNumber,
            'action' => $action,
            'key' => $key,
            'summary' => $summary,
            'changes' => $action === 'update' ? $changes : [],
            'errors' => $errors,
            'attributes' => $attributes,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persist(string $sheet, array $attributes): Model
    {
        if ($sheet === self::FLIGHT_TICKETS) {
            return FlightTicket::updateOrCreate(
                ['pnr' => $attributes['pnr'], 'airline_id' => $attributes['airline_id']],
                $attributes,
            );
        }

        return UmrohPackage::updateOrCreate(['code' => $attributes['code']], $attributes);
    }

    /**
     * Build a closure that reads one column, records a readable error and returns null on failure.
     *
     * @param  array<string, mixed>  $values
     * @param  list<string>  $errors
     */
    private function reader(array $values, array &$errors): callable
    {
        return function (string $field, string $label, string|callable $parse, bool $required = false) use ($values, &$errors): mixed {
            $raw = $values[$field] ?? null;

            try {
                $value = is_string($parse) ? $this->parser->{$parse}($raw) : $parse($raw);
            } catch (InvalidSpreadsheetValue $exception) {
                $errors[] = "{$label}: {$exception->getMessage()}";

                return null;
            }

            if ($value === null && $required) {
                $errors[] = "{$label} wajib diisi";
            }

            return $value;
        };
    }

    /**
     * @param  list<string>  $errors
     */
    private function resolveAirline(?string $value, array &$errors): ?Airline
    {
        if ($value === null) {
            return null;
        }

        $needle = mb_strtolower($value);
        $airline = $this->airlines->first(fn (Airline $airline): bool => mb_strtolower($airline->name) === $needle || mb_strtolower($airline->code) === $needle);

        if ($airline === null) {
            $errors[] = "Maskapai \"{$value}\" belum terdaftar. Tambahkan dulu di menu Maskapai";
        }

        return $airline;
    }

    /**
     * @template TEnum of TicketStatus|TripType|CabinClass
     *
     * @param  class-string<TEnum>  $enum
     * @return TEnum|null
     */
    private function enum(string $enum, mixed $value): TicketStatus|TripType|CabinClass|null
    {
        $text = $this->parser->text($value);

        if ($text === null) {
            return null;
        }

        return $enum::fromSpreadsheet($text)
            ?? throw new InvalidSpreadsheetValue('"'.$text.'" tidak dikenal, pilih: '.implode(' / ', array_map(fn ($case): string => $case->getLabel(), $enum::cases())));
    }

    private function airportCode(mixed $value): ?string
    {
        $code = $this->parser->upper($value);

        if ($code !== null && preg_match('/^[A-Z]{3}$/', $code) !== 1) {
            throw new InvalidSpreadsheetValue("\"{$code}\" bukan kode bandara 3 huruf");
        }

        return $code;
    }

    private function stars(mixed $value): ?int
    {
        $stars = $this->parser->integer($value);

        if ($stars !== null && ($stars < 1 || $stars > 5)) {
            throw new InvalidSpreadsheetValue('harus 1 sampai 5');
        }

        return $stars;
    }

    /**
     * @param  list<string>  $errors
     */
    private function checkDateOrder(mixed $departure, mixed $return, array &$errors): void
    {
        if ($departure !== null && $return !== null && $return->lessThan($departure)) {
            $errors[] = 'Tgl Pulang tidak boleh sebelum Tgl Berangkat';
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private function checkPositive(?int $value, string $label, array &$errors): void
    {
        if ($value !== null && $value < 1) {
            $errors[] = "{$label} harus lebih dari 0";
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, int>  $limits
     * @param  list<string>  $errors
     */
    private function checkMaxLength(array $attributes, array $limits, array &$errors): void
    {
        foreach ($limits as $attribute => $limit) {
            if (is_string($attributes[$attribute]) && mb_strlen($attributes[$attribute]) > $limit) {
                $errors[] = (self::LABELS[$attribute] ?? $attribute)." maksimal {$limit} karakter";
            }
        }
    }

    /**
     * @param  array<string, int>  $seenKeys
     * @param  list<string>  $errors
     */
    private function checkDuplicate(string $key, int $rowNumber, array &$seenKeys, array &$errors): void
    {
        if (isset($seenKeys[$key])) {
            $errors[] = "Duplikat dengan baris {$seenKeys[$key]} di file yang sama";

            return;
        }

        $seenKeys[$key] = $rowNumber;
    }

    private function money(?int $amount): string
    {
        return $amount === null ? '-' : 'Rp'.Number::format($amount, locale: 'id');
    }

    /**
     * Load every recognised sheet as rows keyed by model attribute, skipping blank and example rows.
     *
     * @return array<string, list<array{row: int, values: array<string, mixed>}>>
     *
     * @throws InvalidSpreadsheetValue
     */
    private function readSheets(string $absolutePath): array
    {
        try {
            $reader = IOFactory::createReaderForFile($absolutePath);

            if ($reader instanceof Csv) {
                $reader->setInputEncoding(Csv::GUESS_ENCODING);
            }

            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($absolutePath);
        } catch (Throwable) {
            throw new InvalidSpreadsheetValue('File tidak bisa dibaca. Pastikan formatnya .xlsx atau .csv');
        }

        $sheets = [];
        $foundKnownSheet = false;

        foreach ($spreadsheet->getAllSheets() as $worksheet) {
            $rows = $worksheet->toArray(null, true, false, false);
            $headers = array_map(fn (mixed $header): string => $this->normalizeHeader($header), $rows[0] ?? []);

            $type = match (true) {
                in_array('kode paket', $headers, true) => self::UMROH_PACKAGES,
                in_array('pnr', $headers, true) && in_array('tipe perjalanan', $headers, true) => self::FLIGHT_TICKETS,
                default => null,
            };

            if ($type === null) {
                continue;
            }

            $foundKnownSheet = true;

            $columns = $type === self::FLIGHT_TICKETS ? self::FLIGHT_TICKET_COLUMNS : self::UMROH_PACKAGE_COLUMNS;
            $keyColumn = $type === self::FLIGHT_TICKETS ? 'pnr' : 'code';

            foreach (array_slice($rows, 1, null, true) as $index => $cells) {
                $values = [];

                foreach ($headers as $position => $header) {
                    if (isset($columns[$header])) {
                        $values[$columns[$header]] = $cells[$position] ?? null;
                    }
                }

                if ($this->isBlankRow($values) || $this->isExampleRow($values[$keyColumn] ?? null)) {
                    continue;
                }

                $sheets[$type][] = ['row' => $index + 1, 'values' => $values];
            }
        }

        if (! $foundKnownSheet) {
            throw new InvalidSpreadsheetValue('Sheet "Tiket Pesawat" atau "Paket Umroh" tidak ditemukan. Gunakan template import yang disediakan');
        }

        return $sheets;
    }

    private function normalizeHeader(mixed $header): string
    {
        $text = mb_strtolower(str_replace('*', '', (string) $header));

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function isBlankRow(array $values): bool
    {
        foreach ($values as $value) {
            if ($this->parser->text($value) !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * The template ships with example rows whose key starts with "CONTOH"; never import them.
     */
    private function isExampleRow(mixed $key): bool
    {
        return str_starts_with((string) $this->parser->upper($key), 'CONTOH');
    }
}
