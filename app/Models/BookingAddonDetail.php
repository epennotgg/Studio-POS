<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingAddonDetail extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'subtotal' => 'decimal:2',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function addon()
    {
        return $this->belongsTo(BookingAddon::class, 'addon_id');
    }
}
