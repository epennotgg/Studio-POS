@extends('layouts.app')

@section('title', 'Booking Manager')
@section('page-title', 'Daftar Booking')

@section('header-actions')
    <div class="flex items-center gap-2">
        @if(Auth::check() && Auth::user()->role === 'admin' && Route::has('booking-management.index'))
            <a href="{{ route('booking-management.index') }}" class="btn btn-secondary inline-flex items-center gap-2">
                <i class="fas fa-sliders-h"></i>
                <span>Management Hub</span>
            </a>
        @endif
        <a href="{{ route('booking.create') }}" class="btn btn-primary inline-flex items-center gap-2">
            <i class="fas fa-plus"></i>
            <span>Buat Booking</span>
        </a>
    </div>
@endsection

@php
    if (!function_exists('getBadgeClass')) {
        function getBadgeClass($status) {
            if ($status === 'done' || $status === 'completed') return 'badge-status bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300 px-3 py-1 rounded-full text-xs font-bold';
            if ($status === 'pending') return 'badge-status bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300 px-3 py-1 rounded-full text-xs font-bold';
            if ($status === 'confirmed') return 'badge-status bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 px-3 py-1 rounded-full text-xs font-bold';
            return 'badge-status bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300 px-3 py-1 rounded-full text-xs font-bold';
        }
    }

    $sortColumn = request('sort', '');
    $sortDirection = strtolower((string) request('direction', ''));
    $status = request('status', 'all');
    $categoryId = request('category_id', request('category', 'all'));

    $categories = [
        (object)['id' => 'family_graduation', 'name' => 'Family / Graduation'],
        (object)['id' => 'prewedding_indoor', 'name' => 'Prewedding Indoor'],
        (object)['id' => 'studio_outdoor', 'name' => 'Studio Outdoor'],
        (object)['id' => 'sewa_event', 'name' => 'Sewa Event'],
        (object)['id' => 'custom', 'name' => 'Custom'],
    ];
@endphp

