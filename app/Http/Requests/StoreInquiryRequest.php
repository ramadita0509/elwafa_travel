<?php

namespace App\Http\Requests;

use App\Actions\Catalog\CatalogListing;
use App\Enums\CatalogProductType;
use App\Models\CatalogProduct;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A request for a Tiket Group, Paket LA or Visa quote, or a custom group ticket route.
 */
class StoreInquiryRequest extends FormRequest
{
    /**
     * Inquiry types with the heading shown on their form.
     *
     * @var array<string, string>
     */
    public const array TITLES = [
        'group' => 'Tiket Group',
        'paket-la' => 'Paket LA',
        'visa' => 'Visa',
        'request-group' => 'Request Ticket Group',
    ];

    /**
     * The type whose destination is typed freely instead of picked from a list.
     */
    public const string FREE_DESTINATION_TYPE = 'request-group';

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
            'type' => ['required', Rule::in(array_keys(self::TITLES))],
            'destination' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'pax' => ['required', 'integer', 'min:1', 'max:1000'],
            'travel_date' => ['nullable', 'date', 'after_or_equal:today'],
            'message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Group, Paket LA and Visa inquiries must name one of the official destinations.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->validated('type') === self::FREE_DESTINATION_TYPE) {
                    return;
                }

                if (! in_array($this->validated('destination'), self::destinations($this->validated('type')), true)) {
                    $validator->errors()->add('destination', 'Tujuan tidak tersedia. Pilih dari daftar.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination.required' => 'Tujuan wajib diisi.',
            'name.required' => 'Nama wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.min' => 'Nomor WhatsApp minimal 9 digit.',
            'email.email' => 'Format email tidak valid.',
            'pax.required' => 'Jumlah pax wajib diisi.',
            'pax.integer' => 'Jumlah pax harus berupa angka.',
            'pax.min' => 'Jumlah pax minimal 1.',
            'pax.max' => 'Jumlah pax maksimal 1000. Untuk jumlah lebih besar, tulis di catatan.',
            'travel_date.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
        ];
    }

    /**
     * Destinations a Group, Paket LA or Visa inquiry may name, keyed by slug.
     *
     * @return array<string, string>
     */
    public static function destinations(string $type): array
    {
        if ($type === CatalogProductType::Visa->value) {
            return CatalogProduct::query()->active()->where('type', CatalogProductType::Visa)
                ->pluck('title', 'region')
                ->all();
        }

        return CatalogListing::REGIONS[$type] ?? [];
    }
}
