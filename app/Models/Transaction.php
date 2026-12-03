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
     * Apakah transaksi memiliki pembayaran bertahap (DP + Pelunasan)
     */
    public function hasSplitPayment(): bool
    {
        return $this->hasDownPaymentPaid() || !empty($this->final_payment_method);
    }

    /**
     * Apakah ada uang muka (DP) yang BENAR-BENAR diterima.
     *
     * Catatan penting: DP = 0 (bayar nanti) bukan pembayaran, sehingga tidak boleh
     * dibukukan ke metode pembayaran apa pun. Metode pembayaran baru dicatat pada
     * saat pelunasan (final_payment_method).
     */
    public function hasDownPaymentPaid(): bool
    {
        return (float) ($this->down_payment ?? 0) > 0;
    }

    /**
     * Metode pembayaran pelunasan yang tercatat. Null jika belum pernah dilunasi.
     */
    public function getSettlementMethod(): ?string
    {
        $method = trim((string) ($this->final_payment_method ?? ''));

        return $method !== '' ? self::normalizePaymentMethod($method) : null;
    }

    /**
     * Metode pembayaran yang benar-benar dipakai untuk melunasi tagihan.
     * Jika metode pelunasan belum tercatat (transaksi lunas langsung / data lama),
     * gunakan metode pembayaran utama.
     */
    public function getEffectiveSettlementMethod(): string
    {
        return $this->getSettlementMethod() ?: self::normalizePaymentMethod($this->payment_method);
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
        $settlementMethod = $this->getEffectiveSettlementMethod();

        if (!isset($breakdown[$dpMethod])) {
            $breakdown[$dpMethod] = 0.0;
        }
        if (!isset($breakdown[$settlementMethod])) {
            $breakdown[$settlementMethod] = 0.0;
        }

        $dpAmount = (float) ($this->down_payment ?? 0);
        $totalAmount = (float) ($this->total_amount ?? 0);

        if ($this->status === 'pending') {
            // Hanya DP yang benar-benar diterima yang masuk pembukuan (DP 0 = belum ada uang masuk)
            if ($dpAmount > 0) {
                $breakdown[$dpMethod] += $dpAmount;
            }
            return $breakdown;
        }

        // Status === 'paid'
        if ($dpAmount > 0 && $dpAmount < $totalAmount) {
            // DP dibayar dengan satu metode, sisa dilunasi dengan metode lain
            $breakdown[$dpMethod] += $dpAmount;
            $breakdown[$settlementMethod] += $totalAmount - $dpAmount;
        } elseif ($dpAmount > 0) {
            // DP menutup seluruh tagihan (lunas sejak awal)
            $breakdown[$dpMethod] += $totalAmount;
        } else {
            // Tanpa DP (bayar nanti): seluruh uang masuk lewat metode pelunasan
            $breakdown[$settlementMethod] += $totalAmount;
        }

        return $breakdown;
    }

    /**
     * Hitung Margin / Laba Bersih dari selisih harga jual (price_at_transaction) dikurangi harga beli (buy_price)
     * Termasuk item stok paket yang harganya Rp 0 (Included in Price) tetap dikurangi buy_price produk fisiknya.
     */
    public function getCalculatedMarginAttribute(): float
    {
        if ($this->status === 'cancelled' || ($this->status === 'pending' && (float) ($this->down_payment ?? 0) <= 0)) {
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
