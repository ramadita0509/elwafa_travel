<?php

namespace App\Models;

use App\Enums\PassengerType;
use Database\Factories\BookingPassengerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPassenger extends Model
{
    /** @use HasFactory<BookingPassengerFactory> */
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_id',
        'type',
        'title',
        'first_name',
        'last_name',
        'birth_date',
        'nationality',
        'passport_number',
        'passport_expiry',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PassengerType::class,
            'birth_date' => 'date',
            'passport_expiry' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function fullName(): string
    {
        return trim("{$this->title} {$this->first_name} {$this->last_name}");
    }
}
