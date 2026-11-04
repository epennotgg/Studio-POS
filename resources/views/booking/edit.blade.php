@extends('layouts.app')

@section('title', 'Edit Booking Studio')
@section('page-title', 'Form Edit Booking Studio')

@section('content')
<style>
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fadeIn { animation: fadeIn 0.3s ease-out; }
    
    .form-section-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: #1a202c;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 1.5rem;
    }
    
    .dark-mode .form-section-title {
        color: #f7fafc;
    }
    
    .summary-box {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border: 1px solid #e2e8f0;
    }
    
    .dark-mode .summary-box {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-color: #334155;
    }
    
    .total-amount-glam {
        color: #1e293b;
        font-weight: 900;
        text-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .dark-mode .total-amount-glam {
        color: #f8fafc;
    }
    
    .form-group label {
        font-weight: 600;
        font-size: 0.875rem;
        color: #4a5568;
        margin-bottom: 0.5rem;
        display: block;
    }
    
    .dark-mode .form-group label {
        color: #cbd5e0 !important;
    }
</style>

<div class="max-w-5xl mx-auto mb-10">
    <div class="flex items-center justify-between mb-6 px-2">
        <div>
            <h2 class="text-3xl font-extrabold text-gray-900 dark:text-gray-50 tracking-tight">Edit Reservasi</h2>
            <p class="text-gray-500 dark:text-gray-400 font-medium">Ubah rincian jadwal untuk kode booking: <span class="text-blue-600 dark:text-blue-400 font-bold">#{{ $booking->booking_code }}</span></p>
        </div>
        <div class="flex items-center gap-3">
            <span class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest flex items-center
                @if($booking->status == 'completed') bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300
                @elseif($booking->status == 'pending') bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-300
                @else bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 @endif shadow-sm border border-black/5">
                <i class="fas fa-circle mr-2 text-[8px]"></i> {{ strtoupper($booking->status_label) }}
            </span>
            <a href="{{ route('booking.index') }}" class="btn btn-secondary px-5 py-2.5 rounded-xl shadow-sm hover:shadow-md transition-all">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
        </div>
    </div>

    @if($booking->status === 'completed')
        <div class="card p-10 text-center rounded-3xl border-0 shadow-xl bg-white dark:bg-gray-800">
            <div class="w-20 h-20 bg-red-50 dark:bg-red-900/20 text-red-500 rounded-2xl flex items-center justify-center mx-auto mb-6 text-3xl">
                <i class="fas fa-lock"></i>
            </div>
            <h3 class="text-2xl font-black text-gray-800 dark:text-gray-100 mb-2">Booking Sudah Selesai</h3>
            <p class="text-gray-500 dark:text-gray-400 max-w-md mx-auto mb-8">Data reservasi yang sudah berstatus COMPLETED tidak dapat diubah lagi.</p>
            <a href="{{ route('booking.index') }}" class="btn btn-primary px-10 py-3 rounded-xl font-bold">Kunjungi Daftar Booking</a>
        </div>
    @else
    <div class="card shadow-2xl border-0 overflow-hidden rounded-3xl bg-white dark:bg-gray-800">
        <form action="{{ route('booking.update', $booking) }}" method="POST" id="bookingForm">
            @csrf
            @method('PUT')
            <div class="p-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
                    <!-- Column: Data & Service (Left) -->
                    <div class="lg:col-span-7 space-y-10">
                        <!-- 1. Data Pelanggan -->
                        <section>
                            <div class="form-section-title">
                                <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold">1</div>
                                <span>Informasi Pelanggan</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div class="form-group sm:col-span-2">
                                    <label class="required font-semibold">Nama Lengkap</label>
                                    <input type="text" name="customer_name" class="form-control w-full !rounded-xl !py-3 !px-4 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" value="{{ old('customer_name', $booking->customer_name) }}" required placeholder="Masukkan nama pelanggan">
                                </div>
                                <div class="form-group">
                                    <label class="required font-semibold">WhatsApp / Nomor HP</label>
                                    <input type="text" name="customer_phone" class="form-control w-full !rounded-xl !py-3 !px-4 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" value="{{ old('customer_phone', $booking->customer_phone) }}" required placeholder="08xxxx">
                                </div>
                                <div class="form-group">
                                    <label class="required font-semibold">Jadwal Sesi</label>
                                    <input type="datetime-local" name="booking_date" id="booking_date" class="form-control w-full !rounded-xl !py-3 !px-4 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" 
                                           value="{{ old('booking_date', $booking->booking_date ? $booking->booking_date->format('Y-m-d\TH:i') : '') }}" required>
                                    <small class="text-xs text-gray-500 dark:text-gray-400 mt-1 block">Tanggal & jam tidak boleh memilih sebelum waktu saat ini.</small>
                                </div>
                            </div>
                        </section>

                        <!-- 2. Layanan Studio -->
                        <section>
                            <div class="form-section-title">
                                <div class="w-10 h-10 rounded-xl bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400 flex items-center justify-center font-bold">2</div>
                                <span>Pilih Layanan Studio</span>
                            </div>
                            <div class="space-y-5">
                                <div class="form-group">
                                    <label class="required font-semibold">Kategori Studio</label>
                                    <select name="studio_category" id="studio_category" class="form-control w-full !rounded-xl !py-3 !px-4 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" required>
                                        <option value="">-- Pilih Kategori Studio --</option>
                                        <option value="family_graduation" {{ old('studio_category', $booking->studio_category) == 'family_graduation' ? 'selected' : '' }}>Family / Graduation</option>
                                        <option value="prewedding_indoor" {{ old('studio_category', $booking->studio_category) == 'prewedding_indoor' ? 'selected' : '' }}>Prewedding Indoor</option>
                                        <option value="studio_outdoor" {{ old('studio_category', $booking->studio_category) == 'studio_outdoor' ? 'selected' : '' }}>Studio Outdoor</option>
                                        <option value="sewa_event" {{ old('studio_category', $booking->studio_category) == 'sewa_event' ? 'selected' : '' }}>Sewa Event</option>
                                        <option value="custom" {{ old('studio_category', $booking->studio_category) == 'custom' ? 'selected' : '' }}>Custom</option>
                                    </select>
                                </div>

                                <div class="form-group" id="package_type_group">
                                    <label class="required font-semibold">Pilihan Paket Sesi</label>
                                    <select name="package_type" id="package_type" class="form-control w-full !rounded-xl !py-3 !px-4 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" required>
                                        <option value="">-- Pilih Kategori Terlebih Dahulu --</option>
                                    </select>
                                </div>

                                <div class="form-group hidden animate-fadeIn" id="custom_price_group">
                                    <label class="required font-semibold text-purple-600 dark:text-purple-400">Harga Paket Custom (Rp)</label>
                                    <div class="relative">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-gray-400">Rp</span>
                                        <input type="number" name="custom_price" id="custom_price" class="form-control w-full !rounded-xl !py-3 !pl-12 !pr-4 font-bold !text-purple-600 dark:bg-gray-700 dark:border-gray-600 dark:text-purple-300" 
                                               value="{{ old('custom_price', $booking->base_package_price) }}" min="0" placeholder="Masukkan harga kustom">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="required font-semibold">Jumlah Orang / Anggota</label>
                                    <input type="number" name="number_of_people" id="number_of_people" class="form-control w-full !rounded-xl !py-3 !px-4 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" 
                                           value="{{ old('number_of_people', $booking->number_of_people) }}" min="1" required>
                                    <div id="additional_charge_info" class="hidden text-xs text-orange-600 dark:text-orange-400 mt-1 font-semibold"></div>
                                </div>

                                <!-- Opsi Add-On (Tambah Pose, Tambah Orang, dll) -->
                                @if(isset($addons) && count($addons) > 0)
                                @php
                                    $existingAddons = $booking->addonDetails ? $booking->addonDetails->keyBy('addon_id') : collect();
                                    $existingAddonsByName = $booking->addonDetails ? $booking->addonDetails->keyBy('name') : collect();
                                @endphp
                                <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                                    <label class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2 mb-3">
                                        <i class="fas fa-puzzle-piece text-purple-500"></i> Opsi Tambahan / Add-On (Opsional)
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="addons_container">
                                        @foreach($addons as $addon)
                                        @php
                                            $matchedDetail = $existingAddons->get($addon->id) ?? $existingAddonsByName->get($addon->name);
                                            $isChecked = old("addons.{$addon->id}.selected", $matchedDetail ? true : false);
                                            $qtyVal = old("addons.{$addon->id}.quantity", $matchedDetail ? $matchedDetail->quantity : 1);
                                        @endphp
                                        <div class="p-3.5 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/40 flex flex-col justify-between gap-2.5 transition-all hover:border-purple-300 dark:hover:border-purple-700">
                                            <div class="flex items-start justify-between gap-2">
                                                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none !mb-0">
                                                    <input type="checkbox"
                                                           name="addons[{{ $addon->id }}][selected]"
                                                           value="1"
                                                           class="addon-checkbox w-4 h-4 rounded text-purple-600 focus:ring-purple-500"
                                                           data-addon-id="{{ $addon->id }}"
                                                           data-addon-price="{{ (float) $addon->price }}"
                                                           data-addon-slug="{{ $addon->slug ?? '' }}"
                                                           data-addon-name="{{ $addon->name }}"
                                                           {{ $isChecked ? 'checked' : '' }}>
                                                    <div>
                                                        <span class="font-bold text-sm text-gray-900 dark:text-white block leading-tight">{{ $addon->name }}</span>
                                                        <span class="text-xs font-semibold text-purple-600 dark:text-purple-400">
                                                            +Rp {{ number_format((float) $addon->price, 0, ',', '.') }} / {{ $addon->unit ?? 'item' }}
                                                        </span>
                                                    </div>
                                                </label>
                                            </div>
                                            <div class="flex items-center justify-between pt-2 border-t border-gray-200/60 dark:border-gray-700/60">
                                                <span class="text-xs text-gray-500 dark:text-gray-400 font-medium">Jumlah ({{ $addon->unit ?? 'item' }}):</span>
                                                <input type="number"
                                                       name="addons[{{ $addon->id }}][quantity]"
                                                       id="addon_qty_{{ $addon->id }}"
                                                       value="{{ $qtyVal }}"
                                                       min="1"
                                                       class="addon-qty form-control !w-20 !py-1 !px-2.5 !rounded-lg text-center font-bold text-sm dark:bg-gray-800 dark:border-gray-600 dark:text-white"
                                                       data-addon-id="{{ $addon->id }}">
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                            </div>
                        </section>
                    </div>

                    <!-- Column: Payment & Summary (Right) -->
                    <div class="lg:col-span-5 space-y-8">
                        <section class="summary-box p-6 rounded-3xl border shadow-inner">
                            <div class="form-section-title !mb-6">
                                <div class="w-10 h-10 rounded-xl bg-green-100 dark:bg-green-900/40 text-green-600 dark:text-green-400 flex items-center justify-center font-bold">3</div>
                                <span>Tagihan & Pembayaran</span>
                            </div>
                            
                            <div class="space-y-6">
                                <div class="bg-white/70 dark:bg-black/30 p-6 rounded-2xl border border-white dark:border-gray-700/50 backdrop-blur-sm text-center mb-6 shadow-sm">
                                    <span class="text-xs font-bold text-gray-400 uppercase tracking-widest block mb-1">Estimasi Total Biaya</span>
                                    <div class="total-amount-glam text-3xl lg:text-4xl" id="total_amount_display">
                                        Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                                    </div>
                                    <div class="mt-4 pt-4 border-t border-gray-200/50 dark:border-gray-700/50 flex justify-between items-center px-2">
                                        <span class="text-sm text-gray-500 font-medium">Sisa Tagihan:</span>
                                        <span id="remaining_amount_display" class="text-xl font-bold text-red-500">Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="required font-semibold">Uang Muka (DP) Rp</label>
                                    <div class="relative">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-gray-400">Rp</span>
                                        <input type="number" name="down_payment" id="down_payment" class="form-control w-full !rounded-xl !py-3 !pl-12 !pr-4 !text-blue-600 dark:!text-blue-400 font-black text-xl bg-white dark:bg-gray-800 dark:border-gray-700" 
                                               value="{{ old('down_payment', $booking->down_payment) }}" min="0" required>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2 px-1">Isi 0 jika pelanggan belum membayar DP.</p>
                                </div>

                                <div class="form-group">
                                    <label class="required font-semibold">Metode Pembayaran DP</label>
                                    <select name="payment_method" class="form-control w-full !rounded-xl !py-3 !px-4 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" required>
                                        <option value="Cash" {{ old('payment_method', $booking->payment_method) == 'Cash' ? 'selected' : '' }}>Tunai (Cash)</option>
                                        <option value="Transfer" {{ old('payment_method', $booking->payment_method) == 'Transfer' ? 'selected' : '' }}>Transfer Bank</option>
                                        <option value="QRIS" {{ old('payment_method', $booking->payment_method) == 'QRIS' ? 'selected' : '' }}>QRIS / E-Wallet</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="font-semibold">Catatan Khusus</label>
                                    <textarea name="notes" class="form-control w-full !rounded-xl !p-4 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" rows="3" placeholder="Contoh: Request background putih, properti khusus, dll.">{{ old('notes', $booking->notes) }}</textarea>
                                </div>
                            </div>
                        </section>

                        <div class="pt-2">
                            <button type="submit" class="w-full btn btn-primary !py-4 !rounded-2xl font-black text-lg shadow-xl hover:shadow-2xl hover:-translate-y-0.5 transition-all" id="btnSubmit">
                                Simpan Perubahan <i class="fas fa-save ml-2"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- 1. Enforce min date to client's local PC time ---
        const bookingDateInput = document.getElementById('booking_date');
        if (bookingDateInput) {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const minDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
            
            // Set min attribute to minDateTime or current booking's date if it's in the past
            const currentVal = bookingDateInput.value;
            if (currentVal && currentVal < minDateTime) {
                bookingDateInput.setAttribute('min', currentVal);
            } else {
                bookingDateInput.setAttribute('min', minDateTime);
            }
        }

        // --- 2. Dynamic Package Options & Price Calculation ---
        const packagesData = @json($packages);
        const packagesMeta = @json($packagesMeta ?? []);
        const extraPersonUnitPrice = {{ (float) ($extraPersonPrice ?? 50000) }};
        const categorySelect = document.getElementById('studio_category');
        const packageSelect = document.getElementById('package_type');
        const customPriceGroup = document.getElementById('custom_price_group');
        const customPriceInput = document.getElementById('custom_price');
        const numberOfPeopleInput = document.getElementById('number_of_people');
        const additionalChargeInfo = document.getElementById('additional_charge_info');
        const totalDisplay = document.getElementById('total_amount_display');
        const dpInput = document.getElementById('down_payment');
        const remainingDisplay = document.getElementById('remaining_amount_display');
        const form = document.getElementById('bookingForm');
        const addonCheckboxes = document.querySelectorAll('.addon-checkbox');
        const addonQtyInputs = document.querySelectorAll('.addon-qty');

        const currentPackageType = "{{ old('package_type', $booking->package_type) }}";

        function updatePackageOptions() {
            const cat = categorySelect.value;
            packageSelect.innerHTML = '';

            if (cat === 'custom') {
                packageSelect.parentElement.classList.add('hidden');
                packageSelect.required = false;
                customPriceGroup.classList.remove('hidden');
                customPriceInput.required = true;
                
                const opt = document.createElement('option');
                opt.value = 'Custom Price';
                opt.textContent = 'Custom Price';
                opt.selected = true;
                packageSelect.appendChild(opt);
            } else {
                packageSelect.parentElement.classList.remove('hidden');
                packageSelect.required = true;
                customPriceGroup.classList.add('hidden');
                customPriceInput.required = false;

                const defaultOpt = document.createElement('option');
                defaultOpt.value = '';
                defaultOpt.textContent = '-- Pilih Paket Sesi --';
                packageSelect.appendChild(defaultOpt);

                if (packagesData[cat]) {
                    let matchedAny = false;
                    packagesData[cat].forEach(pkg => {
                        const opt = document.createElement('option');
                        opt.value = pkg;
                        opt.textContent = pkg;
                        if (pkg === currentPackageType) {
                            opt.selected = true;
                            matchedAny = true;
                        }
                        packageSelect.appendChild(opt);
                    });
                    // Keep legacy package label selectable if price label changed
                    if (!matchedAny && currentPackageType && currentPackageType !== 'Custom Price') {
                        const legacyOpt = document.createElement('option');
                        legacyOpt.value = currentPackageType;
                        legacyOpt.textContent = currentPackageType;
                        legacyOpt.selected = true;
                        packageSelect.appendChild(legacyOpt);
                    }
                }
            }
            calculateTotal();
        }

        function calculateTotal() {
            const cat = categorySelect.value;
            const pkg = packageSelect.value;
            const numPeople = parseInt(numberOfPeopleInput.value) || 1;
            let total = 0;
            let infoMessages = [];

            additionalChargeInfo.classList.add('hidden');

            let pkgMeta = (packagesMeta[cat] && packagesMeta[cat][pkg]) ? packagesMeta[cat][pkg] : null;
            if (!pkgMeta && packagesMeta[cat] && pkg) {
                // Match by prefix e.g. "Paket 1"
                const keys = Object.keys(packagesMeta[cat]);
                for (const k of keys) {
                    const candidate = packagesMeta[cat][k];
                    if (candidate && candidate.name && pkg.startsWith(candidate.name)) {
                        pkgMeta = candidate;
                        break;
                    }
                }
            }

            if (cat === 'custom') {
                total = parseInt(customPriceInput.value) || 0;
            } else if (pkgMeta) {
                total = parseFloat(pkgMeta.price) || 0;
            }

            let explicitExtraPersonSelected = false;
            addonCheckboxes.forEach(cb => {
                if (cb.checked) {
                    const addonId = cb.getAttribute('data-addon-id');
                    const addonPrice = parseFloat(cb.getAttribute('data-addon-price')) || 0;
                    const addonName = cb.getAttribute('data-addon-name') || 'Add-on';
                    const addonSlug = cb.getAttribute('data-addon-slug') || '';
                    const qtyInput = document.getElementById('addon_qty_' + addonId);
                    const qty = Math.max(1, parseInt(qtyInput ? qtyInput.value : 1) || 1);
                    const sub = addonPrice * qty;
                    total += sub;
                    infoMessages.push(`+ ${addonName} (${qty}x) Rp ${sub.toLocaleString('id-ID')}`);
                    if (addonSlug === 'tambah_orang' || addonName.toLowerCase().includes('tambah orang')) {
                        explicitExtraPersonSelected = true;
                    }
                }
            });

            if (pkgMeta && pkgMeta.has_extra_person_charge && !explicitExtraPersonSelected) {
                const maxP = parseInt(pkgMeta.max_people) || 15;
                if (numPeople > maxP) {
                    const extra = numPeople - maxP;
                    const additional = extra * extraPersonUnitPrice;
                    total += additional;
                    infoMessages.push(`+ Otomatis Tambah ${extra} Orang (Rp ${additional.toLocaleString('id-ID')})`);
                }
            }

            if (infoMessages.length > 0) {
                additionalChargeInfo.textContent = infoMessages.join(' | ');
                additionalChargeInfo.classList.remove('hidden');
            }

            totalDisplay.textContent = 'Rp ' + total.toLocaleString('id-ID');

            const dp = parseInt(dpInput.value) || 0;
            const remaining = Math.max(0, total - dp);
            remainingDisplay.textContent = 'Rp ' + remaining.toLocaleString('id-ID');
        }

        categorySelect.addEventListener('change', updatePackageOptions);
        packageSelect.addEventListener('change', calculateTotal);
        numberOfPeopleInput.addEventListener('input', calculateTotal);
        customPriceInput.addEventListener('input', calculateTotal);
        dpInput.addEventListener('input', calculateTotal);
        addonCheckboxes.forEach(cb => cb.addEventListener('change', calculateTotal));
        addonQtyInputs.forEach(inp => inp.addEventListener('input', calculateTotal));

        if (categorySelect.value) {
            updatePackageOptions();
        }
    });
</script>
@endpush