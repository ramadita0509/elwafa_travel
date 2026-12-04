<?php

namespace App\Http\Requests;

use App\Enums\PassengerType;
use App\Enums\RoomType;
use App\Models\UmrohPackage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreUmrohBookingRequest extends StoreBookingRequest
{
    public function product(): UmrohPackage
    {
        return $this->route('umrohPackage');
    }

    /**
     * Umroh packages are priced per pilgrim by room type, so every pilgrim is booked as an adult seat.
     */
    protected function prepareForValidation(): void
    {
        $passengers = $this->input('passengers');

        if (is_array($passengers)) {
            $this->merge([
                'passengers' => array_map(
                    fn (mixed $passenger): mixed => is_array($passenger) ? [...$passenger, 'type' => PassengerType::Adult->value] : $passenger,
                    $passengers,
                ),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'room_type' => ['required', Rule::enum(RoomType::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'room_type' => 'tipe kamar',
            'passengers' => 'jamaah',
        ];
    }

    public function roomType(): RoomType
    {
        return RoomType::from($this->validated('room_type'));
    }
}
