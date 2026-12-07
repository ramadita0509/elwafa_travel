<?php

namespace App\Http\Requests;

use App\Enums\PassengerType;
use App\Models\CatalogProduct;
use App\Models\FlightTicket;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Contact and passenger rules shared by every booking form.
 */
abstract class StoreBookingRequest extends FormRequest
{
    public const int MAX_PASSENGERS = 200;

    /**
     * The ticket being booked.
     */
    abstract public function product(): FlightTicket|CatalogProduct;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'passengers' => ['required', 'array', 'min:1', 'max:'.self::MAX_PASSENGERS],
            'passengers.*.type' => ['required', Rule::enum(PassengerType::class)],
            'passengers.0.title' => ['required', 'string', 'max:20'],
            'passengers.0.first_name' => ['required', 'string', 'max:100'],
            'passengers.*.title' => ['nullable', 'string', 'max:20'],
            'passengers.*.first_name' => ['nullable', 'string', 'max:100'],
            'passengers.*.last_name' => ['nullable', 'string', 'max:100'],
            'passengers.*.birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'passengers.*.nationality' => ['nullable', 'string', 'max:50'],
            'passengers.*.passport_number' => ['nullable', 'string', 'max:30'],
            'passengers.*.passport_expiry' => ['nullable', 'date', 'after:today'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $types = collect($this->validated('passengers'))->pluck('type');
                $adults = $types->filter(fn (string $type): bool => $type === PassengerType::Adult->value)->count();
                $infants = $types->filter(fn (string $type): bool => $type === PassengerType::Infant->value)->count();

                if ($adults === 0) {
                    $validator->errors()->add('passengers', 'Minimal harus ada 1 penumpang dewasa.');
                }

                if ($infants > $adults) {
                    $validator->errors()->add('passengers', 'Setiap bayi harus didampingi 1 penumpang dewasa.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contact_name' => 'nama pemesan',
            'contact_phone' => 'nomor WhatsApp',
            'contact_email' => 'email',
            'passengers' => 'penumpang',
            'passengers.0.title' => 'sapaan',
            'passengers.0.first_name' => 'nama depan',
            'passengers.*.title' => 'sapaan',
            'passengers.*.first_name' => 'nama depan',
            'passengers.*.last_name' => 'nama belakang',
            'passengers.*.birth_date' => 'tanggal lahir',
            'passengers.*.passport_number' => 'nomor paspor',
            'passengers.*.passport_expiry' => 'masa berlaku paspor',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'max' => ':Attribute maksimal :max karakter.',
            'passengers.max' => 'Maksimal :max penumpang per booking.',
            'passengers.min' => 'Minimal 1 penumpang.',
            'email' => 'Format email tidak valid.',
            'date' => ':Attribute bukan tanggal yang valid.',
            'before_or_equal' => ':Attribute tidak boleh di masa depan.',
            'after' => 'Paspor sudah tidak berlaku.',
            'regex' => ':Attribute hanya boleh berisi angka, spasi, atau tanda +.',
            'enum' => ':Attribute tidak valid.',
        ];
    }

    /**
     * Only the lead jamaah fills in their details; the rest of the group is named after them until the admin completes the manifest.
     *
     * @return list<array<string, string|null>>
     */
    public function passengers(): array
    {
        $passengers = array_values($this->validated('passengers'));
        $lead = $passengers[0];

        return array_map(fn (array $passenger, int $index): array => $index === 0 ? $passenger : [
            ...$passenger,
            'title' => filled($passenger['title'] ?? null) ? $passenger['title'] : '-',
            'first_name' => filled($passenger['first_name'] ?? null)
                ? $passenger['first_name']
                : 'Jamaah '.($index + 1).' (rombongan '.$lead['first_name'].')',
        ], $passengers, array_keys($passengers));
    }

    /**
     * @return array{contact_name: string, contact_phone: string, contact_email: string|null, notes: string|null}
     */
    public function contact(): array
    {
        return [
            'contact_name' => $this->validated('contact_name'),
            'contact_phone' => $this->validated('contact_phone'),
            'contact_email' => $this->validated('contact_email'),
            'notes' => $this->validated('notes'),
        ];
    }
}
