<?php

namespace App\Http\Requests;

use App\Actions\Catalog\CatalogListing;
use App\Enums\TripType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ListFlightTicketsRequest extends FormRequest
{
    public const array SORTS = ['cheapest', 'earliest', 'seats'];

    public const array STOPS = ['direct', 'transit'];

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
            'origin' => ['nullable', 'string', 'size:3'],
            'destination' => ['nullable', 'string', 'size:3'],
            'month' => ['nullable', 'date_format:Y-m'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('date_from'), 'after_or_equal:date_from')],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'airline' => ['nullable', 'string', 'max:3'],
            'airlines' => ['nullable', 'array'],
            'airlines.*' => ['string', 'max:3'],
            'trip_type' => ['nullable', Rule::enum(TripType::class)],
            'stops' => ['nullable', 'array'],
            'stops.*' => [Rule::in(self::STOPS)],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'passengers' => ['nullable', 'integer', 'min:1', 'max:'.StoreBookingRequest::MAX_PASSENGERS],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'group' => ['nullable', 'boolean'],
            'region' => ['nullable', Rule::in(array_keys(CatalogListing::REGIONS['group']))],
        ];
    }

    /**
     * @return array{origin?: string|null, destination?: string|null, month?: string|null, date_from?: string|null, date_to?: string|null, date?: string|null, airline?: string|null, airlines?: list<string>|null, trip_type?: string|null, stops?: list<string>|null, max_price?: int|string|null, passengers?: int|string|null, sort?: string|null}
     */
    public function filters(): array
    {
        return Arr::except($this->validated(), ['group', 'region']);
    }

    /**
     * The search filters plus the Tiket Group switch and region, as the mobile app sends them.
     *
     * @return array<string, mixed>
     */
    public function catalogFilters(): array
    {
        $isGroupSearch = $this->boolean('group');

        return [
            ...$this->filters(),
            'group' => $isGroupSearch,
            'region' => $isGroupSearch ? $this->validated('region') : null,
        ];
    }
}
