<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $guarded = [];

    protected $casts = [
        'booking_date' => 'datetime',
        'package_price' => 'decimal:2',
        'down_payment' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function package()
    {
        return $this->belongsTo(BookingPackage::class, 'package_id');
    }

    public function addonDetails()
    {
        return $this->hasMany(BookingAddonDetail::class);
    }

    // Helper method untuk generate booking code
    public static function generateBookingCode()
    {
        $date = date('Ymd');
        $lastBooking = self::where('booking_code', 'like', "BOOK-{$date}-%")
            ->orderBy('id', 'desc')
            ->first();
        
        $lastNumber = 0;
        if ($lastBooking) {
            $parts = explode('-', $lastBooking->booking_code);
            $lastSeq = end($parts);
            $lastNumber = intval($lastSeq);
        }

        do {
            $lastNumber++;
            $nextNumber = str_pad($lastNumber, 4, '0', STR_PAD_LEFT);
            $candidateCode = "BOOK-{$date}-{$nextNumber}";
        } while (self::where('booking_code', $candidateCode)->exists());
        
        return $candidateCode;
    }

    // Helper method untuk mendapatkan label kategori studio
    public function getStudioCategoryLabelAttribute()
    {
        $labels = [
            'family_graduation' => 'Family/Graduation',
            'prewedding_indoor' => 'Prewedding Indoor',
            'studio_outdoor' => 'Studio Outdoor',
            'sewa_event' => 'Sewa Event',
            'custom' => 'Custom',
        ];
        
        return $labels[$this->studio_category] ?? $this->studio_category;
    }

    // Helper method untuk mendapatkan label status
    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'completed' => 'Completed',
            'done' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
        
        return $labels[$this->status] ?? $this->status;
    }

    // Helper method untuk mendapatkan label metode pembayaran
    public function getPaymentMethodLabelAttribute()
    {
        $labels = [
            'Cash' => 'Tunai (Cash)',
            'Transfer' => 'Transfer Bank',
            'QRIS' => 'QRIS',
        ];
        
        return $labels[$this->payment_method] ?? $this->payment_method;
    }

    // Helper method untuk menghitung additional charge jika melebihi max orang
    public function calculateAdditionalCharge($packageType, $numberOfPeople)
    {
        $additionalCharge = 0;
        $extraPrice = BookingAddon::getExtraPersonPrice();
        
        if ((str_contains((string) $packageType, 'Paket 3') || str_contains((string) $packageType, 'max 15')) && $numberOfPeople > 15) {
            $additionalPeople = $numberOfPeople - 15;
            $additionalCharge = $additionalPeople * $extraPrice;
        }
        
        return $additionalCharge;
    }
}
