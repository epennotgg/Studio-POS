@extends('layouts.app')

@section('title', 'Management Hub')
@section('page-title', 'Management Hub')

@section('header-actions')
    <a href="{{ route('booking.index') }}" class="btn btn-secondary shadow-sm inline-flex items-center gap-2">
        <i class="fas fa-arrow-left"></i>
        <span>Kembali</span>
    </a>
@endsection

@section('content')
<div class="card w-full shadow-sm border border-gray-200 dark:border-gray-700">
    <!-- Navigation Tabs -->
    <div class="card-header bg-gray-50/70 dark:bg-gray-800/70 border-b border-gray-200 dark:border-gray-700 p-3">
        <div class="flex gap-2.5 overflow-x-auto whitespace-nowrap p-1 no-scrollbar">
            <button type="button" class="tab-btn active btn btn-primary px-6 py-2 text-sm font-bold rounded-xl shadow-md transition-all inline-flex items-center gap-2" data-tab="packages">
                <i class="fas fa-box"></i>
                <span>Paket Studio ({{ $packages->count() }})</span>
            </button>
            <button type="button" class="tab-btn btn btn-secondary px-6 py-2 text-sm font-bold rounded-xl transition-all inline-flex items-center gap-2" data-tab="addons">
                <i class="fas fa-puzzle-piece"></i>
                <span>Add-On ({{ $addons->count() }})</span>
            </button>
        </div>
    </div>

    <div class="card-body w-full">
        <!-- ==================== TAB 1: PAKET STUDIO ==================== -->
        <div class="tab-content w-full" id="packages">
            <div class="table-responsive w-full">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Nama Paket</th>
                            <th>Harga</th>
                            <th class="text-center">Maks. Orang</th>
                            <th>Barang Stok Berkurang (Rp 0 / Included)</th>
                            <th class="text-center" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($packages as $pkg)
                            <tr>
                                <td>
                                    <span class="category-badge inline-flex items-center gap-2 px-3 py-1 bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-100 rounded-lg text-xs font-bold">
                                        <i class="fas {{ $categoryMeta[$pkg->category_key]['icon'] ?? 'fa-camera' }} text-blue-500"></i>
                                        <span>{{ $pkg->category_label }}</span>
                                    </span>
                                </td>
                                <td class="font-bold text-gray-800 dark:text-gray-100">
                                    {{ $pkg->name }}
                                </td>
                                <td class="font-extrabold text-blue-600 dark:text-blue-400">
                                    Rp {{ number_format($pkg->price, 0, ',', '.') }}
                                </td>
                                <td class="text-center text-gray-600 dark:text-gray-300 font-semibold">
                                    {{ $pkg->max_people ? $pkg->max_people . ' Orang' : 'Unlimited' }}
                                </td>
                                <td>
                                    @if($pkg->relationLoaded('packageItems') && $pkg->packageItems->count() > 0)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($pkg->packageItems as $pkgItem)
                                                <span class="stock-badge inline-flex items-center gap-1 px-2.5 py-0.5 bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-200 border border-blue-200 dark:border-blue-700/30 rounded text-xs font-medium">
                                                    <i class="fas fa-box-open text-[10px]"></i>
                                                    <span>{{ $pkgItem->product ? $pkgItem->product->name . ($pkgItem->product->type_color ? ' (' . $pkgItem->product->type_color . ')' : '') : 'Produk Dihapus' }}</span>
                                                    <strong class="ml-1 text-blue-900 dark:text-blue-100">-{{ $pkgItem->quantity }}</strong>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Tidak mengurangi stok</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-warning text-xs py-1.5 px-3 inline-flex items-center gap-1.5"
                                            onclick='openEditPackageModal(@json($pkg))'>
                                        <i class="fas fa-edit"></i>
                                        <span>Edit</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-8 text-gray-500">
                                    Belum ada paket.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TAB 2: ADD-ON ==================== -->
        <div class="tab-content hidden w-full" id="addons">
            <div class="flex justify-end mb-4">
                <button type="button" class="btn btn-primary px-4 py-2 rounded-xl font-bold text-xs inline-flex items-center gap-2 shadow-sm" onclick="openCreateAddonModal()">
                    <i class="fas fa-plus"></i>
                    <span>Tambah Add-On</span>
                </button>
            </div>

            <div class="table-responsive w-full">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Nama Add-On</th>
                            <th>Harga</th>
                            <th class="text-center">Satuan</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($addons as $addon)
                            <tr>
                                <td class="font-bold text-gray-800 dark:text-gray-100">
                                    <div class="flex items-center gap-2">
                                        <i class="fas {{ $addon->slug === 'tambah_orang' ? 'fa-user-plus text-blue-500' : ($addon->slug === 'tambah_pose' ? 'fa-camera text-purple-500' : 'fa-plus-circle text-emerald-500') }}"></i>
                                        <span>{{ $addon->name }}</span>
                                    </div>
                                </td>
                                <td class="font-extrabold text-purple-600 dark:text-purple-400">
                                    Rp {{ number_format($addon->price, 0, ',', '.') }}
                                </td>
                                <td class="text-center text-gray-600 dark:text-gray-300 font-semibold">
                                    / {{ $addon->unit ?: 'item' }}
                                </td>
                                <td class="text-center">
                                    @if($addon->is_active)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button"
                                                class="btn btn-warning text-xs py-1.5 px-3 inline-flex items-center gap-1.5"
                                                onclick='openEditAddonModal(@json($addon))'>
                                        <i class="fas fa-edit"></i>
                                        <span>Edit</span>
                                        </button>
                                        @if(!in_array($addon->slug, ['tambah_orang', 'tambah_pose']))
                                            <form action="{{ route('booking.management.addons.destroy', $addon) }}" method="POST" class="inline" onsubmit="return confirm('Hapus add-on {{ $addon->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger text-xs py-1.5 px-2.5" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-8 text-gray-500">
                                    Belum ada add-on.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL EDIT PAKET ==================== -->
