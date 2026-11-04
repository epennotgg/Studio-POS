<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Booking - {{ $booking->booking_code }}</title>
    <link rel="stylesheet" href="{{ asset('fontawesome/css/all.min.css') }}">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
        }
        .invoice-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 2px dashed #e2e8f0;
        }
        .header h1 {
            color: #1e293b;
            margin: 0 0 5px 0;
            font-size: 28px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .header p {
            color: #64748b;
            margin: 5px 0;
            font-size: 14px;
        }
        .booking-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 35px;
        }
        .info-box {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .info-box h3 {
            margin: 0 0 12px 0;
            color: #0f172a;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-box p {
            margin: 8px 0;
            color: #334155;
            font-size: 14px;
            display: flex;
            justify-content: space-between;
        }
        .info-box p strong {
            color: #475569;
        }
        .price-details {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .price-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 15px;
            color: #334155;
        }
        .price-row.total {
            font-weight: 800;
            font-size: 18px;
            border-bottom: none;
            color: #0f172a;
            border-top: 2px solid #cbd5e1;
            padding-top: 15px;
            margin-top: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            color: #64748b;
            font-size: 13px;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 12px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .status-pending { background: #fef3c7; color: #b45309; }
        .status-confirmed { background: #dbeafe; color: #1d4ed8; }
        .status-done, .status-completed { background: #dcfce7; color: #15803d; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        
        @media print {
            body { background: white; padding: 0; }
            .invoice-container { box-shadow: none; border: none; padding: 20px; }
            .no-print { display: none !important; }
        }

        .action-container {
            text-align: center;
            margin-bottom: 25px;
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-success { background: #10b981; color: white; box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.2); }
        .btn-success:hover { background: #059669; }
        .btn-secondary { background: #64748b; color: white; box-shadow: 0 4px 6px -1px rgba(100, 116, 139, 0.2); }
        .btn-secondary:hover { background: #475569; }

        .invoice-watermark-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 100;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            align-content: space-around;
            opacity: 0.04; 
            user-select: none;
        }

        .watermark-item {
            transform: rotate(-25deg);
            font-size: 18px;
            font-weight: 900;
            color: #000;
            margin: 30px;
            white-space: nowrap;
            text-transform: uppercase;
        }

        .header, .booking-info, .price-details, .footer {
            position: relative;
            z-index: 1;
        }
    </style>
    <script src="{{ asset('js/html2canvas.min.js') }}"></script>
</head>
<body>
    <div class="no-print action-container">
        <a href="{{ route('booking.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali ke Jadwal
        </a>
        <button onclick="copyInvoiceToClipboard()" class="btn btn-success">
            <i class="fas fa-camera"></i> Salin Invoice ke Clipboard
        </button>
    </div>

    @php
        $storeName = 'DTHREE STUDIO';
        $storeAddress = 'Jl. Rajawali Km. 3.5';
        $storePhone = '0852-5205-9520';
        $categoryName = $booking->studio_category_label ?? ($booking->category ? $booking->category->name : 'Studio Session');
        $packageName = $booking->package_type ?? ($booking->is_custom ? 'Custom Package' : ($booking->package ? $booking->package->name : 'Package'));
        $packagePrice = $booking->base_package_price > 0 ? $booking->base_package_price : ($booking->total_amount - $booking->additional_charge);
    @endphp

    <div class="invoice-container" id="capture-area">
        <div class="invoice-watermark-overlay">
            @for($i = 0; $i < 40; $i++)
                <div class="watermark-item">{{ $storeName }}</div>
            @endfor
        </div>
        <div class="header">
            <h1>{{ $storeName }}</h1>
            <p>{{ $storeAddress }} | Telp/WA: {{ $storePhone }}</p>
            <p style="margin-top:15px;">Kode Booking: <strong style="color: #1e293b; font-size: 16px;">{{ $booking->booking_code }}</strong></p>
            <p>Dicetak Pada: {{ now()->format('d M Y - H:i') }}</p>
        </div>

        <div class="booking-info">
            <div class="info-box">
                <h3><i class="fas fa-user text-blue-500 mr-2"></i> Info Pelanggan</h3>
                <p><strong>Nama</strong> <span>{{ $booking->customer_name }}</span></p>
                <p><strong>Kontak</strong> <span>{{ $booking->customer_phone ?: '-' }}</span></p>
            </div>
            
            <div class="info-box">
                <h3><i class="fas fa-calendar-check text-blue-500 mr-2"></i> Jadwal Reservasi</h3>
                <p><strong>Tanggal</strong> <span>{{ $booking->booking_date->format('d F Y') }}</span></p>
                <p><strong>Waktu</strong> <span>{{ $booking->booking_date->format('H:i') }} WIB</span></p>
                <p><strong>Jumlah Orang</strong> <span>{{ $booking->number_of_people }} orang</span></p>
            </div>
            
            <div class="info-box">
                <h3><i class="fas fa-info-circle text-blue-500 mr-2"></i> Rincian Status</h3>
                <p><strong>Status Terkini</strong> 
                    <span class="status-badge status-{{ $booking->status }}">
                        {{ strtoupper($booking->status_label ?? $booking->status) }}
                    </span>
                </p>
                <p><strong>Metode Bayar DP</strong> <span>{{ $booking->payment_method_label ?? $booking->payment_method }}</span></p>
            </div>
            
            <div class="info-box" style="background: #fcf8e3; border-left-color: #f6c23e;">
                <h3><i class="fas fa-sticky-note text-yellow-500 mr-2"></i> Catatan Khusus</h3>
                <div style="font-size: 13px; color: #5c5c5c; line-height: 1.5; margin-top: 8px;">
                    {{ $booking->notes ?: 'TIDAK ADA CATATAN TAMBAHAN' }}
                </div>
            </div>
        </div>

        <div class="price-details">
            <h3 style="margin-top:0; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 15px; color: #0f172a; text-transform: uppercase; font-size: 14px; letter-spacing: 1px;">
                <i class="fas fa-receipt mr-2 text-gray-400"></i> Rincian Tagihan
            </h3>
            
            <div class="price-row" style="background:#f8fafc; padding: 10px 15px; border-radius: 6px; margin-bottom: 10px;">
                <span style="font-weight: 600; color: #3b82f6;">Kategori: {{ $categoryName }}</span>
            </div>
            
            <div class="price-row">
                <span>Paket: {{ $packageName }}</span>
                <span>Rp {{ number_format($packagePrice, 0, ',', '.') }}</span>
            </div>

            @if($booking->relationLoaded('addonDetails') && $booking->addonDetails->count() > 0)
                @foreach($booking->addonDetails as $addonDetail)
                    <div class="price-row" style="color: #7c3aed;">
                        <span>+ Add-on: {{ $addonDetail->name }} ({{ $addonDetail->quantity }}x @ Rp {{ number_format($addonDetail->price, 0, ',', '.') }})</span>
                        <span>Rp {{ number_format($addonDetail->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            @elseif($booking->additional_charge > 0)
                <div class="price-row" style="color: #d97706;">
                    <span>+ Tambahan Orang ({{ $booking->number_of_people > 15 ? $booking->number_of_people - 15 : 1 }} orang)</span>
                    <span>Rp {{ number_format($booking->additional_charge, 0, ',', '.') }}</span>
                </div>
            @endif
            
            <div class="price-row" style="margin-top: 20px; border-top: 1px dashed #cbd5e1; padding-top: 15px;">
                <span style="color: #64748b;">Subtotal Keseluruhan:</span>
                <span style="font-weight: 600;">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</span>
            </div>
            
            <div class="price-row" style="color: #10b981; font-weight: 600;">
                <span>Telah Dibayar (Down Payment):</span>
                <span>- Rp {{ number_format($booking->down_payment, 0, ',', '.') }}</span>
            </div>
            
            <div class="price-row total">
                <span style="color: #ef4444;">SISA PEMBAYARAN:</span>
                <span style="color: #ef4444;">Rp {{ number_format($booking->remaining_amount ?: ($booking->total_amount - $booking->down_payment), 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="footer">
            <p style="font-weight: 600; color: #0f172a; font-size: 15px;">Terima kasih telah mempercayakan momen Anda bersama {{ $storeName }}!</p>
            <p>Tunjukkan invoice ini saat kedatangan sebagai bukti reservasi yang sah.</p>
        </div>
    </div>

    <script>
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                alert('Pencetakan diblokir. Harap gunakan tombol "Salin Invoice ke Clipboard" untuk mengirim via WhatsApp.');
            }
        });

        function downloadImage(canvas, filename) {
            const link = document.createElement('a');
            link.download = filename;
            link.href = canvas.toDataURL('image/png');
            link.click();
        }

        function copyInvoiceToClipboard() {
            const invoiceElement = document.getElementById('capture-area');
            const btn = document.querySelector('button[onclick="copyInvoiceToClipboard()"]');
            const originalHTML = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
            btn.disabled = true;
            btn.style.opacity = '0.7';

            html2canvas(invoiceElement, {
                scale: 2,
                backgroundColor: '#ffffff',
                logging: false,
                useCORS: true
            }).then(canvas => {
                canvas.toBlob(blob => {
                    if (navigator.clipboard && navigator.clipboard.write) {
                        const item = new ClipboardItem({ 'image/png': blob });
                        navigator.clipboard.write([item]).then(() => {
                            alert('✅ Invoice berhasil disalin ke clipboard! Siap untuk di-paste (Ctrl+V) di WhatsApp.');
                        }).catch(err => {
                            console.error('Gagal menyalin:', err);
                            downloadImage(canvas, 'Invoice-Booking-{{ $booking->booking_code }}.png');
                            alert('⚠️ Gagal menyalin otomatis. Gambar telah diunduh ke perangkat Anda.');
                        }).finally(() => {
                            resetButton(btn, originalHTML);
                        });
                    } else {
                        downloadImage(canvas, 'Invoice-Booking-{{ $booking->booking_code }}.png');
                        alert('⚠️ Browser membatasi fitur copy otomatis. Gambar telah diunduh manual.');
                        resetButton(btn, originalHTML);
                    }
                });
            }).catch(err => {
                console.error('Error rendering:', err);
                alert('❌ Terjadi kesalahan saat memproses gambar.');
                resetButton(btn, originalHTML);
            });
        }

        function resetButton(btn, originalHTML) {
            btn.innerHTML = originalHTML;
            btn.disabled = false;
            btn.style.opacity = '1';
        }
    </script>
</body>
</html>