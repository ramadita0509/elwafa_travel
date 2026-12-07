<?php

namespace App\Imports;

use App\Actions\Catalog\CatalogListing;
use App\Enums\CabinClass;
use App\Enums\CatalogProductType;
use App\Enums\ImportStatus;
use App\Enums\TicketStatus;
use App\Enums\TripType;
use App\Models\Airline;
use App\Models\CatalogProduct;
use App\Models\FlightTicket;
use App\Models\Import;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use Throwable;

/**
 * Reads the "Tiket Pesawat", "Tiket Group", "Paket LA" and "Visa" sheets of the import template,
 * validates every row, and creates or updates the matching records.
 *
 * Flight and group tickets are matched on PNR + airline, Paket LA and Visa products on name + destination,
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
 * @phpstan-type Analysis array{flight_tickets: list<RowResult>, group_tickets: list<RowResult>, paket_la: list<RowResult>, visa: list<RowResult>}
 */
class InventorySpreadsheetImporter
{
    public const string FLIGHT_TICKETS = 'flight_tickets';

    public const string GROUP_TICKETS = 'group_tickets';

    public const string PAKET_LA = 'paket_la';

    public const string VISA = 'visa';

    /**
     * Analysis key => sheet name in the template.
     *
     * @var array<string, string>
     */
    public const array SHEET_NAMES = [
        self::FLIGHT_TICKETS => 'Tiket Pesawat',
        self::GROUP_TICKETS => 'Tiket Group',
        self::PAKET_LA => 'Paket LA',
        self::VISA => 'Visa',
    ];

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
    private const array GROUP_TICKET_COLUMNS = [
        'wilayah' => 'group_region',
        'minimal pax' => 'min_pax',
    ] + self::FLIGHT_TICKET_COLUMNS;

    /**
     * @var array<string, string>
     */
    private const array PAKET_LA_COLUMNS = [
        'nama paket' => 'title',
        'tujuan' => 'region',
        'keterangan singkat' => 'subtitle',
        'badge' => 'badge',
        'minimal pax' => 'min_pax',
        'harga per pax (rp)' => 'price_per_pax',
        'info singkat' => 'highlights',
        'sudah termasuk' => 'includes',
        'deskripsi' => 'description',
        'urutan tampil' => 'sort_order',
        'status' => 'status',
    ];

    /**
     * @var array<string, string>
     */
    private const array VISA_COLUMNS = [
        'nama visa' => 'title',
        'negara' => 'region',
        'keterangan singkat' => 'subtitle',
        'badge' => 'badge',
        'minimal pax' => 'min_pax',
        'harga per pax (rp)' => 'price_per_pax',
        'harga coret (rp)' => 'original_price',
        'lama proses (hari)' => 'processing_days',
        'masa berlaku' => 'validity',
        'jenis visa' => 'visa_kind',
        'butuh appointment' => 'needs_appointment',
        'butuh paspor fisik' => 'needs_physical_passport',
        'info singkat' => 'highlights',
        'persyaratan dokumen' => 'includes',
        'deskripsi' => 'description',
        'urutan tampil' => 'sort_order',
        'status' => 'status',
    ];

    /**
     * Attribute => label shown to the admin, used for change lists.
     *
     * @var array<string, string>
     */
    private const array LABELS = [
        'pnr' => 'PNR',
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
        'group_region' => 'Wilayah',
        'min_pax' => 'Minimal Pax',
        'title' => 'Nama',
        'region' => 'Tujuan',
        'subtitle' => 'Keterangan Singkat',
        'badge' => 'Badge',
        'price_per_pax' => 'Harga per Pax',
        'original_price' => 'Harga Coret',
        'processing_days' => 'Lama Proses',
        'validity' => 'Masa Berlaku',
        'visa_kind' => 'Jenis Visa',
        'needs_appointment' => 'Butuh Appointment',
        'needs_physical_passport' => 'Butuh Paspor Fisik',
        'highlights' => 'Info Singkat',
        'includes' => 'Sudah Termasuk / Persyaratan',
        'description' => 'Deskripsi',
        'sort_order' => 'Urutan Tampil',
        'is_active' => 'Status',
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
                            'sheet' => self::SHEET_NAMES[$sheet],
                            'row' => $row['row'],
                            'key' => $row['key'],
                            'errors' => $row['errors'],
                        ];