@section('content')
<div class="card mb-6 bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700/60 overflow-hidden">
    <div class="card-header flex items-center justify-between p-4 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800 transition-all duration-200" onclick="toggleFilter()">
        <div class="flex items-center gap-2">
            <i class="fas fa-filter text-gray-500 dark:text-gray-400"></i>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Filter Pencarian</h3>
        </div>
        <div class="flex items-center gap-2">
            <i id="filter-toggle-icon" class="fas fa-chevron-up transition-transform duration-300 dark:text-gray-400" style="{{ request()->hasAny(['search', 'month', 'year', 'category', 'category_id', 'status']) ? 'transform: rotate(0deg);' : 'transform: rotate(-180deg);' }}"></i>
        </div>
    </div>
    <div id="filter-container" class="transition-all duration-300 overflow-hidden" style="{{ request()->hasAny(['search', 'month', 'year', 'category', 'category_id', 'status']) ? 'max-height: 1000px;' : 'max-height: 0px;' }}">
        <div class="card-body p-5 border-t border-gray-100 dark:border-gray-700">
            <form id="filterForm" method="GET" action="{{ route('booking.index') }}">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div class="form-group">
                        <label class="form-label text-gray-700 dark:text-gray-300 text-xs font-bold uppercase tracking-wider mb-1 block">Cari Booking</label>
                        <input type="text" name="search" class="form-control w-full !rounded-xl !py-2 !px-3 text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" placeholder="Kode / Nama / HP..." value="{{ request('search') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label text-gray-700 dark:text-gray-300 text-xs font-bold uppercase tracking-wider mb-1 block">Bulan</label>
                        <select name="month" class="form-control w-full !rounded-xl !py-2 !px-3 text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                            <option value="all" {{ (!request('month') || request('month') == 'all') ? 'selected' : '' }}>Semua Bulan</option>
                            @for($i=1; $i<=12; $i++)
                                @php $mStr = str_pad($i, 2, '0', STR_PAD_LEFT); @endphp
                                <option value="{{ $mStr }}" {{ (request('month') == $mStr || request('month') == $i) ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $i, 1)) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label text-gray-700 dark:text-gray-300 text-xs font-bold uppercase tracking-wider mb-1 block">Tahun</label>
                        <select name="year" class="form-control w-full !rounded-xl !py-2 !px-3 text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                            <option value="all" {{ (!request('year') || request('year') == 'all') ? 'selected' : '' }}>Semua Tahun</option>
                            @for($y=date('Y')-2; $y<=date('Y')+1; $y++)
                                <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label text-gray-700 dark:text-gray-300 text-xs font-bold uppercase tracking-wider mb-1 block">Kategori</label>
                        <select name="category" class="form-control w-full !rounded-xl !py-2 !px-3 text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                            <option value="all" {{ (!request('category') || request('category') == 'all') ? 'selected' : '' }}>Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ ($categoryId == $cat->id && request('category') != 'all') ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label text-gray-700 dark:text-gray-300 text-xs font-bold uppercase tracking-wider mb-1 block">Status</label>
                        <select name="status" class="form-control w-full !rounded-xl !py-2 !px-3 text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                            <option value="all" {{ (!request('status') || request('status') == 'all') ? 'selected' : '' }}>Semua Status</option>
                            <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="completed" {{ (request('status') == 'done' || request('status') == 'completed') ? 'selected' : '' }}>Completed / Done</option>
                            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex gap-2 justify-end">
                    <button type="submit" class="btn btn-primary px-4 py-2 rounded-xl text-sm font-bold shadow-sm">
                        <i class="fas fa-search mr-1"></i> Terapkan Filter
                    </button>
                    <a href="{{ route('booking.index') }}" class="btn btn-secondary px-4 py-2 rounded-xl text-sm font-bold shadow-sm">
                        <i class="fas fa-sync mr-1"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="table-card-border overflow-hidden bg-white dark:bg-gray-800 shadow-sm mb-4 mt-4 rounded-2xl border border-gray-100 dark:border-gray-700">
    <div class="table-responsive">
        <table class="table w-full border-collapse">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                @php
                    function getSortIconHtml($column, $sortColumn, $sortDirection) {
                        if ($sortColumn !== $column || !in_array($sortDirection, ['asc', 'desc'])) {
                            return '<i class="fas fa-sort text-gray-400 ml-1"></i>';
                        }
                        return $sortDirection === 'asc'
                            ? '<i class="fas fa-sort-up text-blue-500 ml-1"></i>'
                            : '<i class="fas fa-sort-down text-blue-500 ml-1"></i>';
                    }
                    function getSortUrlHtml($column, $sortColumn, $sortDirection) {
                        // Tri-State Cycle: default -> asc -> desc -> default
                        if ($sortColumn !== $column || !in_array($sortDirection, ['asc', 'desc'])) {
                            return request()->fullUrlWithQuery(['sort' => $column, 'direction' => 'asc', 'page' => null]);
                        }
                        if ($sortDirection === 'asc') {
                            return request()->fullUrlWithQuery(['sort' => $column, 'direction' => 'desc', 'page' => null]);
                        }
                        return request()->fullUrlWithQuery(['sort' => null, 'direction' => null, 'page' => null]);
                    }
                @endphp
                <tr>
                    <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                        <a href="{{ getSortUrlHtml('booking_code', $sortColumn, $sortDirection) }}" class="inline-flex items-center gap-1 hover:text-blue-500">
                            Kode booking {!! getSortIconHtml('booking_code', $sortColumn, $sortDirection) !!}
                        </a>
                    </th>
                    <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                        <a href="{{ getSortUrlHtml('customer_name', $sortColumn, $sortDirection) }}" class="inline-flex items-center gap-1 hover:text-blue-500">
                            Pelanggan {!! getSortIconHtml('customer_name', $sortColumn, $sortDirection) !!}
                        </a>
                    </th>
                    <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                        <a href="{{ getSortUrlHtml('booking_date', $sortColumn, $sortDirection) }}" class="inline-flex items-center gap-1 hover:text-blue-500">
                            Jadwal {!! getSortIconHtml('booking_date', $sortColumn, $sortDirection) !!}
                        </a>
                    </th>
                    <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                        <a href="{{ getSortUrlHtml('studio_category', $sortColumn, $sortDirection) }}" class="inline-flex items-center gap-1 hover:text-blue-500">
                            Kategori dan paket {!! getSortIconHtml('studio_category', $sortColumn, $sortDirection) !!}
                        </a>
                    </th>
                    <th class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                        <a href="{{ getSortUrlHtml('total_amount', $sortColumn, $sortDirection) }}" class="inline-flex items-center justify-end gap-1 hover:text-blue-500 w-full">
                            Total harga {!! getSortIconHtml('total_amount', $sortColumn, $sortDirection) !!}
                        </a>
                    </th>
                    <th class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-black uppercase text-gray-500 dark:text-gray-400">DP dan sisa tagihan</th>
                    <th class="whitespace-nowrap px-4 py-3.5 text-center text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                        <a href="{{ getSortUrlHtml('status', $sortColumn, $sortDirection) }}" class="inline-flex items-center justify-center gap-1 hover:text-blue-500">
                            Status {!! getSortIconHtml('status', $sortColumn, $sortDirection) !!}
                        </a>
                    </th>
                    <th class="whitespace-nowrap px-4 py-3.5 text-center text-xs font-black uppercase text-gray-500 dark:text-gray-400">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($bookings as $booking)
                    @php
                        $isCompleted = ($booking->status === 'done' || $booking->status === 'completed');
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors {{ $isCompleted ? 'opacity-70 bg-gray-50/50 dark:bg-gray-800/50' : '' }}">
                        <td class="px-4 py-3.5 font-medium text-blue-600 dark:text-blue-400 text-sm whitespace-nowrap">
                            {{ $booking->booking_code }}
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-gray-800 dark:text-gray-100 text-sm">{{ $booking->customer_name }}</div>
                            <div class="text-[10px] text-gray-500 dark:text-gray-400">{{ $booking->customer_phone ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <div class="text-gray-800 dark:text-gray-100 text-sm font-semibold">{{ $booking->booking_date->format('d/m/Y') }}</div>
                            <div class="text-[10px] text-gray-500 dark:text-gray-400">{{ $booking->booking_date->format('H:i') }} • {{ $booking->number_of_people }} org</div>
                        </td>
                        <td class="px-4 py-3.5 max-w-[240px]">
                            @php
                                $catText = $booking->studio_category_label ?? ($booking->category ? $booking->category->name : 'General');
                                $pkgText = $booking->package_type ?? ($booking->is_custom ? 'Custom' : ($booking->package ? $booking->package->name : 'Default Package'));
                            @endphp
                            <div class="text-gray-800 dark:text-gray-100 text-sm leading-tight font-medium truncate">{{ $catText }}</div>
                            <div class="text-[10px] text-gray-500 dark:text-gray-400 leading-tight truncate">{{ $pkgText }}</div>
                            @if($booking->relationLoaded('addonDetails') && $booking->addonDetails->count() > 0)
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach($booking->addonDetails as $ad)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300">
                                            +{{ $ad->quantity }}x {{ $ad->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap font-bold text-gray-900 dark:text-gray-100 text-sm">
                            Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            @if((float) $booking->down_payment > 0)
                                <div class="text-[10px] font-bold text-green-600 dark:text-green-400">DP: {{ number_format($booking->down_payment, 0, ',', '.') }}</div>
                            @else
                                <div class="text-[10px] font-bold text-gray-400 dark:text-gray-500">DP: Belum Ada</div>
                            @endif
                            <div class="text-[10px] {{ $isCompleted ? 'text-blue-600 dark:text-blue-400 font-semibold' : 'text-red-500 font-medium' }}">
                                {{ $isCompleted ? 'Lunas' : 'Sisa: ' . number_format($booking->total_amount - $booking->down_payment, 0, ',', '.') }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ getBadgeClass($booking->status) }}">
                                {{ strtoupper($booking->status_label ?? $booking->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1">
                                <button onclick="viewDetails({{ $booking->id }})" class="action-icon-btn text-blue-600" title="Rincian">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="{{ route('booking.invoice', $booking->id) }}" target="_blank" class="action-icon-btn text-orange-500" title="Invoice">
                                    <i class="fas fa-file-invoice"></i>
                                </a>
                                @if($isCompleted && $booking->transaction_id)
                                    <button type="button" onclick="openBookingReceipt('{{ route('transaction.receipt.iframe', $booking->transaction_id) }}')" class="action-icon-btn text-purple-600" title="Struk Kasir">
                                        <i class="fas fa-receipt"></i>
                                    </button>
                                @endif
                                @if(!$isCompleted)
                                    <a href="{{ route('booking.edit', $booking->id) }}" class="action-icon-btn text-gray-500" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if($booking->status === 'confirmed' || $booking->status === 'pending')
                                        <button type="button"
                                            class="action-icon-btn text-green-600"
                                            title="Selesaikan & Catat Transaksi"
                                            data-id="{{ $booking->id }}"
                                            data-code="{{ $booking->booking_code }}"
                                            data-customer="{{ $booking->customer_name }}"
                                            data-total="{{ (float)$booking->total_amount }}"
                                            data-dp="{{ (float)$booking->down_payment }}"
                                            data-dp-method="{{ $booking->payment_method ?? 'Cash' }}"
                                            data-final-method="{{ $booking->final_payment_method ?? '' }}"
                                            onclick="openCompleteBookingModal(this.dataset.id, this.dataset.code, this.dataset.customer, parseFloat(this.dataset.total), parseFloat(this.dataset.dp), this.dataset.dpMethod, this.dataset.finalMethod)">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    @endif
                                    <form action="{{ route('booking.destroy', $booking->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus booking ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="action-icon-btn text-red-500" title="Hapus"><i class="fas fa-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-16 text-gray-400">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-calendar-alt text-2xl mb-1 mx-2 opacity-20"></i>
                                <span class="font-medium">Jadwal booking tidak ditemukan</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="footer-pagination-section mt-4 mb-10 text-sm flex flex-col sm:flex-row justify-between items-center gap-4">
    <div class="pagination-info text-gray-500 dark:text-gray-400 font-medium">
        Melihat {{ $bookings->firstItem() ?? 0 }}-{{ $bookings->lastItem() ?? 0 }} dari {{ $bookings->total() }} booking
    </div>
    
    <div class="flex flex-wrap items-center justify-center sm:justify-end gap-3">
        <!-- Skip / Jump to Page Control -->
        <form action="{{ route('booking.index') }}" method="GET" class="flex items-center gap-1.5">
            @foreach(request()->except('page') as $key => $val)
                @if(is_array($val))
                    @foreach($val as $arrayVal)
                        <input type="hidden" name="{{ $key }}[]" value="{{ $arrayVal }}">
                    @endforeach
                @else
                    <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                @endif
            @endforeach
            <label for="pageInput" class="text-xs font-semibold text-gray-600 dark:text-gray-400">Ke hal:</label>
            <input type="number" id="pageInput" name="page" min="1" max="{{ $bookings->lastPage() }}" value="{{ $bookings->currentPage() }}" 
                   class="w-14 px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-gray-100 text-center font-bold">
            <button type="submit" class="btn btn-secondary py-1 px-2.5 text-xs font-bold rounded-lg shadow-sm">
                Go
            </button>
        </form>

        <div class="flex items-center gap-1.5">
            @if($bookings->onFirstPage())
                <span class="px-3 py-1.5 bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500 rounded-lg text-xs font-bold cursor-not-allowed">
                    <i class="fas fa-chevron-left text-[10px] mr-1"></i> Prev
                </span>
            @else
                <a href="{{ $bookings->previousPageUrl() }}" class="px-3 py-1.5 bg-white dark:bg-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 border border-gray-300 dark:border-gray-600 rounded-lg text-xs font-bold transition-all flex items-center">
                    <i class="fas fa-chevron-left text-[10px] mr-1"></i> Prev
                </a>
            @endif

            <div class="pagination-container">
                {{ $bookings->links() }}
            </div>

            @if($bookings->hasMorePages())
                <a href="{{ $bookings->nextPageUrl() }}" class="px-3 py-1.5 bg-white dark:bg-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 border border-gray-300 dark:border-gray-600 rounded-lg text-xs font-bold transition-all flex items-center">
                    Next <i class="fas fa-chevron-right text-[10px] ml-1"></i>
                </a>
            @else
                <span class="px-3 py-1.5 bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500 rounded-lg text-xs font-bold cursor-not-allowed">
                    Next <i class="fas fa-chevron-right text-[10px] ml-1"></i>
                </span>
            @endif
        </div>
    </div>
</div>

<!-- Modal Detail Booking -->
<div class="modal" id="bookingDetailsModal" onclick="if(event.target === this) closeModal('bookingDetailsModal')" style="display:none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; cursor: pointer;">
    <div class="modal-content bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-2xl" style="max-width: 650px; width: 90%; max-height: 90vh; overflow-y: auto; margin: auto; cursor: default;">
        <div class="modal-header flex justify-between items-center pb-4 border-b border-gray-100 dark:border-gray-700 mb-4">
            <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100">Rincian Booking</h3>
            <button type="button" onclick="closeModal('bookingDetailsModal')" class="close-btn-circle w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-500 hover:text-gray-900 flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body" id="bookingDetailsContent">
            <div class="text-center py-10 text-gray-500">
                <i class="fas fa-circle-notch fa-spin mr-1"></i> Memuat data...
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Selesai & Pelunasan Booking -->
<div class="modal" id="completeBookingModal" onclick="if(event.target === this) closeModal('completeBookingModal')" style="display:none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; cursor: pointer;">
    <div class="modal-content bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-2xl" style="max-width: 480px; width: 92%; margin: auto; cursor: default;">
        <div class="modal-header flex justify-between items-center pb-3 border-b border-gray-100 dark:border-gray-700 mb-4">
            <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2 m-0">
                <i class="fas fa-check-circle text-green-600"></i>
                <span>Selesaikan Booking & Pelunasan</span>
            </h3>
            <button type="button" onclick="closeModal('completeBookingModal')" class="close-btn-circle w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-500 hover:text-gray-900 flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="completeBookingForm" method="POST" action="">
            @csrf
            <div class="modal-body space-y-4">
                <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl border border-gray-200 dark:border-gray-600 text-sm">
                    <div class="flex justify-between mb-1">
                        <span class="text-gray-500 dark:text-gray-400">Kode Booking:</span>
                        <span id="completeModalCode" class="font-bold text-blue-600 dark:text-blue-400">-</span>
                    </div>
                    <div class="flex justify-between mb-1">
                        <span class="text-gray-500 dark:text-gray-400">Pelanggan:</span>
                        <span id="completeModalCustomer" class="font-semibold text-gray-800 dark:text-gray-100">-</span>
                    </div>
                    <div class="flex justify-between pt-2 mt-2 border-t border-gray-200 dark:border-gray-600">
                        <span class="font-semibold text-gray-700 dark:text-gray-300">Total Tagihan:</span>
                        <span id="completeModalTotal" class="font-extrabold text-gray-900 dark:text-gray-100">Rp 0</span>
                    </div>
                </div>

                <!-- 1. Pembayaran DP -->
                <div class="p-3 bg-green-50/70 dark:bg-green-900/20 rounded-xl border border-green-200 dark:border-green-800/40">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-green-700 dark:text-green-400 mb-1">1. Pembayaran Saat Booking (DP)</div>
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-700 dark:text-gray-300 font-semibold" id="completeModalDpAmount">Rp 0</span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-green-100 dark:bg-green-800 text-green-800 dark:text-green-200 text-xs font-bold" id="completeModalDpMethod">Cash</span>
                    </div>
                </div>

                <!-- 2. Pembayaran Pelunasan / Sisa -->
                <div id="completeModalRemainingSection" class="p-3.5 bg-blue-50/70 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800/40 space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-blue-700 dark:text-blue-400">2. Pembayaran Sisa / Pelunasan</span>
                        <span class="font-extrabold text-blue-700 dark:text-blue-300 text-base" id="completeModalRemainingAmount">Rp 0</span>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label text-xs font-bold text-gray-700 dark:text-gray-200 mb-1 block">Metode Pembayaran Pelunasan</label>
                        <select name="final_payment_method" id="completeModalFinalMethod" class="form-control w-full !rounded-xl !py-2 !px-3 text-sm font-bold dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                            <option value="Cash">Tunai (Cash)</option>
                            <option value="Transfer">Transfer Bank</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                </div>

                <div id="completeModalAlreadyPaidNote" style="display:none;" class="p-3 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800/40 text-xs text-blue-700 dark:text-blue-300 font-semibold text-center">
                    <i class="fas fa-info-circle mr-1"></i> Booking ini sudah dibayar penuh saat pemesanan (Tidak ada sisa tagihan).
                </div>
            </div>

            <div class="modal-footer flex gap-2 justify-end pt-4 mt-4 border-t border-gray-100 dark:border-gray-700">
                <button type="button" class="btn btn-secondary px-4 py-2 rounded-xl text-sm font-bold" onclick="closeModal('completeBookingModal')">Batal</button>
                <button type="submit" class="btn btn-primary px-5 py-2 rounded-xl text-sm font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-check"></i>
                    <span>Konfirmasi Selesai & Lunas</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Struk / Receipt -->
<div class="modal" id="receiptModal" onclick="if(event.target === this) closeModal('receiptModal')" style="display:none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; cursor: pointer;">
    <div class="modal-content bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-2xl" style="max-width: 440px; width: 90%; margin: auto; cursor: default;">
        <div class="modal-header flex justify-between items-center pb-2 mb-2">
            <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100">Booking Selesai!</h3>
        </div>
        <div class="modal-body p-0">
            <iframe id="receiptIframe" src="" style="width: 100%; border: none; min-height: 480px;" 
                    onload="const b = this.contentWindow.document.body; if(b) this.style.height=(b.scrollHeight + 20) + 'px';"></iframe>
        </div>
        <div class="modal-footer pt-4 border-t border-gray-100 dark:border-gray-700">
            <button type="button" class="btn-full-action btn-success w-full py-3 rounded-xl font-bold bg-green-600 text-white" onclick="closeReceiptAndRefresh()">
                TUTUP & SELESAI
            </button>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Section Main Header */
    .booking-header-section {
        margin-top: 1.5rem;
        margin-bottom: 0.5rem;
    }
    
    .title-main {
        font-size: 1.5rem !important;
        letter-spacing: -0.025em;
    }
    
    /* Mockup Style Button (Secondary) */
    .btn-mockup {
        padding: 6px 16px !important;
        font-size: 14px;
        font-weight: 600;
        color: #374151;
        background-color: #ffffff;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        text-decoration: none !important;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }
    
    .btn-mockup:hover {
        background-color: #f9fafb;
        color: #111827 !important;
        border-color: #9ca3af;
    }

    .dark-mode .btn-mockup {
        background-color: #334155;
        color: #f8fafc !important;
        border-color: #475569;
    }

    .dark-mode .btn-mockup:hover {
        background-color: #475569;
        color: #ffffff !important;
    }
    
    /* Fix Visibility in Dark Mode for specific utility classes */
    .dark-mode .text-gray-800,
    .dark-mode .text-gray-900,
    .dark-mode .text-gray-700 {
        color: #f3f4f6 !important;
    }
    
    .dark-mode .text-gray-600,
    .dark-mode .text-gray-500 {
        color: #9ca3af !important;
    }
    
    .dark-mode .bg-white {
        background-color: #1f2937 !important;
    }

    .dark-mode .card-header h3,
    .dark-mode .title-main,
    .dark-mode .form-label {
        color: #f9fafb !important;
    }

    /* Table Styles */
    .table-card-border {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
    }
    
    .table th {
        font-weight: 800;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #718096;
        background-color: #f8fafc;
        padding-top: 15px;
        padding-bottom: 15px;
    }
    .table td {
        padding-top: 14px;
        padding-bottom: 14px;
        vertical-align: middle;
    }

    /* Action Buttons visibility in Dark Mode */
    .action-icon-btn {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        background: transparent;
        border: none;
        transition: all 0.2s;
        cursor: pointer;
        padding: 0;
        text-decoration: none !important;
    }
    
    .action-icon-btn:hover {
        background-color: rgba(0,0,0,0.05);
        transform: scale(1.1);
    }
    
    .dark-mode .action-icon-btn:hover {
        background-color: rgba(255,255,255,0.1);
    }

    /* Pagination Section */
    .footer-pagination-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }
    .pagination-info {
        color: #718096;
        font-weight: 500;
    }
    .pagination-container .relative.inline-flex.shadow-sm {
        box-shadow: none !important;
        display: flex;
        gap: 0;
    }
    .pagination-container a, 
    .pagination-container span[aria-current="page"] span,
    .pagination-container span[aria-disabled="true"] span {
        padding: 8px 16px !important;
        font-size: 13px !important;
        border: 1px solid #cbd5e0 !important;
        background-color: white !important;
        color: #4a5568 !important;
        font-weight: 600 !important;
        text-decoration: none !important;
        margin-left: -1px;
    }
    .pagination-container span[aria-current="page"] span {
        background-color: #f1f5f9 !important;
        color: #1a202c !important;
        border-color: #cbd5e0 !important;
    }

    /* Modal Utility */
    .close-btn-circle {
        width: 34px;
        height: 34px;
        border-radius: 17px;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        color: #64748b;
        transition: 0.2s;
    }
    .close-btn-circle:hover {
        background: #e2e8f0;
        color: #1e293b;
    }
    .btn-full-action {
        width: 100%;
        padding: 14px;
        border-radius: 8px;
        border: none;
        font-weight: 800;
        font-size: 16px;
        cursor: pointer;
        transition: 0.2s;
    }

    /* Mobile Responsive */
    @media (max-width: 640px) {
        .booking-actions { width: 100%; }
        .btn-mockup { flex: 1; }
        .title-main { font-size: 24px; }
    }
</style>
@endpush

@push('scripts')
<script>
    function toggleFilter() {
        const container = document.getElementById('filter-container');
        const icon = document.getElementById('filter-toggle-icon');
        
        if (container.style.maxHeight === '0px' || container.style.maxHeight === '') {
            container.style.maxHeight = '1000px';
            icon.style.transform = 'rotate(0deg)';
        } else {
            container.style.maxHeight = '0px';
            icon.style.transform = 'rotate(-180deg)';
        }
    }
    
    document.querySelectorAll('#filterForm input[type="date"], #filterForm select').forEach(el => {
        el.addEventListener('change', () => {
             document.getElementById('filterForm').submit();
        });
    });

    function openModal(id) {
        const m = document.getElementById(id);
        if (m) m.style.display = 'flex';
    }

    function closeModal(id) {
        const m = document.getElementById(id);
        if (m) m.style.display = 'none';
    }

    async function viewDetails(id) {
        openModal('bookingDetailsModal');
        const content = document.getElementById('bookingDetailsContent');
        content.innerHTML = '<div class="text-center py-12 text-gray-500"><i class="fas fa-circle-notch fa-spin text-2xl mb-2"></i><p>Memuat data booking...</p></div>';
        
        try {
            const response = await fetch(`/booking/${id}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            });
            if (!response.ok) throw new Error('Network fail');
            content.innerHTML = await response.text();
        } catch (error) {
            content.innerHTML = `<div class="p-6 text-center text-red-500 font-bold"><i class="fas fa-times-circle mr-1"></i> Gagal memuat data.</div>`;
        }
    }

    function openCompleteBookingModal(id, code, customer, total, dp, dpMethod, finalMethod) {
        const form = document.getElementById('completeBookingForm');
        form.action = `/booking/${id}/mark-as-done`;

        const formatRp = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, num));
        const remaining = Math.max(0, total - dp);

        document.getElementById('completeModalCode').textContent = code;
        document.getElementById('completeModalCustomer').textContent = customer;
        document.getElementById('completeModalTotal').textContent = formatRp(total);
        document.getElementById('completeModalDpAmount').textContent = formatRp(dp);
        document.getElementById('completeModalDpMethod').textContent = dp > 0
            ? 'Metode: ' + (dpMethod || 'Cash')
            : 'Belum ada pembayaran DP';
        document.getElementById('completeModalRemainingAmount').textContent = formatRp(remaining);

        const selectMethod = document.getElementById('completeModalFinalMethod');
        // Prioritas: metode pelunasan yang sudah tersimpan -> metode DP (jika DP benar-benar dibayar) -> Cash.
        // Untuk DP 0, jangan memakai metode dari booking karena pembayaran baru terjadi saat pelunasan.
        let normalizedFinal = 'Cash';
        if (['Cash', 'Transfer', 'QRIS'].includes(finalMethod)) {
            normalizedFinal = finalMethod;
        } else if (dp > 0 && ['Cash', 'Transfer', 'QRIS'].includes(dpMethod)) {
            normalizedFinal = dpMethod;
        }
        selectMethod.value = normalizedFinal;

        const remainingSection = document.getElementById('completeModalRemainingSection');
        const alreadyPaidNote = document.getElementById('completeModalAlreadyPaidNote');
        if (remaining > 0) {
            remainingSection.style.display = 'block';
            alreadyPaidNote.style.display = 'none';
            selectMethod.disabled = false;
        } else {
            remainingSection.style.display = 'none';
            alreadyPaidNote.style.display = 'block';
            selectMethod.disabled = true;
        }

        openModal('completeBookingModal');
    }

    function openBookingReceipt(url) {
        const iframe = document.getElementById('receiptIframe');
        if (iframe) iframe.src = url;
        openModal('receiptModal');
    }

    @if(session('receipt_url'))
        window.addEventListener('load', () => {
             openBookingReceipt("{{ session('receipt_url') }}");
        });
    @endif

    function closeReceiptAndRefresh() {
        closeModal('receiptModal');
        window.location.reload();
    }
</script>
@endpush