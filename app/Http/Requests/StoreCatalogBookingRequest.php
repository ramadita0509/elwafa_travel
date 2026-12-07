<?php

namespace App\Http\Requests;

use App\Models\CatalogProduct;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Tiket Group, Paket LA or Visa booking: the lead jamaah's details plus the group size.
 */
class StoreCatalogBookingRequest extends StoreBookingRequest
{
    public const int MAX_PAX = 500;

    public function product(): CatalogProduct
    {
        return $this->route('catalogProduct');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'passengers' => ['required', 'array', 'min:'.$this->product()->min_pax, 'max:'.self::MAX_PAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'passengers.min' => 'Minimal :min pax untuk produk ini.',
            'passengers.max' => 'Maksimal :max pax per booking. Untuk rombongan lebih besar, hubungi admin.',
        ];
    }
}
