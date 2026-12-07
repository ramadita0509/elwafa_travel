<?php

namespace App\Http\Requests;

use App\Enums\PassengerType;
use App\Models\FlightTicket;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreFlightBookingRequest extends StoreBookingRequest
{
    public function product(): FlightTicket
    {
        return $this->route('flightTicket');
    }

    /**
     * Children must be 2–11 and infants under 2 on the departure date, as airlines price them.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $minPax = $this->product()->min_pax;

                if ($minPax !== null && count($this->validated('passengers')) < $minPax) {
                    $validator->errors()->add('passengers', "Tiket group ini minimal {$minPax} pax.");

                    return;
                }

                $departureDate = $this->product()->departure_date;

                foreach ($this->validated('passengers') as $index => $passenger) {
                    $type = PassengerType::from($passenger['type']);

                    if ($type === PassengerType::Adult || blank($passenger['birth_date'] ?? null)) {
                        continue;
                    }

                    $age = Carbon::parse($passenger['birth_date'])->diffInYears($departureDate);
                    $fitsType = $type === PassengerType::Infant ? $age < 2 : $age >= 2 && $age < 12;

                    if (! $fitsType) {
                        $validator->errors()->add(
                            "passengers.{$index}.birth_date",
                            $type === PassengerType::Infant
                                ? 'Bayi harus berusia di bawah 2 tahun saat berangkat.'
                                : 'Anak harus berusia 2–11 tahun saat berangkat.',
                        );
                    }
                }
            },
        ];
    }
}