<div id="modalPackage" class="modal">
    <div class="modal-content !rounded-xl !border-0 shadow-2xl" style="max-width: 620px; width: 94%; max-height: 92vh; overflow-y: auto;">
        <form id="formPackage" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-header bg-gray-50 dark:bg-gray-800">
                <h3 id="packageModalTitle" class="text-base font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2 m-0">
                    <i class="fas fa-box text-blue-500"></i>
                    <span>Edit Paket</span>
                </h3>
                <button type="button" class="close-modal" onclick="closeModal('modalPackage')">&times;</button>
            </div>
            <div class="modal-body space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group mb-0">
                        <label class="form-label text-xs font-bold">Harga (Rp)</label>
                        <input type="number" name="price" id="modalPkgPrice" class="form-control font-bold" min="0" step="1000" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label text-xs font-bold">Maks. Orang</label>
                        <input type="number" name="max_people" id="modalPkgMax" class="form-control" min="1" placeholder="Unlimited">
                    </div>
                </div>

                <!-- Pengurangan Stok Barang Otomatis (Harga Rp 0 / Included in Price) -->
                <div class="pt-3 border-t border-gray-200 dark:border-gray-700">
                    <div class="mb-2">
                        <label class="form-label text-xs font-extrabold uppercase text-blue-600 dark:text-blue-400 mb-0.5 flex items-center gap-1.5">
                            <i class="fas fa-boxes"></i>
                            <span>Barang yang Berkurang di Stok (Included / Rp 0)</span>
                        </label>
                        <small class="text-[11px] text-gray-500 dark:text-gray-400 block">Cari & klik produk di bawah untuk menambahkannya ke paket ({{ $products->count() }} barang tersedia).</small>
                    </div>

                    <!-- Searchable Product Picker -->
                    <div class="relative mb-3" id="stockProductSearchWrapper">
                        <div class="relative flex items-center">
                            <i class="fas fa-search absolute left-3 text-gray-400 text-xs pointer-events-none"></i>
                            <input type="text"
                                   id="stockProductSearchInput"
                                   class="form-control text-xs !pl-8 !pr-8 !py-2 !rounded-xl w-full border-blue-200 dark:border-blue-800 focus:border-blue-500"
                                   placeholder="Ketik nama barang / warna / kategori untuk mencari & tambah..."
                                   autocomplete="off"
                                   onfocus="showProductSearchResults()"
                                   oninput="filterProductSearchResults(this.value)">
                            <button type="button" id="clearProductSearchBtn" onclick="clearProductSearch()" class="hidden absolute right-2.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xs">
                                <i class="fas fa-times-circle"></i>
                            </button>
                        </div>

                        <!-- Dropdown Hasil Pencarian -->
                        <div id="stockProductSearchResults"
                             class="hidden absolute left-0 right-0 z-50 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700/60">
                        </div>
                    </div>

                    <div id="packageStockItemsContainer" class="space-y-2 max-h-48 overflow-y-auto pr-1 mt-2">
                        <!-- Dynamic rows added via JS -->
                    </div>
                    <div id="packageStockEmptyState" class="text-center py-3 px-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-dashed border-gray-300 dark:border-gray-600 text-xs text-gray-500 dark:text-gray-400">
                        Belum ada barang stok yang dipilih. Ketik pada kolom pencarian di atas untuk menambahkan barang.
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-200 dark:border-gray-700">
                    <label class="form-label text-xs font-extrabold uppercase text-blue-600 dark:text-blue-400 mb-2 block">
                        Fitur Paket (Landing Page)
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label text-xs">Background / Hari</label>
                            <input type="text" name="bg" id="modalPkgBg" class="form-control text-xs">
                        </div>
                        <div>
                            <label class="form-label text-xs">Pose / Gaya</label>
                            <input type="text" name="pose" id="modalPkgPose" class="form-control text-xs">
                        </div>
                        <div>
                            <label class="form-label text-xs">Kapasitas / Durasi</label>
                            <input type="text" name="members" id="modalPkgMembers" class="form-control text-xs">
                        </div>
                        <div>
                            <label class="form-label text-xs">Kostum / Fitur</label>
                            <input type="text" name="costume" id="modalPkgCostume" class="form-control text-xs">
                        </div>
                        <div>
                            <label class="form-label text-xs">Cetak / File Edit</label>
                            <input type="text" name="print" id="modalPkgPrint" class="form-control text-xs">
                        </div>
                        <div>
                            <label class="form-label text-xs">Softfile</label>
                            <input type="text" name="softfile" id="modalPkgSoftfile" class="form-control text-xs">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-gray-50 dark:bg-gray-800">
                <button type="button" class="btn btn-secondary px-4 rounded-lg text-xs" onclick="closeModal('modalPackage')">Batal</button>
                <button type="submit" class="btn btn-primary px-6 rounded-lg font-bold text-xs inline-flex items-center gap-2">
                    <i class="fas fa-save"></i>
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL ADD-ON ==================== -->
<div id="modalAddon" class="modal">
    <div class="modal-content !rounded-xl !border-0 shadow-2xl" style="max-width: 460px; width: 92%;">
        <form id="formAddon" method="POST">
            @csrf
            <div id="addonMethodContainer"></div>
            <div class="modal-header bg-gray-50 dark:bg-gray-800">
                <h3 id="addonModalTitle" class="text-base font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2 m-0">
                    <i class="fas fa-puzzle-piece text-purple-500"></i>
                    <span>Add-On</span>
                </h3>
                <button type="button" class="close-modal" onclick="closeModal('modalAddon')">&times;</button>
            </div>
            <div class="modal-body space-y-4">
                <div class="form-group mb-0">
                    <label class="form-label text-xs font-bold">Nama Add-On</label>
                    <input type="text" name="name" id="modalAddonName" class="form-control" required placeholder="Tambah Pose / Tambah Orang">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="form-group mb-0">
                        <label class="form-label text-xs font-bold">Harga (Rp)</label>
                        <input type="number" name="price" id="modalAddonPrice" class="form-control font-bold" min="0" step="1000" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label text-xs font-bold">Satuan</label>
                        <input type="text" name="unit" id="modalAddonUnit" class="form-control" placeholder="orang / pose">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="custom-cat-label flex items-center gap-2.5 cursor-pointer p-3 bg-purple-50 dark:bg-purple-900/40 rounded-lg border border-purple-200 dark:border-purple-700/30">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="modalAddonActive" value="1" checked class="h-4 w-4 text-purple-600 rounded">
                        <span class="text-xs font-bold text-purple-800 dark:text-purple-200">Aktif di Form Booking</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer bg-gray-50 dark:bg-gray-800">
                <button type="button" class="btn btn-secondary px-4 rounded-lg text-xs" onclick="closeModal('modalAddon')">Batal</button>
                <button type="submit" class="btn btn-primary px-6 rounded-lg font-bold text-xs inline-flex items-center gap-2">
                    <i class="fas fa-save"></i>
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@php
    $productOptions = ($products ?? collect())->map(function($p) {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'type_color' => $p->type_color ?? '',
            'category' => $p->category ? $p->category->name : 'Tanpa Kategori',
            'stock' => $p->isServiceProduct() ? '∞' : $p->stock,
            'buy_price' => number_format((float)($p->buy_price ?? 0), 0, ',', '.'),
            'label' => $p->name . ($p->type_color ? ' - ' . $p->type_color : '') . ' (Stok: ' . ($p->isServiceProduct() ? '∞' : $p->stock) . ' | HPP: Rp ' . number_format((float)($p->buy_price ?? 0), 0, ',', '.') . ')',
            'search_text' => strtolower($p->name . ' ' . ($p->type_color ?? '') . ' ' . ($p->category ? $p->category->name : ''))
        ];
    })->values();
