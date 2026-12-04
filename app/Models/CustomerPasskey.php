<?php

namespace App\Models;

use Laravel\Passkeys\Passkey;

class CustomerPasskey extends Passkey
{
    protected $table = 'customer_passkeys';
}
