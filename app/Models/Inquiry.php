<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'type', 'destination', 'name', 'phone', 'email',
        'pax', 'travel_date', 'message', 'status',
    ];

    protected $casts = [
        'travel_date' => 'date',
    ];
}