                        continue;
                    }

                    if ($row['action'] === 'unchanged') {
                        continue;
                    }

                    $this->persist($sheet, $row['attributes'], $import);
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

        $analysis = array_fill_keys(array_keys(self::SHEET_NAMES), []);
        $seenKeys = [];

        foreach (array_keys(self::SHEET_NAMES) as $sheet) {
            foreach ($sheets[$sheet] ?? [] as $row) {
                $analysis[$sheet][] = match ($sheet) {
                    self::FLIGHT_TICKETS => $this->analyzeFlightTicketRow($row['row'], $row['values'], $seenKeys, $lockExisting, isGroup: false),
                    self::GROUP_TICKETS => $this->analyzeFlightTicketRow($row['row'], $row['values'], $seenKeys, $lockExisting, isGroup: true),
                    self::PAKET_LA => $this->analyzeCatalogRow(CatalogProductType::PaketLa, $row['row'], $row['values'], $seenKeys, $lockExisting),
                    self::VISA => $this->analyzeCatalogRow(CatalogProductType::Visa, $row['row'], $row['values'], $seenKeys, $lockExisting),
                };
            }
        }

        return $analysis;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, int>  $seenKeys
     * @return RowResult
     */
    private function analyzeFlightTicketRow(int $rowNumber, array $values, array &$seenKeys, bool $lockExisting, bool $isGroup): array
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
            'group_region' => $isGroup ? $read('group_region', 'Wilayah', fn ($value): ?string => $this->regionOption('group', $value), required: true) : null,
            'min_pax' => $isGroup ? $read('min_pax', 'Minimal Pax', fn ($value): ?int => $this->paxTier($value), required: true) : null,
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

        if ($existing !== null && $existing->isGroupTicket() !== $isGroup) {
            $errors[] = $isGroup
                ? 'PNR ini terdaftar sebagai tiket pesawat biasa, ubah lewat sheet "Tiket Pesawat"'
                : 'PNR ini terdaftar sebagai Tiket Group, ubah lewat sheet "Tiket Group"';
        }

        $summary = [
            ...($isGroup ? ['Wilayah' => CatalogListing::REGIONS['group'][$attributes['group_region']] ?? '-', 'Min. Pax' => (string) ($attributes['min_pax'] ?? '-')] : []),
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
    private function analyzeCatalogRow(CatalogProductType $type, int $rowNumber, array $values, array &$seenKeys, bool $lockExisting): array
    {
        $errors = [];
        $read = $this->reader($values, $errors);
        $isVisa = $type === CatalogProductType::Visa;

        $title = $read('title', $isVisa ? 'Nama Visa' : 'Nama Paket', 'text', required: true);
        $region = $isVisa
            ? $read('region', 'Negara', fn ($value): ?string => $this->countrySlug($value), required: true)
            : $read('region', 'Tujuan', fn ($value): ?string => $this->regionOption($type->value, $value), required: true);

        $attributes = [
            'type' => $type,
            'title' => $title,
            'region' => $region,
            'subtitle' => $read('subtitle', 'Keterangan Singkat', 'text'),
            'badge' => $read('badge', 'Badge', 'text'),
            'min_pax' => $read('min_pax', 'Minimal Pax', fn ($value): ?int => $this->paxTier($value), required: true),
            'price_per_pax' => $read('price_per_pax', 'Harga per Pax', 'integer', required: true),
            'highlights' => $read('highlights', 'Info Singkat', 'list'),
            'includes' => $read('includes', $isVisa ? 'Persyaratan Dokumen' : 'Sudah Termasuk', 'list'),
            'description' => $read('description', 'Deskripsi', 'paragraph'),
            'sort_order' => $read('sort_order', 'Urutan Tampil', 'integer') ?? 0,
            'is_active' => $read('status', 'Status', fn ($value): ?bool => $this->isActive($value), required: true),
        ];

        if ($isVisa) {
            $attributes += [
                'original_price' => $read('original_price', 'Harga Coret', 'integer'),
                'processing_days' => $read('processing_days', 'Lama Proses', 'integer', required: true),
                'validity' => $read('validity', 'Masa Berlaku', 'text', required: true),
                'visa_kind' => $read('visa_kind', 'Jenis Visa', fn ($value): ?string => $this->visaKind($value), required: true),
                'needs_appointment' => $read('needs_appointment', 'Butuh Appointment', 'boolean') ?? false,
                'needs_physical_passport' => $read('needs_physical_passport', 'Butuh Paspor Fisik', 'boolean') ?? false,
            ];

            $this->checkPositive($attributes['processing_days'], 'Lama Proses', $errors);
            $this->checkPositive($attributes['original_price'], 'Harga Coret', $errors);
        }

        $this->checkPositive($attributes['price_per_pax'], 'Harga per Pax', $errors);
        $this->checkMaxLength($attributes, ['title' => 255, 'subtitle' => 255, 'badge' => 30, 'region' => 50, 'validity' => 50], $errors);

        $regionName = $region === null ? null : (CatalogListing::REGIONS[$type->value][$region] ?? Str::headline($region));
        $key = $title !== null && $regionName !== null ? "{$title} / {$regionName}" : ($title ?? '(kosong)');
        $existing = null;

        if ($title !== null && $region !== null) {
            $this->checkDuplicate("{$type->value}:{$region}:".mb_strtolower($title), $rowNumber, $seenKeys, $errors);
            $existing = CatalogProduct::where('type', $type)->where('region', $region)->where('title', $title)
                ->when($lockExisting, fn ($query) => $query->lockForUpdate())
                ->first();
        }

        $summary = [
            $isVisa ? 'Negara' : 'Tujuan' => $regionName ?? '-',
            'Min. Pax' => (string) ($attributes['min_pax'] ?? '-'),
            'Harga /pax' => $this->money($attributes['price_per_pax']),
            'Status' => match ($attributes['is_active']) {
                true => 'Aktif',
                false => 'Nonaktif',
                default => '-',
            },
        ];

        return $this->result($rowNumber, $key, $summary, $attributes, $errors, $existing ?? new CatalogProduct);
    }

    /**
     * Decide whether a validated row creates, updates or leaves a record untouched.
     *
     * @param  array<string, string>  $summary
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $errors
     * @return RowResult
     */
    private function result(int $rowNumber, string $key, array $summary, array $attributes, array $errors, FlightTicket|CatalogProduct $model): array
    {
        $changes = [];

        if ($errors === [] && $model instanceof FlightTicket && $model->exists && $attributes['total_seats'] < $model->booked_seats) {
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
    private function persist(string $sheet, array $attributes, Import $import): Model
    {
        if ($sheet === self::FLIGHT_TICKETS || $sheet === self::GROUP_TICKETS) {
            return FlightTicket::updateOrCreate(
                ['pnr' => $attributes['pnr'], 'airline_id' => $attributes['airline_id']],
                $attributes + ['import_id' => $import->id],
            );
        }

        return CatalogProduct::updateOrCreate(
            ['type' => $attributes['type'], 'region' => $attributes['region'], 'title' => $attributes['title']],
            $attributes,
        );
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

    /**
     * Resolve a fixed destination (label or slug) to its slug, e.g. "Abu Dhabi - Dubai" => "abu-dhabi-dubai".
     */
    private function regionOption(string $catalog, mixed $value): ?string
    {
        $text = $this->parser->text($value);

        if ($text === null) {
            return null;
        }

        $needle = mb_strtolower($text);

        foreach (CatalogListing::REGIONS[$catalog] as $slug => $label) {
            if ($needle === $slug || $needle === mb_strtolower($label)) {
                return $slug;
            }
        }

        throw new InvalidSpreadsheetValue("\"{$text}\" tidak dikenal, pilih: ".implode(' / ', CatalogListing::REGIONS[$catalog]));
    }

    /**
     * Visa countries are free text; store them as the slug the booking form uses, e.g. "Korea Selatan" => "korea-selatan".
     */
    private function countrySlug(mixed $value): ?string
    {
        $text = $this->parser->text($value);

        if ($text === null) {
            return null;
        }

        $slug = Str::slug($text);

        if ($slug === '') {
            throw new InvalidSpreadsheetValue("\"{$text}\" bukan nama negara yang valid");
        }

        return $slug;
    }

    private function paxTier(mixed $value): ?int
    {
        $pax = $this->parser->integer($value);

        if ($pax !== null && ! in_array($pax, CatalogListing::PAX_TIERS, true)) {
            throw new InvalidSpreadsheetValue("{$pax} tidak tersedia, pilih: ".implode(' / ', CatalogListing::PAX_TIERS));
        }

        return $pax;
    }

    private function visaKind(mixed $value): ?string
    {
        $text = $this->parser->text($value);

        if ($text === null) {
            return null;
        }

        foreach (CatalogProduct::VISA_KINDS as $kind) {
            if (mb_strtolower($text) === mb_strtolower($kind)) {
                return $kind;
            }
        }

        throw new InvalidSpreadsheetValue("\"{$text}\" tidak dikenal, pilih: ".implode(' / ', CatalogProduct::VISA_KINDS));
    }

    /**
     * Products have no status column of their own; "Aktif" / "Nonaktif" maps to the is_active flag.
     */
    private function isActive(mixed $value): ?bool
    {
        $status = $this->enum(TicketStatus::class, $value);

        return $status === null ? null : $status === TicketStatus::Active;
    }

    private function airportCode(mixed $value): ?string
    {
        $code = $this->parser->upper($value);

        if ($code !== null && preg_match('/^[A-Z]{3}$/', $code) !== 1) {
            throw new InvalidSpreadsheetValue("\"{$code}\" bukan kode bandara 3 huruf");
        }

        return $code;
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
            if (is_string($attributes[$attribute] ?? null) && mb_strlen($attributes[$attribute]) > $limit) {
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

            $isTicketSheet = in_array('pnr', $headers, true) && in_array('tipe perjalanan', $headers, true);
            $isCatalogSheet = in_array('harga per pax (rp)', $headers, true);

            $type = match (true) {
                $isTicketSheet && in_array('wilayah', $headers, true) => self::GROUP_TICKETS,
                $isTicketSheet => self::FLIGHT_TICKETS,
                $isCatalogSheet && in_array('nama visa', $headers, true) => self::VISA,
                $isCatalogSheet && in_array('nama paket', $headers, true) => self::PAKET_LA,
                default => null,
            };

            if ($type === null) {
                continue;
            }

            $foundKnownSheet = true;

            $columns = match ($type) {
                self::FLIGHT_TICKETS => self::FLIGHT_TICKET_COLUMNS,
                self::GROUP_TICKETS => self::GROUP_TICKET_COLUMNS,
                self::PAKET_LA => self::PAKET_LA_COLUMNS,
                self::VISA => self::VISA_COLUMNS,
            };
            $keyColumn = $isTicketSheet ? 'pnr' : 'title';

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
            throw new InvalidSpreadsheetValue('Sheet "Tiket Pesawat", "Tiket Group", "Paket LA" atau "Visa" tidak ditemukan. Gunakan template import yang disediakan');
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
     * The template ships with example rows whose PNR or name starts with "CONTOH"; never import them.
     */
    private function isExampleRow(mixed $key): bool
    {
        return str_starts_with((string) $this->parser->upper($key), 'CONTOH');
    }
}
