<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $transaction->invoice_id }} - DThree Studio</title>
    <link rel="stylesheet" href="{{ asset('fontawesome/css/all.min.css') }}">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 20px;
            background: #e5e7eb;
            color: #000000;
            line-height: 1.45;
        }

        /* Action Toolbar (tidak ikut tercetak / masuk PDF) */
        .toolbar {
            max-width: 720px;
            margin: 0 auto 16px auto;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 12px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .toolbar-title {
            font-size: 13px;
            font-weight: 700;
            color: #111827;
        }
        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border: 1px solid #111827;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            background: #ffffff;
            color: #111827;
            text-decoration: none;
            transition: opacity 0.15s;
        }
        .btn:hover {
            opacity: 0.85;
        }
        .btn:disabled {
            opacity: 0.55;
            cursor: wait;
        }
        .btn-dark {
            background: #111827;
            color: #ffffff;
            border-color: #111827;
        }
        .btn-wa {
            background: #16a34a;
            color: #ffffff;
            border-color: #16a34a;
        }
        .btn-copy {
            background: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
        }
        .wa-helper {
            max-width: 720px;
            margin: 0 auto 14px auto;
            background: #f0fdf4;
            border: 1px solid #86efac;
            color: #14532d;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 12.5px;
            display: none;
        }
        /* Banner khusus fitur "Salin Gambar & Kirim" */
        .wa-helper-copy {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1e3a8a;
            margin-bottom: 10px;
        }
        .wa-helper-copy.is-warning {
            background: #fffbeb;
            border-color: #fcd34d;
            color: #92400e;
        }
        .wa-helper-copy code {
            background: rgba(0, 0, 0, 0.06);
            padding: 1px 5px;
            border-radius: 4px;
        }
        .wa-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 16px;
        }
        .wa-modal-backdrop.open {
            display: flex;
        }
        .wa-modal {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            max-width: 420px;
            width: 100%;
            padding: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        .wa-modal h4 {
            margin: 0 0 6px 0;
            font-size: 16px;
            color: #111827;
        }
        .wa-modal p {
            margin: 0 0 12px 0;
            font-size: 12.5px;
            color: #4b5563;
        }
        .wa-modal input {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #9ca3af;
            border-radius: 6px;
            font-size: 14px;
            margin-bottom: 12px;
        }
        .wa-modal-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .wa-modal-actions .btn {
            justify-content: center;
            width: 100%;
        }

        /* Kertas Invoice Hitam Putih */
        .invoice-paper {
            max-width: 720px;
            margin: 0 auto;
            background: #ffffff;
            color: #000000;
            padding: 40px 44px;
            border: 1px solid #000000;
            position: relative;
            overflow: hidden;
        }

        /* Watermark Background */
        .watermark-layer {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
            user-select: none;
        }
        .watermark-text {
            transform: rotate(-30deg);
            text-align: center;
            color: rgba(0, 0, 0, 0.055);
            font-weight: 900;
            letter-spacing: 6px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .watermark-brand {
            font-size: 56px;
            line-height: 1.1;
        }
        .watermark-status {
            font-size: 32px;
            margin-top: 8px;
            letter-spacing: 10px;
            border: 3px solid rgba(0, 0, 0, 0.055);
            display: inline-block;
            padding: 4px 18px;
        }

        .invoice-content {
            position: relative;
            z-index: 1;
        }

        /* Header */
        .inv-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #000000;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .brand-title {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 1px;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }
        .brand-sub {
            font-size: 12px;
            color: #333333;
            margin: 0;
        }
        .inv-badge-wrap {
            text-align: right;
        }
        .inv-label {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 2px;
            margin: 0 0 4px 0;
        }
        .inv-status-box {
            display: inline-block;
            border: 1.5px solid #000000;
            padding: 2px 10px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* Meta Info */
        .inv-meta {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 22px;
            font-size: 12.5px;
        }
        .meta-col {
            flex: 1;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .meta-label {
            width: 110px;
            color: #444444;
        }
        .meta-val {
            font-weight: 600;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 12.5px;
        }
        .items-table th {
            border-top: 1.5px solid #000000;
            border-bottom: 1.5px solid #000000;
            padding: 8px 6px;
            text-align: left;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        .items-table td {
            border-bottom: 1px solid #d1d5db;
            padding: 8px 6px;
            vertical-align: top;
        }
        .text-right {
            text-align: right !important;
        }
        .text-center {
            text-align: center !important;
        }

        /* Bottom Section: QR + Summary */
        .inv-bottom {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 24px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1.5px solid #000000;
        }
        .qr-box {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        #qrcode {
            padding: 4px;
            background: #ffffff;
            border: 1px solid #000000;
            display: inline-block;
        }
        #qrcode img, #qrcode canvas {
            display: block;
        }
        .qr-caption {
            font-size: 10.5px;
            color: #333333;
            line-height: 1.4;
        }
        .qr-caption strong {
            display: block;
            font-size: 11px;
            color: #000000;
            margin-bottom: 2px;
        }

        .summary-table {
            min-width: 260px;
            border-collapse: collapse;
            font-size: 13px;
        }
        .summary-table td {
            padding: 3px 0;
        }
        .summary-table .sum-total td {
            border-top: 1.5px solid #000000;
            padding-top: 6px;
            margin-top: 4px;
            font-size: 15px;
            font-weight: 800;
        }

        .inv-footer {
            margin-top: 28px;
            padding-top: 12px;
            border-top: 1px dashed #9ca3af;
            text-align: center;
            font-size: 11px;
            color: #444444;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .invoice-paper {
                border: none;
                padding: 20px;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    @php
        $statusText = match($transaction->status) {
            'paid' => 'LUNAS',
            'pending' => 'PENDING / DP',
            'cancelled' => 'DIBATALKAN',
            default => strtoupper((string) $transaction->status),
        };
        $hasDp = (float)($transaction->down_payment ?? 0) > 0; // DP 0 (bayar nanti) = belum ada pembayaran
        $dpAmt = (float)($transaction->down_payment ?? 0);
        $totalAmt = (float)($transaction->total_amount ?? 0);
        $sisaAmt = max(0, $totalAmt - $dpAmt);
        $dpMethod = $transaction->payment_method ?: 'Cash';
        // Metode pelunasan yang benar-benar dipakai (bukan metode DP/booking saat DP = 0)
        $finalMethod = $transaction->getEffectiveSettlementMethod();
        $customerName = $transaction->customer_name ?: 'Umum';
        $customerPhone = $transaction->customer_phone ?: '';
        $qrPayload = "Nama: {$customerName}\nInvoice: {$transaction->invoice_id}\nTanggal: " . $transaction->created_at->format('d/m/Y H:i:s');
    @endphp

    <div class="toolbar no-print">
        <div class="toolbar-title">
            <i class="fas fa-file-pdf"></i> Preview Invoice PDF &mdash; {{ $transaction->invoice_id }}
        </div>
        <div class="toolbar-actions">
            <button type="button" id="btnDownloadPdf" class="btn btn-dark" onclick="downloadInvoicePdf()">
                <i class="fas fa-download"></i> Download PDF
            </button>
            <button type="button" id="btnSendWa" class="btn btn-wa" onclick="sendInvoiceToWhatsApp()">
                <i class="fab fa-whatsapp"></i> Kirim PDF ke WhatsApp
            </button>
            <button type="button" id="btnCopyImage" class="btn btn-copy" onclick="copyInvoiceImageAndSend()" title="Salin gambar invoice ke clipboard lalu tempel (Ctrl+V) di chat WhatsApp">
                <i class="fas fa-copy"></i> Salin Gambar &amp; Kirim
            </button>
            <button type="button" class="btn" onclick="window.print()">
                <i class="fas fa-print"></i> Cetak
            </button>
            <button type="button" class="btn" onclick="window.close()">
                <i class="fas fa-times"></i> Tutup
            </button>
        </div>
    </div>

    <div id="waHelperBanner" class="wa-helper no-print">
        <i class="fas fa-check-circle"></i>
        <strong>File PDF berhasil dibuat &amp; diunduh</strong> (<code>Invoice-{{ $transaction->invoice_id }}.pdf</code>).
        Silakan langsung lampirkan / <em>drag &amp; drop</em> file PDF tersebut ke jendela chat WhatsApp pembeli yang baru saja terbuka.
    </div>

    <div id="waCopyHelperBanner" class="wa-helper wa-helper-copy no-print"></div>

    <!-- Modal Input Nomor WA Opsional (jika nomor HP belum diisi di kasir) -->
    <div id="waPhoneModal" class="wa-modal-backdrop no-print" onclick="if (event.target === this) closeWaPhoneModal();">
        <div class="wa-modal">
            <h4><i class="fab fa-whatsapp" style="color: #16a34a;"></i> Nomor WhatsApp Pembeli Kosong</h4>
            <p>Pelanggan ini tidak memiliki nomor HP di transaksi kasir. Masukkan nomor WhatsApp tujuan atau pilih kontak langsung di WhatsApp.</p>
            <input type="tel" id="waModalPhoneInput" placeholder="Contoh: 085212345678" autocomplete="off">
            <div class="wa-modal-actions">
                <button type="button" class="btn btn-wa" onclick="submitWaModalWithPhone()">
                    <i class="fab fa-whatsapp"></i> Download PDF &amp; Kirim ke Nomor Ini
                </button>
                <button type="button" class="btn btn-dark" onclick="submitWaModalPickContact()">
                    <i class="fas fa-address-book"></i> Download PDF &amp; Pilih Kontak di WhatsApp
                </button>
                <button type="button" class="btn btn-copy" onclick="submitWaModalCopyImage()">
                    <i class="fas fa-copy"></i> Salin Gambar &amp; Kirim
                </button>
                <button type="button" class="btn" onclick="closeWaPhoneModal()">
                    Batal
                </button>
            </div>
        </div>
    </div>

    <div id="invoicePaper" class="invoice-paper">
        <!-- Background Watermark -->
        <div class="watermark-layer" aria-hidden="true">
            <div class="watermark-text">
                <div class="watermark-brand">DTHREE STUDIO</div>
                <div class="watermark-status">{{ $statusText }}</div>
            </div>
        </div>

        <div class="invoice-content">
            <!-- Header -->
            <div class="inv-header">
                <div>
                    <h1 class="brand-title">DTHREE STUDIO</h1>
                    <p class="brand-sub">Jl. Rajawali Km. 3.5</p>
                    <p class="brand-sub">Telp / WA: 0852-5205-9520</p>
                </div>
                <div class="inv-badge-wrap">
                    <div class="inv-label">INVOICE</div>
                    <div class="inv-status-box">{{ $statusText }}</div>
                </div>
            </div>

            <!-- Info Transaksi & Pelanggan -->
            <div class="inv-meta">
                <div class="meta-col">
                    <table class="meta-table">
                        <tr>
                            <td class="meta-label">No. Invoice</td>
                            <td class="meta-val">: {{ $transaction->invoice_id }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Tanggal &amp; Waktu</td>
                            <td class="meta-val">: {{ $transaction->created_at->format('d/m/Y H:i:s') }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Kasir</td>
                            <td class="meta-val">: {{ $transaction->user->name ?? 'Kasir' }}</td>
                        </tr>
                    </table>
                </div>
                <div class="meta-col">
                    <table class="meta-table">
                        <tr>
                            <td class="meta-label">Pelanggan</td>
                            <td class="meta-val">: {{ $customerName }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Tipe</td>
                            <td class="meta-val">: {{ ucfirst($transaction->customer_type ?? 'umum') }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">No. HP / WA</td>
                            <td class="meta-val">: {{ $customerPhone !== '' ? $customerPhone : '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Tabel Item -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 34px;" class="text-center">No</th>
                        <th>Deskripsi Item / Layanan</th>
                        <th style="width: 60px;" class="text-center">Qty</th>
                        <th style="width: 120px;" class="text-right">Harga</th>
                        <th style="width: 130px;" class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transaction->items as $idx => $item)
                        @php
                            $itemPrice = (float) ($item->price_at_transaction ?? $item->price ?? 0);
                            $itemSubtotal = (float) ($item->subtotal ?? 0);
                            $isIncluded = ($itemPrice == 0 && $itemSubtotal == 0);
                            $productName = $item->product_name ?? ($item->product?->name ?? 'Booking Studio');
                            $typeColor = $item->product?->type_color ?? null;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>
                                {{ $productName }}@if($typeColor && trim((string)$typeColor) !== '') - {{ $typeColor }}@endif
                            </td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-right">Rp {{ number_format($itemPrice, 0, ',', '.') }}</td>
                            <td class="text-right">
                                @if($isIncluded)
                                    Rp 0 (Included)
                                @else
                                    Rp {{ number_format($itemSubtotal, 0, ',', '.') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Bottom: QR Code (Hitam Putih) & Total -->
            <div class="inv-bottom">
                <div class="qr-box">
                    <div id="qrcode"></div>
                </div>

                <table class="summary-table">
                    @if($transaction->status === 'pending')
                        <tr>
                            <td>Total Tagihan</td>
                            <td class="text-right"><strong>Rp {{ number_format($totalAmt, 0, ',', '.') }}</strong></td>
                        </tr>
                        @if($dpAmt > 0)
                            <tr>
                                <td>DP ({{ $dpMethod }})</td>
                                <td class="text-right">Rp {{ number_format($dpAmt, 0, ',', '.') }}</td>
                            </tr>
                        @else
                            <tr>
                                <td>DP</td>
                                <td class="text-right">Rp 0</td>
                            </tr>
                        @endif
                        <tr class="sum-total">
                            <td>Sisa Tagihan</td>
                            <td class="text-right">Rp {{ number_format($transaction->remaining_amount ?? $sisaAmt, 0, ',', '.') }}</td>
                        </tr>
                    @elseif($hasDp)
                        @if($dpAmt > 0)
                            <tr>
                                <td>DP ({{ $dpMethod }})</td>
                                <td class="text-right">Rp {{ number_format($dpAmt, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if($sisaAmt > 0)
                            <tr>
                                <td>Pelunasan ({{ $finalMethod }})</td>
                                <td class="text-right">Rp {{ number_format($sisaAmt, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr class="sum-total">
                            <td>Total Dibayar</td>
                            <td class="text-right">Rp {{ number_format($totalAmt, 0, ',', '.') }}</td>
                        </tr>
                    @else
                        <tr>
                            <td>Metode Pembayaran</td>
                            {{-- Tanpa DP: seluruh pembayaran masuk lewat metode pelunasan --}}
                            <td class="text-right">{{ $finalMethod }}</td>
                        </tr>
                        <tr class="sum-total">
                            <td>Total</td>
                            <td class="text-right">Rp {{ number_format($totalAmt, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                </table>
            </div>

            <div class="inv-footer">
                <strong>TERIMA KASIH ATAS KEPERCAYAAN ANDA</strong><br>
                Invoice ini sah dan diterbitkan secara elektronik oleh sistem DThree Studio.
            </div>
        </div>
    </div>

    <script src="{{ asset('js/qrcode.min.js') }}"></script>
    <script src="{{ asset('js/html2canvas.min.js') }}"></script>
    <script src="{{ asset('js/jspdf.umd.min.js') }}"></script>
    <script>
        @php
            $invoiceTotalFormatted = 'Rp ' . number_format($totalAmt, 0, ',', '.');
            $invoiceDateFormatted = $transaction->created_at->format('d/m/Y H:i');
        @endphp
        const invoiceCode = {!! json_encode($transaction->invoice_id) !!};
        const customerName = {!! json_encode($customerName) !!};
        const rawCustomerPhone = {!! json_encode($customerPhone) !!};
        const invoiceStatus = {!! json_encode($statusText) !!};
        const invoiceTotalFormatted = {!! json_encode($invoiceTotalFormatted) !!};
        const invoiceDateFormatted = {!! json_encode($invoiceDateFormatted) !!};
        const qrText = {!! json_encode($qrPayload) !!};

        // Render QR Code hitam putih saat halaman siap
        document.addEventListener('DOMContentLoaded', function () {
            const qrContainer = document.getElementById('qrcode');
            if (qrContainer && typeof QRCode !== 'undefined') {
                new QRCode(qrContainer, {
                    text: qrText,
                    width: 92,
                    height: 92,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        });

        async function buildPdfDocument() {
            const paper = document.getElementById('invoicePaper');
            const canvas = await html2canvas(paper, {
                scale: 1.5,
                backgroundColor: '#ffffff',
                useCORS: true,
                logging: false
            });

            const imgData = canvas.toDataURL('image/jpeg', 0.82);
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4',
                compress: true
            });

            const pageWidth = pdf.internal.pageSize.getWidth();
            const margin = 10;
            const usableWidth = pageWidth - (margin * 2);
            const imgHeight = (canvas.height * usableWidth) / canvas.width;

            pdf.addImage(imgData, 'JPEG', margin, margin, usableWidth, imgHeight, undefined, 'FAST');
            return pdf;
        }

        async function downloadInvoicePdf() {
            const btn = document.getElementById('btnDownloadPdf');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membuat PDF...';

            try {
                const pdf = await buildPdfDocument();
                pdf.save(`Invoice-${invoiceCode}.pdf`);
            } catch (err) {
                console.error(err);
                alert('Gagal membuat PDF. Silakan gunakan tombol Cetak -> Save as PDF.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        function normalizeWaPhone(phone) {
            let digits = String(phone || '').replace(/\D/g, '');
            if (!digits) return '';
            if (digits.startsWith('0')) {
                digits = '62' + digits.slice(1);
            } else if (digits.startsWith('8')) {
                digits = '62' + digits;
            }
            return digits;
        }

        function openWaPhoneModal() {
            const modal = document.getElementById('waPhoneModal');
            const input = document.getElementById('waModalPhoneInput');
            if (modal) modal.classList.add('open');
            if (input) {
                input.value = '';
                setTimeout(() => input.focus(), 50);
            }
        }

        function closeWaPhoneModal() {
            const modal = document.getElementById('waPhoneModal');
            if (modal) modal.classList.remove('open');
        }

        function submitWaModalWithPhone() {
            const input = document.getElementById('waModalPhoneInput');
            const normalized = normalizeWaPhone(input ? input.value : '');
            if (!normalized || normalized.length < 9) {
                alert('Nomor WhatsApp tidak valid. Masukkan minimal 9 digit atau pilih "Pilih Kontak di WhatsApp".');
                return;
            }
            closeWaPhoneModal();
            sendInvoiceToWhatsApp(normalized);
        }

        function submitWaModalPickContact() {
            closeWaPhoneModal();
            sendInvoiceToWhatsApp('__PICK_IN_WA__');
        }

        // Susun teks pesan WhatsApp (dipakai oleh kirim PDF maupun salin gambar)
        function buildWaMessage() {
            return [
                `Halo *${customerName}*,`,
                `Berikut kami kirimkan Invoice transaksi Anda dari *DThree Studio*:`,
                ``,
                `• No. Invoice: *${invoiceCode}*`,
                `• Tanggal: ${invoiceDateFormatted}`,
                `• Total: *${invoiceTotalFormatted}*`,
                `• Status: *${invoiceStatus}*`,
                ``,
                `Terlampir file PDF invoice transaksi Anda. Terima kasih!`
            ].join('\n');
        }

        async function sendInvoiceToWhatsApp(overridePhone = null) {
            const btn = document.getElementById('btnSendWa');
            const origHtml = btn.innerHTML;
            const isMobileDevice = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '');

            let waPhone = overridePhone === '__PICK_IN_WA__'
                ? '__PICK_IN_WA__'
                : normalizeWaPhone(overridePhone || rawCustomerPhone);

            // Jika di Desktop dan nomor HP kosong/tidak tercatat, tampilkan opsi isi nomor atau pilih kontak langsung di WA
            if (!isMobileDevice && (!waPhone || (waPhone !== '__PICK_IN_WA__' && waPhone.length < 9))) {
                openWaPhoneModal();
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyiapkan PDF...';

            try {
                const pdf = await buildPdfDocument();
                const fileName = `Invoice-${invoiceCode}.pdf`;
                const pdfBlob = pdf.output('blob');
                const pdfFile = new File([pdfBlob], fileName, { type: 'application/pdf' });

                const message = buildWaMessage();

                // Gunakan Web Share API Level 2 HANYA pada perangkat mobile (Android / iOS),
                // karena menu Share bawaan Windows Desktop tidak mendukung target WhatsApp Desktop / copy file PDF
                if (isMobileDevice && navigator.canShare && navigator.canShare({ files: [pdfFile] })) {
                    try {
                        await navigator.share({
                            files: [pdfFile],
                            title: `Invoice ${invoiceCode}`,
                            text: message
                        });
                        return;
                    } catch (shareErr) {
                        if (shareErr && shareErr.name === 'AbortError') {
                            return;
                        }
                        // Lanjut ke fallback jika share sheet gagal
                    }
                }

                // Alur Desktop (Windows/Mac/Linux): Auto-download PDF + langsung buka chat WhatsApp
                pdf.save(fileName);
                const banner = document.getElementById('waHelperBanner');
                if (banner) banner.style.display = 'block';

                const waBase = (waPhone && waPhone !== '__PICK_IN_WA__')
                    ? `https://wa.me/${waPhone}`
                    : `https://wa.me/`;
                const waUrl = `${waBase}?text=${encodeURIComponent(message)}`;
                window.open(waUrl, '_blank');
            } catch (err) {
                console.error(err);
                alert('Gagal menyiapkan invoice untuk WhatsApp.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        /* ================= SALIN GAMBAR & KIRIM ================= */

        // Render kertas invoice menjadi gambar PNG (Promise<Blob>)
        function buildInvoiceImageBlob() {
            const paper = document.getElementById('invoicePaper');
            return html2canvas(paper, {
                scale: 2,
                backgroundColor: '#ffffff',
                useCORS: true,
                logging: false
            }).then(function (canvas) {
                return new Promise(function (resolve, reject) {
                    canvas.toBlob(function (blob) {
                        if (blob) {
                            resolve(blob);
                        } else {
                            reject(new Error('Gagal membuat gambar invoice.'));
                        }
                    }, 'image/png');
                });
            });
        }

        // Salin gambar ke clipboard. Menerima Promise<Blob> supaya "user activation" browser
        // tidak hilang selama proses render (html2canvas) berjalan.
        async function copyImageBlobToClipboard(blobPromise) {
            if (!window.isSecureContext || !navigator.clipboard || typeof window.ClipboardItem === 'undefined') {
                return false;
            }

            try {
                await navigator.clipboard.write([new ClipboardItem({ 'image/png': blobPromise })]);
                return true;
            } catch (err) {
                // Fallback untuk browser yang belum mendukung nilai Promise pada ClipboardItem
                try {
                    const blob = await blobPromise;
                    await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                    return true;
                } catch (fallbackErr) {
                    console.warn('Gambar tidak bisa disalin ke clipboard:', fallbackErr);
                    return false;
                }
            }
        }

        // Unduh gambar invoice sebagai cadangan bila clipboard diblokir browser
        function downloadInvoiceImage(blob) {
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `Invoice-${invoiceCode}.png`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(function () { URL.revokeObjectURL(url); }, 3000);
        }

        // Panduan setelah gambar disalin / diunduh
        function showCopyHelperBanner(copied) {
            const banner = document.getElementById('waCopyHelperBanner');
            if (!banner) return;

            banner.classList.remove('is-warning');

            if (copied) {
                banner.innerHTML = '<i class="fas fa-check-circle"></i> <strong>Gambar invoice sudah disalin ke clipboard.</strong> '
                    + 'Buka chat WhatsApp yang baru terbuka, klik kolom pesan, lalu tekan <em>Ctrl + V</em> (Windows) / '
                    + '<em>Cmd + V</em> (Mac) \u2014 atau tahan kolom pesan lalu pilih <em>Tempel/Paste</em> pada mobile/touchscreen.';
            } else {
                banner.classList.add('is-warning');
                banner.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <strong>Browser ini tidak mengizinkan salin gambar otomatis.</strong> '
                    + 'Gambar invoice sudah diunduh (<code>Invoice-' + invoiceCode + '.png</code>) \u2014 silakan lampirkan manual pada chat WhatsApp yang baru terbuka.';
            }

            banner.style.display = 'block';
        }

        // Tombol utama: salin gambar invoice lalu buka chat WhatsApp
        async function copyInvoiceImageAndSend(overridePhone = null) {
            const btn = document.getElementById('btnCopyImage');
            const origHtml = btn ? btn.innerHTML : '';
            const isMobileDevice = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '');

            let waPhone = overridePhone === '__PICK_IN_WA__'
                ? '__PICK_IN_WA__'
                : normalizeWaPhone(overridePhone || rawCustomerPhone);

            // Tanpa nomor HP di desktop -> tampilkan modal isi nomor / pilih kontak
            if (!isMobileDevice && (!waPhone || (waPhone !== '__PICK_IN_WA__' && waPhone.length < 9))) {
                openWaPhoneModal();
                return;
            }

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyalin gambar...';
            }

            try {
                const blobPromise = buildInvoiceImageBlob();
                const copied = await copyImageBlobToClipboard(blobPromise);
                const blob = await blobPromise;

                // Jika clipboard diblokir browser, unduh gambar agar tetap bisa dikirim manual
                if (!copied) {
                    downloadInvoiceImage(blob);
                }

                const message = buildWaMessage();
                const waBase = (waPhone && waPhone !== '__PICK_IN_WA__')
                    ? `https://wa.me/${waPhone}`
                    : `https://wa.me/`;
                window.open(`${waBase}?text=${encodeURIComponent(message)}`, '_blank');

                showCopyHelperBanner(copied);
            } catch (err) {
                console.error(err);
                alert('Gagal menyalin gambar invoice. Silakan gunakan tombol "Kirim PDF ke WhatsApp" atau cetak/screenshot manual.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            }
        }

        // Tombol "Salin Gambar & Kirim" pada modal Nomor WhatsApp Pembeli Kosong
        function submitWaModalCopyImage() {
            const input = document.getElementById('waModalPhoneInput');
            const raw = input ? String(input.value || '').trim() : '';
            const normalized = normalizeWaPhone(raw);

            // Nomor diisi tapi tidak valid -> minta perbaiki; kolom kosong -> pilih kontak langsung di WhatsApp
            if (raw !== '' && (!normalized || normalized.length < 9)) {
                alert('Nomor WhatsApp tidak valid. Masukkan minimal 9 digit, atau kosongkan kolom untuk memilih kontak langsung di WhatsApp.');
                return;
            }

            closeWaPhoneModal();
            copyInvoiceImageAndSend(normalized || '__PICK_IN_WA__');
        }
    </script>
</body>
</html>
