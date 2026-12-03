<?php

namespace App\Models;

use Database\Factories\AirlineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Airline extends Model
{
    /** @use HasFactory<AirlineFactory> */
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'name',
    ];

    public function flightTickets(): HasMany
    {
        return $this->hasMany(FlightTicket::class);
    }

    public function umrohPackages(): HasMany
    {
        return $this->hasMany(UmrohPackage::class);
    }
}
