<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
    
    public function items() { return $this->hasMany(TransactionItem::class); }

    // Helper method untuk generate invoice ID
    public static function generateInvoiceId()
    {
        $date = date('Ymd');
        $lastTransaction = self::where('invoice_id', 'like', "INV-{$date}-%")->latest()->first();
        
        if ($lastTransaction) {
            $lastNumber = intval(substr($lastTransaction->invoice_id, -4));
            $nextNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '0001';
        }
        
        return "INV-{$date}-{$nextNumber}";
    }

    /**
     * Standarisasi penamaan metode pembayaran (Cash, Transfer, QRIS)
     */
    public static function normalizePaymentMethod(?string $method): string
    {
        $m = trim((string) $method);
        if (in_array(strtolower($m), ['tunai', 'cash', 'tunai / cash'])) {
            return 'Cash';
        }
        if (in_array(strtolower($m), ['transfer', 'transfer bank', 'bank'])) {
            return 'Transfer';
        }
        if (in_array(strtolower($m), ['qris', 'qris / e-wallet', 'e-wallet'])) {
            return 'QRIS';
        }
        return $m ?: 'Cash';
    }

    /**
     * Apakah transaksi berasal dari Booking atau memiliki pembayaran bertahap (DP + Pelunasan)
     */
    public function hasSplitPayment(): bool
    {
        return str_starts_with((string) $this->invoice_id, 'INV-BK-')
            || !empty($this->final_payment_method)
            || ((float) $this->down_payment > 0 && $this->status === 'paid');
    }

    /**
     * Rincian nominal per metode pembayaran (memisahkan nominal + metode DP/Booking dan Sisa/Pelunasan)
     * Return: ['Cash' => float, 'Transfer' => float, 'QRIS' => float]
     */
    public function getPaymentBreakdown(): array
    {
        $breakdown = ['Cash' => 0.0, 'Transfer' => 0.0, 'QRIS' => 0.0];
        if ($this->status === 'cancelled') {
            return $breakdown;
        }

        $dpMethod = self::normalizePaymentMethod($this->payment_method);
        $finalMethod = self::normalizePaymentMethod($this->final_payment_method ?: $this->payment_method);

        if (!isset($breakdown[$dpMethod])) {
            $breakdown[$dpMethod] = 0.0;
        }
        if (!isset($breakdown[$finalMethod])) {
            $breakdown[$finalMethod] = 0.0;
        }

        if ($this->status === 'pending') {
            $breakdown[$dpMethod] += (float) $this->down_payment;
            return $breakdown;
        }

        // Status === 'paid'
        $dpAmount = (float) ($this->down_payment ?? 0);
        $totalAmount = (float) ($this->total_amount ?? 0);

        if ($dpAmount > 0 && $dpAmount < $totalAmount) {
            $sisaAmount = $totalAmount - $dpAmount;
            $breakdown[$dpMethod] += $dpAmount;
            $breakdown[$finalMethod] += $sisaAmount;
        } elseif ($dpAmount <= 0 && !empty($this->final_payment_method)) {
            $breakdown[$finalMethod] += $totalAmount;
        } else {
            $breakdown[$dpMethod] += $totalAmount;
        }

        return $breakdown;
    }

    /**
     * Hitung Margin / Laba Bersih dari selisih harga jual (price_at_transaction) dikurangi harga beli (buy_price)
     * Termasuk item stok paket yang harganya Rp 0 (Included in Price) tetap dikurangi buy_price produk fisiknya.
     */
    public function getCalculatedMarginAttribute(): float
    {
        if ($this->status === 'cancelled') {
            return 0.0;
        }

        if ($this->relationLoaded('items')) {
            $totalMargin = 0.0;
            foreach ($this->items as $item) {
                $buyPrice = $item->product ? (float) ($item->product->buy_price ?? 0) : 0.0;
                $sellPrice = (float) ($item->price_at_transaction ?? 0);
                $qty = (int) ($item->quantity ?? 1);
                $totalMargin += ($sellPrice - $buyPrice) * $qty;
            }
            return $totalMargin;
        }

        return (float) ($this->attributes['margin'] ?? 0);
    }
}
