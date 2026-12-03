<!DOCTYPE html>
<html>
<head>
    <title>Struk #{{ $transaction->invoice_id }}</title>
    <style>
        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 14px;
            width: 58mm;
            margin: 0;
            padding: 8px;
            background: white;
            line-height: 1.4;
        }
        
        strong {
            font-size: 15px;
        }
        
        .text-center strong {
            font-size: 16px;
        }
        
        .text-right strong {
            font-size: 15px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .line { border-bottom: 1px dashed #000; margin: 5px 0; }
        
        /* Sembunyikan elemen lain saat print */
        @media print {
            .no-print { display: none; }
            @page { margin: 0; }
            body { margin: 0; padding: 5px; }
        }
    </style>
</head>
<body>
    <div class="text-center">
        <strong>DTHREE STUDIO</strong><br>
        Jl. Rajawali Km. 3.5<br>
        Telp: 0852-5205-9520
    </div>
    
    <div class="line"></div>
    
    <div>
        No: {{ $transaction->invoice_id }}<br>
        Kasir: {{ $transaction->user->name ?? 'Kasir' }}<br>
        Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}<br>
        Plg: {{ $transaction->customer_name ?? 'Umum' }} ({{ ucfirst($transaction->customer_type ?? 'Retail') }})
    </div>

    <div class="line"></div>

    <table style="width: 100%">
        @foreach($transaction->items as $item)
        @php
            $itemPrice = (float) ($item->price_at_transaction ?? $item->price ?? 0);
            $itemSubtotal = (float) ($item->subtotal ?? 0);
            $isIncludedItem = ($itemPrice == 0 && $itemSubtotal == 0);
            $productName = $item->product_name ?? ($item->product?->name ?? 'Booking Studio');
            $typeColor = $item->product?->type_color ?? null;
        @endphp
        <tr>
            <td colspan="2">
                {{ $productName }}{{ ($typeColor && trim((string)$typeColor) !== '') ? ' - ' . $typeColor : '' }}
            </td>
        </tr>
        <tr>
            <td>{{ $item->quantity }} x {{ number_format($itemPrice, 0, ',', '.') }}</td>
            <td class="text-right">
                @if($isIncludedItem)
                    0 (Included)
                @else
                    {{ number_format($itemSubtotal, 0, ',', '.') }}
                @endif
            </td>
        </tr>
        @endforeach
    </table>

    <div class="line"></div>

    <div class="text-right">
        @php
            // DP hanya dicetak jika uangnya benar-benar diterima (DP 0 = bayar nanti)
            $dpAmtReceipt = (float)($transaction->down_payment ?? 0);
            $hasDpReceipt = $dpAmtReceipt > 0;
            $sisaAmtReceipt = max(0, (float)($transaction->total_amount ?? 0) - $dpAmtReceipt);
            $dpMethodReceipt = $transaction->payment_method ?: 'Cash';
            $finalMethodReceipt = $transaction->getEffectiveSettlementMethod();
        @endphp
        @if($transaction->status == 'pending')
            <strong>Total Tagihan: Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</strong><br>
            @if($hasDpReceipt)
                <strong>DP ({{ $dpMethodReceipt }}): Rp {{ number_format($dpAmtReceipt, 0, ',', '.') }}</strong><br>
            @else
                <strong>DP: Rp 0 (Belum ada pembayaran)</strong><br>
            @endif
            <strong>Sisa: Rp {{ number_format($transaction->remaining_amount ?? $sisaAmtReceipt, 0, ',', '.') }}</strong><br>
            <strong>Status: PENDING</strong><br>
        @elseif($hasDpReceipt)
            <strong>Total: Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</strong><br>
            <strong>DP ({{ $dpMethodReceipt }}): Rp {{ number_format($dpAmtReceipt, 0, ',', '.') }}</strong><br>
            @if($sisaAmtReceipt > 0)
            <strong>Sisa/Pelunasan ({{ $finalMethodReceipt }}): Rp {{ number_format($sisaAmtReceipt, 0, ',', '.') }}</strong><br>
            @endif
            <strong>Status: LUNAS</strong><br>
        @else
            <strong>Total: Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</strong><br>
            <strong>Status: LUNAS</strong><br>
            {{-- Tanpa DP: tampilkan metode pelunasan yang benar-benar dipakai --}}
            Metode: {{ $finalMethodReceipt }}
        @endif
    </div>

    <br><br>
    <button class="no-print" onclick="window.print()">Cetak Struk</button>
</body>
</html>
