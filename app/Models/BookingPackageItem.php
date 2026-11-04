<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingPackageItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_package_id',
        'product_id',
        'quantity',
    ];

    public function package()
    {
        return $this->belongsTo(BookingPackage::class, 'booking_package_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