@endphp

@push('scripts')
<script>
    const availableProducts = @json($productOptions);
    const productMap = {};
    availableProducts.forEach(p => { productMap[String(p.id)] = p; });
    let stockRowCounter = 0;

    function updateStockEmptyState() {
        const container = document.getElementById('packageStockItemsContainer');
        const emptyState = document.getElementById('packageStockEmptyState');
        if (!container || !emptyState) return;

        if (container.children.length > 0) {
            emptyState.style.display = 'none';
        } else {
            emptyState.style.display = 'block';
        }
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function showProductSearchResults() {
        const input = document.getElementById('stockProductSearchInput');
        filterProductSearchResults(input ? input.value : '');
    }

    function clearProductSearch() {
        const input = document.getElementById('stockProductSearchInput');
        const resultsBox = document.getElementById('stockProductSearchResults');
        const clearBtn = document.getElementById('clearProductSearchBtn');
        if (input) input.value = '';
        if (clearBtn) clearBtn.classList.add('hidden');
        if (resultsBox) resultsBox.classList.add('hidden');
    }

    function filterProductSearchResults(query = '') {
        const resultsBox = document.getElementById('stockProductSearchResults');
        const clearBtn = document.getElementById('clearProductSearchBtn');
        if (!resultsBox) return;

        const q = String(query || '').trim().toLowerCase();
        if (clearBtn) {
            if (q.length > 0) clearBtn.classList.remove('hidden');
            else clearBtn.classList.add('hidden');
        }

        const matched = q.length === 0
            ? availableProducts.slice(0, 40)
            : availableProducts.filter(p => p.search_text.includes(q)).slice(0, 50);

        if (matched.length === 0) {
            resultsBox.innerHTML = `
                <div class="p-3 text-center text-xs text-gray-500 dark:text-gray-400">
                    Barang dengan kata kunci "<strong>${escapeHtml(query)}</strong>" tidak ditemukan.
                </div>
            `;
            resultsBox.classList.remove('hidden');
            return;
        }

        let html = '';
        matched.forEach(p => {
            const colorBadge = p.type_color ? `<span class="text-blue-600 dark:text-blue-400 font-semibold"> • ${escapeHtml(p.type_color)}</span>` : '';
            html += `
                <button type="button"
                        class="w-full text-left px-3.5 py-2.5 hover:bg-blue-50 dark:hover:bg-blue-900/30 transition-colors flex items-center justify-between gap-2"
                        onclick="selectProductForStock(${p.id})">
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold text-gray-800 dark:text-gray-100 truncate">
                            ${escapeHtml(p.name)}${colorBadge}
                        </div>
                        <div class="text-[10px] text-gray-500 dark:text-gray-400">
                            Kategori: ${escapeHtml(p.category)} • HPP: Rp ${escapeHtml(p.buy_price)}
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-[10px] font-bold">
                            Stok: ${escapeHtml(p.stock)}
                        </span>
                        <span class="text-blue-600 dark:text-blue-400 text-xs font-bold">
                            <i class="fas fa-plus-circle"></i> Pilih
                        </span>
                    </div>
                </button>
            `;
        });

        if (q.length === 0 && availableProducts.length > 40) {
            html += `
                <div class="px-3 py-2 text-center text-[10px] text-gray-400 bg-gray-50 dark:bg-gray-800/80">
                    Menampilkan 40 dari ${availableProducts.length} barang. Ketik nama barang untuk mencari lebih spesifik.
                </div>
            `;
        }

        resultsBox.innerHTML = html;
        resultsBox.classList.remove('hidden');
    }

    function selectProductForStock(productId) {
        addStockItemRow(productId, 1);
        clearProductSearch();
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const wrapper = document.getElementById('stockProductSearchWrapper');
        const resultsBox = document.getElementById('stockProductSearchResults');
        if (wrapper && resultsBox && !wrapper.contains(e.target)) {
            resultsBox.classList.add('hidden');
        }
    });

    function addStockItemRow(selectedProductId = '', quantity = 1) {
        const container = document.getElementById('packageStockItemsContainer');
        if (!container || !selectedProductId) return;

        // Jika barang sudah ada di daftar paket ini, cukup tambahkan quantity-nya!
        const existingRow = container.querySelector(`.stock-item-row[data-product-id="${selectedProductId}"]`);
        if (existingRow) {
            const qtyInput = existingRow.querySelector('input[type="number"]');
            if (qtyInput) {
                qtyInput.value = parseInt(qtyInput.value || 1, 10) + parseInt(quantity || 1, 10);
                existingRow.classList.add('ring-2', 'ring-blue-400');
                setTimeout(() => existingRow.classList.remove('ring-2', 'ring-blue-400'), 700);
            }
            updateStockEmptyState();
            return;
        }

        const prod = productMap[String(selectedProductId)];
        const prodTitle = prod
            ? (prod.name + (prod.type_color ? ' - ' + prod.type_color : ''))
            : ('Produk #' + selectedProductId);
        const prodMeta = prod
            ? (`Kategori: ${prod.category} • Stok: ${prod.stock} • HPP: Rp ${prod.buy_price}`)
            : '';

        const index = stockRowCounter++;
        const row = document.createElement('div');
        row.className = 'flex items-center justify-between gap-2 p-2.5 bg-gray-50 dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 stock-item-row transition-all';
        row.setAttribute('data-product-id', String(selectedProductId));

        row.innerHTML = `
            <input type="hidden" name="stock_items[${index}][product_id]" value="${escapeHtml(selectedProductId)}">
            <div class="min-w-0 flex-1">
                <div class="text-xs font-bold text-gray-800 dark:text-gray-100 truncate flex items-center gap-1.5">
                    <i class="fas fa-box-open text-blue-500 text-[11px]"></i>
                    <span>${escapeHtml(prodTitle)}</span>
                </div>
                <div class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5">
                    ${escapeHtml(prodMeta)}
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400">Qty:</span>
                <input type="number" name="stock_items[${index}][quantity]" class="form-control text-xs !py-1 !px-2 text-center font-bold" style="width: 72px;" value="${quantity}" min="1" required title="Jumlah stok yang berkurang">
                <button type="button" class="btn btn-danger text-xs py-1.5 px-2.5 rounded-lg" onclick="removeStockItemRow(this)" title="Hapus barang">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        `;

        container.appendChild(row);
        updateStockEmptyState();
    }

    function removeStockItemRow(btn) {
        const row = btn.closest('.stock-item-row');
        if (row) {
            row.remove();
            updateStockEmptyState();
        }
    }

    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tabId = btn.getAttribute('data-tab');
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('active', 'btn-primary', 'shadow-md');
                b.classList.add('btn-secondary');
            });
            btn.classList.add('active', 'btn-primary', 'shadow-md');
            btn.classList.remove('btn-secondary');

            document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
            const target = document.getElementById(tabId);
            if (target) target.classList.remove('hidden');
        });
    });

    function openEditPackageModal(pkg) {
        const form = document.getElementById('formPackage');
        form.action = `/booking-management/packages/${pkg.id}`;
        document.getElementById('packageModalTitle').innerHTML = `<i class="fas fa-box text-blue-500"></i> <span>Edit: ${pkg.name}</span>`;
        document.getElementById('modalPkgPrice').value = parseInt(pkg.price || 0, 10);
        document.getElementById('modalPkgMax').value = pkg.max_people || '';

        let feat = pkg.features_json || pkg.features || {};
        if (typeof feat === 'string') {
            try { feat = JSON.parse(feat); } catch(e) { feat = {}; }
        }
        document.getElementById('modalPkgBg').value = feat.bg || '';
        document.getElementById('modalPkgPose').value = feat.pose || '';
        document.getElementById('modalPkgMembers').value = feat.members || '';
        document.getElementById('modalPkgCostume').value = feat.costume || '';
        document.getElementById('modalPkgPrint').value = feat.print || '';
        document.getElementById('modalPkgSoftfile').value = feat.softfile || 'G-Drive Link';

        const container = document.getElementById('packageStockItemsContainer');
        if (container) {
            container.innerHTML = '';
            const items = pkg.package_items || pkg.packageItems || [];
            if (Array.isArray(items)) {
                items.forEach(item => {
                    addStockItemRow(item.product_id, item.quantity);
                });
            }
        }
        clearProductSearch();
        updateStockEmptyState();

        openModal('modalPackage');
    }

    function openCreateAddonModal() {
        const form = document.getElementById('formAddon');
        form.action = '{{ route("booking.management.addons.store") }}';
        document.getElementById('addonMethodContainer').innerHTML = '';
        document.getElementById('addonModalTitle').innerHTML = '<i class="fas fa-plus-circle text-purple-500"></i> <span>Tambah Add-On</span>';
        document.getElementById('modalAddonName').value = '';
        document.getElementById('modalAddonPrice').value = '25000';
        document.getElementById('modalAddonUnit').value = 'item';
        document.getElementById('modalAddonActive').checked = true;
        openModal('modalAddon');
    }

    function openEditAddonModal(addon) {
        const form = document.getElementById('formAddon');
        form.action = `/booking-management/addons/${addon.id}`;
        document.getElementById('addonMethodContainer').innerHTML = '@method("PUT")';
        document.getElementById('addonModalTitle').innerHTML = `<i class="fas fa-edit text-purple-500"></i> <span>Edit: ${addon.name}</span>`;
        document.getElementById('modalAddonName').value = addon.name || '';
        document.getElementById('modalAddonPrice').value = parseInt(addon.price || 0, 10);
        document.getElementById('modalAddonUnit').value = addon.unit || 'item';
        document.getElementById('modalAddonActive').checked = Boolean(addon.is_active);
        openModal('modalAddon');
    }
</script>
@endpush

@push('styles')
<style>
    .hidden { display: none !important; }
    .table th {
        font-weight: 800 !important;
        font-size: 11px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
    }
    .close-modal {
        background: transparent;
        border: none;
        font-size: 1.5rem;
        line-height: 1;
        color: #64748b;
        cursor: pointer;
    }
</style>
@endpush
