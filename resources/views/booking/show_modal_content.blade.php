<div class="space-y-6 text-base">
    <!-- Header Rincian: Kode Booking & Status -->
    <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700 pb-4">
        <div>
            <h3 class="text-2xl font-extrabold text-gray-900 dark:text-white mb-1">{{ $booking->booking_code }}</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 m-0">
                <i class="far fa-clock mr-1.5 text-blue-500"></i> {{ $booking->booking_date->format('l, d F Y - H:i') }} WIB
            </p>
        </div>
        <div>
            @php
                $statusBadgeClass = [
                    'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
                    'confirmed' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
                    'completed' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                    'done' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                    'cancelled' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                ][$booking->status] ?? 'bg-gray-100 text-gray-800';
            @endphp
            <span class="px-4 py-1.5 rounded-full text-sm font-bold uppercase tracking-wide {{ $statusBadgeClass }}">
                {{ $booking->status_label ?? strtoupper($booking->status) }}
            </span>
        </div>
    </div>

    <!-- Informasi Utama (Grid Minimalis) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- Pelanggan -->
        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-700/40 border border-gray-200 dark:border-gray-700">
            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider block mb-1">Pelanggan</span>
            <div class="font-extrabold text-gray-900 dark:text-white text-lg">{{ $booking->customer_name }}</div>
            <div class="text-sm text-gray-600 dark:text-gray-300 mt-1 font-medium">
                <i class="fas fa-phone-alt text-xs mr-1 text-green-500"></i> {{ $booking->customer_phone ?: '-' }}
            </div>
        </div>

        <!-- Layanan -->
        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-700/40 border border-gray-200 dark:border-gray-700">
            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider block mb-1">Layanan Studio</span>
            <div class="font-extrabold text-gray-900 dark:text-white text-lg">{{ $booking->studio_category_label }}</div>
            <div class="text-sm text-gray-600 dark:text-gray-300 mt-1 font-medium">
                {{ $booking->package_type }} • {{ $booking->number_of_people }} orang
            </div>
        </div>
    </div>

    <!-- Ringkasan Biaya & Pembayaran -->
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm">
        <div class="bg-gray-100 dark:bg-gray-700/70 px-5 py-3 font-bold text-sm text-gray-800 dark:text-gray-200 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">
            Rincian Pembayaran
        </div>
        <div class="p-5 space-y-3 bg-white dark:bg-gray-800">
            <div class="flex justify-between text-gray-600 dark:text-gray-400 text-sm">
                <span>Harga Paket ({{ $booking->package_type }}):</span>
                <span class="font-semibold text-gray-900 dark:text-white">Rp {{ number_format($booking->base_package_price ?: ($booking->total_amount - $booking->additional_charge), 0, ',', '.') }}</span>
            </div>

            @if($booking->relationLoaded('addonDetails') && $booking->addonDetails->count() > 0)
                @foreach($booking->addonDetails as $addonDetail)
                    <div class="flex justify-between text-purple-600 dark:text-purple-400 text-sm">
                        <span>+ Add-on: {{ $addonDetail->name }} ({{ $addonDetail->quantity }}x @ Rp {{ number_format($addonDetail->price, 0, ',', '.') }}):</span>
                        <span class="font-semibold">Rp {{ number_format($addonDetail->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            @elseif($booking->additional_charge > 0)
                <div class="flex justify-between text-orange-600 dark:text-orange-400 text-sm">
                    <span>+ Biaya Tambahan / Add-on:</span>
                    <span class="font-semibold">Rp {{ number_format($booking->additional_charge, 0, ',', '.') }}</span>
                </div>
            @endif

            <div class="flex justify-between text-gray-700 dark:text-gray-300 text-base pt-2 border-t border-dashed border-gray-200 dark:border-gray-700">
                <span>Total Biaya:</span>
                <span class="font-bold text-gray-900 dark:text-white">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</span>
            </div>
            
            <div class="flex justify-between text-green-600 dark:text-green-400 text-base">
                <span>Uang Muka / DP ({{ $booking->payment_method_label ?? $booking->payment_method }}):</span>
                <span class="font-bold">Rp {{ number_format($booking->down_payment, 0, ',', '.') }}</span>
            </div>
            
            <div class="flex justify-between text-red-600 dark:text-red-400 text-lg pt-3 border-t border-gray-200 dark:border-gray-700 font-extrabold">
                <span>Sisa Tagihan:</span>
                <span class="text-xl">Rp {{ number_format(in_array($booking->status, ['completed', 'done']) ? 0 : ($booking->remaining_amount ?? ($booking->total_amount - $booking->down_payment)), 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- Catatan Tambahan (Teks Diperbesar) -->
    @if($booking->notes)
    <div class="p-5 rounded-2xl bg-amber-50 dark:bg-amber-950 border-2 border-amber-200 dark:border-amber-700 shadow-sm">
        <span class="font-black text-amber-800 dark:text-amber-300 text-sm uppercase tracking-wider block mb-2">
            <i class="fas fa-sticky-note mr-2 text-amber-600 dark:text-amber-400"></i> Catatan Khusus:
        </span>
        <p class="text-amber-950 dark:text-amber-100 text-base lg:text-lg font-semibold leading-relaxed m-0 whitespace-pre-line">
            {{ $booking->notes }}
        </p>
    </div>
    @endif
</div>
