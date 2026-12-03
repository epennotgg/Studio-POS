@extends('layouts.app')

@section('title', 'Riwayat Transaksi')
@section('page-title', 'Riwayat Transaksi')

@section('header-actions')
    @if(Auth::user()->role === 'admin')
        <div class="flex gap-2">
            <button type="button" class="btn btn-primary inline-flex items-center gap-1.5" onclick="openModal('financialExportModal')">
                <i class="fas fa-file-invoice-dollar"></i> Laporan 3 Bulan
            </button>
            <button type="button" class="btn btn-success inline-flex items-center gap-1.5" id="exportBtn" onclick="openModal('financialExport1MonthModal')">
                <i class="fas fa-file-invoice-dollar"></i> Laporan 1 Bulan
            </button>
        </div>
    @endif
@endsection

@section('content')
<div class="card mb-6">
    <div class="card-header flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">Filter Transaksi</h3>
        <button type="button" class="btn btn-secondary" id="toggleFilterBtn" onclick="toggleFilter()">
            <i class="fas fa-chevron-up mr-1"></i> <span id="filterToggleText">Sembunyikan Filter</span>
        </button>
    </div>
    <div class="card-body" id="filterFormContainer">
        <form method="GET" action="{{ route('transaction.history') }}" id="filterForm">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
                <div class="form-group">
                    <label class="form-label">Cari Transaksi</label>
                    <input type="text" name="search" class="form-control" placeholder="Invoice / Nama / HP..." value="{{ request('search') }}">
                </div>

                <div class="form-group">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                </div>

                <div class="form-group">
                    <label class="form-label">Tanggal Akhir</label>
                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                </div>

                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="all" {{ request('status') == 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Lunas</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Dibatalkan
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Tipe Pelanggan</label>
                    <select name="customer_type" class="form-control">
                        <option value="all" {{ request('customer_type') == 'all' ? 'selected' : '' }}>Semua Tipe</option>
                        <option value="umum" {{ request('customer_type') == 'umum' ? 'selected' : '' }}>Umum</option>
                        <option value="agen1" {{ request('customer_type') == 'agen1' ? 'selected' : '' }}>Agen Reseller
                        </option>
                        <option value="agen2" {{ request('customer_type') == 'agen2' ? 'selected' : '' }}>Agen Grosir
                        </option>
                    </select>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search mr-1"></i> Terapkan Filter
                </button>
                <a href="{{ route('transaction.history') }}" class="btn btn-warning">
                    <i class="fas fa-redo mr-1"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

@if(Auth::user()->role === 'admin')
    <!-- Ringkasan Statistik Filter Aktif -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fas fa-filter text-blue-600 dark:text-blue-400"></i>
                Ringkasan Statistik (Hasil Filter)
            </h3>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-200 dark:border-blue-700">
                <i class="fas fa-calendar-alt mr-1.5 text-[10px]"></i> {{ $filterPeriodLabel ?? 'Bulan Ini' }}
            </span>
        </div>
        @if(!empty($filteredMargin) && $filteredMargin > 0)
            <div class="text-xs text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 px-3 py-1 rounded-md border border-gray-200 dark:border-gray-700">
                Est. Total Margin Keuntungan: <strong class="text-green-600 dark:text-green-400 font-bold ml-1">Rp {{ number_format($filteredMargin, 0, ',', '.') }}</strong>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 lg:gap-6 mb-6">
        <div class="card">
            <div class="card-body">
                <h3 class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Total Transaksi</h3>
                <div class="mt-2">
                    <div class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $transactions->total() }}</div>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Total invoice sesuai filter</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Total Pendapatan</h3>
                <div class="mt-2">
                    <div class="text-3xl font-bold text-gray-900 dark:text-gray-100">Rp
                        {{ number_format($totalRevenue ?? $transactions->sum('total_amount'), 0, ',', '.') }}</div>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Pemasukan (Lunas + DP Pending)</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Rata-rata Transaksi</h3>
                <div class="mt-2">
                    <div class="text-3xl font-bold text-gray-900 dark:text-gray-100">Rp
                        {{ number_format($averageTransaction ?? $transactions->avg('total_amount') ?? 0, 0, ',', '.') }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Rata-rata per transaksi valid</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Transaksi Pending</h3>
                <div class="mt-2">
                    <div class="text-3xl font-bold text-yellow-600 dark:text-yellow-400">{{ $pendingTransactionsCount ?? 0 }}</div>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Belum lunas pada filter ini</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Metode Pembayaran</h3>
                <div class="mt-2">
                    <div class="text-3xl font-bold text-gray-900 dark:text-gray-100 flex items-baseline gap-1.5">
                        <span>{{ ($paymentMethodCounts['Cash'] ?? 0) + ($paymentMethodCounts['Transfer'] ?? 0) + ($paymentMethodCounts['QRIS'] ?? 0) }}</span>
                        <span class="text-xs font-normal text-gray-500 dark:text-gray-400">kali bayar</span>
                    </div>
                    <div class="mt-2 space-y-1 text-xs">
                        <div class="flex items-center justify-between text-gray-600 dark:text-gray-300">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-block w-2.5 h-2.5 rounded-full shrink-0 bg-green-500" style="background-color: #10b981;"></span> Tunai:
                            </span>
                            <span class="font-bold text-gray-800 dark:text-gray-200">
                                {{ $paymentMethodCounts['Cash'] ?? 0 }} <span class="font-normal text-[11px] text-gray-500 dark:text-gray-400">(Rp {{ number_format($paymentMethodTotals['Cash'] ?? 0, 0, ',', '.') }})</span>
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-gray-600 dark:text-gray-300">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-block w-2.5 h-2.5 rounded-full shrink-0 bg-blue-600" style="background-color: #3b82f6;"></span> Transfer:
                            </span>
                            <span class="font-bold text-gray-800 dark:text-gray-200">
                                {{ $paymentMethodCounts['Transfer'] ?? 0 }} <span class="font-normal text-[11px] text-gray-500 dark:text-gray-400">(Rp {{ number_format($paymentMethodTotals['Transfer'] ?? 0, 0, ',', '.') }})</span>
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-gray-600 dark:text-gray-300">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="inline-block w-2.5 h-2.5 rounded-full shrink-0 bg-amber-500" style="background-color: #f59e0b;"></span> QRIS:
                            </span>
                            <span class="font-bold text-gray-800 dark:text-gray-200">
                                {{ $paymentMethodCounts['QRIS'] ?? 0 }} <span class="font-normal text-[11px] text-gray-500 dark:text-gray-400">(Rp {{ number_format($paymentMethodTotals['QRIS'] ?? 0, 0, ',', '.') }})</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Omset Section -->
    <div class="card mb-6">
        <div class="card-header">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Statistik Omset</h3>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Omset 7 Hari Terakhir -->
                <div
                    class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20 rounded-lg p-6 border border-blue-200 dark:border-blue-700/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-blue-800 dark:text-blue-300 uppercase tracking-wider">
                                Omset 7 Hari</h3>
                            <div class="mt-2">
                                <div class="text-3xl font-bold text-blue-900 dark:text-blue-200">Rp
                                    {{ number_format($weeklyRevenue ?? 0, 0, ',', '.') }}</div>
                                <p class="mt-1 text-sm text-blue-700 dark:text-blue-300">
                                    {{ $weeklyStartDate ?? 'Hari ini' }} - {{ $weeklyEndDate ?? '7 hari lalu' }}
                                </p>
                            </div>
                        </div>
                        <div class="text-blue-500 dark:text-blue-400">
                            <i class="fas fa-calendar-week text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 text-sm text-blue-700 dark:text-blue-300">
                        <div class="flex justify-between">
                            <span class="dark:text-blue-200">Transaksi:</span>
                            <span class="font-semibold dark:text-blue-100">{{ $weeklyTransactionCount ?? 0 }}</span>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span class="dark:text-blue-200">Rata-rata:</span>
                            <span class="font-semibold dark:text-blue-100">Rp
                                {{ number_format($weeklyAverage ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span class="dark:text-blue-200">Margin:</span>
                            <span class="font-semibold dark:text-blue-100">Rp
                                {{ number_format($weeklyMargin ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Omset Bulan Ini (1-31) -->
                <div
                    class="bg-gradient-to-r from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20 rounded-lg p-6 border border-green-200 dark:border-green-700/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-green-800 dark:text-green-300 uppercase tracking-wider">
                                Omset Bulan Ini</h3>
                            <div class="mt-2">
                                <div class="text-3xl font-bold text-green-900 dark:text-green-200">Rp
                                    {{ number_format($monthlyRevenue ?? 0, 0, ',', '.') }}</div>
                                <p class="mt-1 text-sm text-green-700 dark:text-green-300">
                                    {{ $monthlyPeriod ?? '1' }} - {{ date('d/m/Y') }}
                                </p>
                            </div>
                        </div>
                        <div class="text-green-500 dark:text-green-400">
                            <i class="fas fa-calendar-alt text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 text-sm text-green-700 dark:text-green-300">
                        <div class="flex justify-between">
                            <span class="dark:text-green-200">Transaksi:</span>
                            <span class="font-semibold dark:text-green-100">{{ $monthlyTransactionCount ?? 0 }}</span>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span class="dark:text-green-200">Rata-rata:</span>
                            <span class="font-semibold dark:text-green-100">Rp
                                {{ number_format($monthlyAverage ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span class="dark:text-green-200">Margin:</span>
                            <span class="font-semibold dark:text-green-100">Rp
                                {{ number_format($monthlyMargin ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Omset 30 Hari Terakhir -->
                <div
                    class="bg-gradient-to-r from-purple-50 to-purple-100 dark:from-purple-900/20 dark:to-purple-800/20 rounded-lg p-6 border border-purple-200 dark:border-purple-700/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-purple-800 dark:text-purple-300 uppercase tracking-wider">
                                Omset 30 Hari</h3>
                            <div class="mt-2">
                                <div class="text-3xl font-bold text-purple-900 dark:text-purple-200">Rp
                                    {{ number_format($last30DaysRevenue ?? 0, 0, ',', '.') }}</div>
                                <p class="mt-1 text-sm text-purple-700 dark:text-purple-300">
                                    {{ $last30DaysStartDateFormatted ?? 'Hari ini' }} -
                                    {{ $last30DaysEndDateFormatted ?? '30 hari lalu' }}
                                </p>
                            </div>
                        </div>
                        <div class="text-purple-500 dark:text-purple-400">
                            <i class="fas fa-chart-line text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 text-sm text-purple-700 dark:text-purple-300">
                        <div class="flex justify-between">
                            <span class="dark:text-purple-200">Transaksi:</span>
                            <span class="font-semibold dark:text-purple-100">{{ $last30DaysTransactionCount ?? 0 }}</span>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span class="dark:text-purple-200">Rata-rata:</span>
                            <span class="font-semibold dark:text-purple-100">Rp
                                {{ number_format($last30DaysAverage ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span class="dark:text-purple-200">Margin:</span>
                            <span class="font-semibold dark:text-purple-100">Rp
                                {{ number_format($last30DaysMargin ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue Breakdown (Graphical Charts - 3 Months Comparison + Current Month Details) -->
            @php
                // 1. Bar Chart Data: 3 Bulan Terakhir (2 Bulan Lalu, Bulan Lalu, Bulan Ini)
                $m0Paid = (float) ($twoMonthsAgoPaid ?? 0);
                $m0DP = (float) ($twoMonthsAgoDP ?? 0);
                $m0Total = $m0Paid + $m0DP;
                $m0PaidPct = $m0Total > 0 ? ($m0Paid / $m0Total) * 100 : 0;
                $m0DPPct = $m0Total > 0 ? ($m0DP / $m0Total) * 100 : 0;

                $mAPaid = (float) ($lastMonthPaid ?? 0);
                $mADP = (float) ($lastMonthDP ?? 0);
                $mATotal = $mAPaid + $mADP;
                $mAPaidPct = $mATotal > 0 ? ($mAPaid / $mATotal) * 100 : 0;
                $mADPPct = $mATotal > 0 ? ($mADP / $mATotal) * 100 : 0;

                $mBPaid = (float) ($currentMonthPaid ?? 0);
                $mBDP = (float) ($currentMonthDP ?? 0);
                $mBTotal = $mBPaid + $mBDP;
                $mBPaidPct = $mBTotal > 0 ? ($mBPaid / $mBTotal) * 100 : 0;
                $mBDPPct = $mBTotal > 0 ? ($mBDP / $mBTotal) * 100 : 0;

                $maxBarValue = max($m0Paid, $m0DP, $mAPaid, $mADP, $mBPaid, $mBDP, $m0Total, $mATotal, $mBTotal, 1);

                $formatShortRp = function(float $val) {
                    if ($val >= 1000000) {
                        return number_format($val / 1000000, 1, ',', '.') . 'jt';
                    }
                    if ($val >= 1000) {
                        return number_format($val / 1000, 0, ',', '.') . 'rb';
                    }
                    return (string) round($val);
                };

                // Helper for 2D SVG Pie Chart Slices
                $buildPieSlices = function(array $items) {
                    $total = array_sum(array_column($items, 'value'));
                    $cum = 0.0;
                    $slices = [];
                    foreach ($items as $item) {
                        $val = max(0, (float) $item['value']);
                        $pct = $total > 0 ? ($val / $total) * 100 : 0;
                        $fraction = $total > 0 ? ($val / $total) : 0;
                        $startAngle = $cum * 2 * M_PI - (M_PI / 2);
                        $cum += $fraction;
                        $endAngle = $cum * 2 * M_PI - (M_PI / 2);

                        $x1 = cos($startAngle);
                        $y1 = sin($startAngle);
                        $x2 = cos($endAngle);
                        $y2 = sin($endAngle);
                        $largeArc = $fraction > 0.5 ? 1 : 0;

                        $slices[] = [
                            'label' => $item['label'],
                            'value' => $val,
                            'pct' => $pct,
                            'fraction' => $fraction,
                            'color' => $item['color'],
                            'path' => sprintf('M 0 0 L %.5f %.5f A 1 1 0 %d 1 %.5f %.5f Z', $x1, $y1, $largeArc, $x2, $y2),
                        ];
                    }
                    return ['total' => $total, 'slices' => $slices];
                };

                // 2. Build 3-Month Pie Charts for Tipe Pelanggan
                $custMonthsRaw = $customerThreeMonths ?? [
                    'two_months_ago' => ['label' => $twoMonthsAgoLabel ?? '2 Bln Lalu', 'umum' => 0, 'agen1' => 0, 'agen2' => 0],
                    'last_month' => ['label' => $lastMonthLabel ?? 'Bln Lalu', 'umum' => 0, 'agen1' => 0, 'agen2' => 0],
                    'current_month' => ['label' => $currentMonthLabel ?? 'Bln Ini', 'umum' => $generalRevenue ?? 0, 'agen1' => $agent1Revenue ?? 0, 'agen2' => $agent2Revenue ?? 0],
                ];
                $customerPies3M = [];
                foreach (['two_months_ago', 'last_month', 'current_month'] as $mKey) {
                    $mRow = $custMonthsRaw[$mKey] ?? ['label' => '-', 'umum' => 0, 'agen1' => 0, 'agen2' => 0];
                    $customerPies3M[$mKey] = [
                        'label' => $mRow['label'],
                        'is_current' => $mKey === 'current_month',
                        'pie' => $buildPieSlices([
                            ['label' => 'Umum', 'value' => $mRow['umum'] ?? 0, 'color' => '#10B981'],
                            ['label' => 'Agen Reseller', 'value' => $mRow['agen1'] ?? 0, 'color' => '#3B82F6'],
                            ['label' => 'Agen Grosir', 'value' => $mRow['agen2'] ?? 0, 'color' => '#F59E0B'],
                        ]),
                    ];
                }
                $customerCurrentPie = $customerPies3M['current_month']['pie'];

                // 3. Build 3-Month Pie Charts for Metode Bayar
                $payMonthsRaw = $paymentThreeMonths ?? [
                    'two_months_ago' => ['label' => $twoMonthsAgoLabel ?? '2 Bln Lalu', 'cash' => 0, 'transfer' => 0, 'qris' => 0],
                    'last_month' => ['label' => $lastMonthLabel ?? 'Bln Lalu', 'cash' => 0, 'transfer' => 0, 'qris' => 0],
                    'current_month' => ['label' => $currentMonthLabel ?? 'Bln Ini', 'cash' => $cashRevenue ?? 0, 'transfer' => $transferRevenue ?? 0, 'qris' => $qrisRevenue ?? 0],
                ];
                $paymentPies3M = [];
                foreach (['two_months_ago', 'last_month', 'current_month'] as $mKey) {
                    $mRow = $payMonthsRaw[$mKey] ?? ['label' => '-', 'cash' => 0, 'transfer' => 0, 'qris' => 0];
                    $paymentPies3M[$mKey] = [
                        'label' => $mRow['label'],
                        'is_current' => $mKey === 'current_month',
                        'pie' => $buildPieSlices([
                            ['label' => 'Tunai', 'value' => $mRow['cash'] ?? 0, 'color' => '#10B981'],
                            ['label' => 'Transfer', 'value' => $mRow['transfer'] ?? 0, 'color' => '#3B82F6'],
                            ['label' => 'QRIS', 'value' => $mRow['qris'] ?? 0, 'color' => '#F59E0B'],
                        ]),
                    ];
                }
                $paymentCurrentPie = $paymentPies3M['current_month']['pie'];
            @endphp
            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- ==================== CARD 1: BREAKDOWN STATUS (3 BULAN BAR CHART) ==================== -->
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                <i class="fas fa-chart-bar text-indigo-500 mr-1.5"></i>Breakdown Status (3 Bulan)
                            </h4>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full @if(($dpProfitPercentage ?? 0) >= 0) bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300 @else bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300 @endif">
                                @if(($dpProfitPercentage ?? 0) >= 0)+@endif{{ number_format($dpProfitPercentage ?? 0, 1) }}% vs {{ $lastMonthLabel ?? 'Bulan Lalu' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">
                            Perbandingan <strong>{{ $twoMonthsAgoLabel ?? '2 Bln Lalu' }}</strong>, <strong>{{ $lastMonthLabel ?? 'Bulan Lalu' }}</strong> &amp; <strong>{{ $currentMonthLabel ?? 'Bulan Ini' }}</strong>
                        </p>

                        <!-- 2D Vertical Bar Chart (3 Bulan Terakhir) -->
                        <div class="bg-gray-50 dark:bg-gray-900/50 rounded-lg p-3 border border-gray-100 dark:border-gray-700/60">
                            <div class="grid grid-cols-3 gap-2 items-end h-28 pt-4 px-1 border-b border-gray-300 dark:border-gray-600">
                                <!-- Bulan 1 (2 Bulan Lalu) -->
                                <div class="flex flex-col items-center h-full justify-end">
                                    <div class="w-full flex items-end justify-center gap-1.5 h-full">
                                        @php
                                            $h0Paid = $maxBarValue > 0 ? max(($m0Paid > 0 ? 8 : 2), round(($m0Paid / $maxBarValue) * 100)) : 2;
                                            $h0DP = $maxBarValue > 0 ? max(($m0DP > 0 ? 8 : 2), round(($m0DP / $maxBarValue) * 100)) : 2;
                                        @endphp
                                        <div class="flex flex-col items-center justify-end h-full w-6 group relative">
                                            <span class="text-[8px] font-semibold text-green-600 dark:text-green-400 mb-0.5 truncate max-w-[40px]">
                                                {{ $formatShortRp($m0Paid) }}
                                            </span>
                                            <div class="w-full bg-green-500/80 dark:bg-green-500/80 rounded-t transition-all duration-200 hover:brightness-110 cursor-pointer"
                                                style="height: {{ $h0Paid }}%;"
                                                data-chart-tooltip="1"
                                                data-chart-period="{{ $twoMonthsAgoLabel ?? '2 Bulan Lalu' }}"
                                                data-chart-label="Status: Lunas"
                                                data-chart-value="Rp {{ number_format($m0Paid, 0, ',', '.') }}"
                                                data-chart-pct="{{ number_format($m0PaidPct, 1) }}%"
                                                data-chart-color="#10B981"
                                                title="{{ $twoMonthsAgoLabel ?? '2 Bulan Lalu' }} - Lunas: Rp {{ number_format($m0Paid, 0, ',', '.') }} ({{ number_format($m0PaidPct, 1) }}%)"></div>
                                        </div>
                                        <div class="flex flex-col items-center justify-end h-full w-6 group relative">
                                            <span class="text-[8px] font-semibold text-amber-600 dark:text-amber-400 mb-0.5 truncate max-w-[40px]">
                                                {{ $formatShortRp($m0DP) }}
                                            </span>
                                            <div class="w-full bg-amber-400/80 dark:bg-amber-500/80 rounded-t transition-all duration-200 hover:brightness-110 cursor-pointer"
                                                style="height: {{ $h0DP }}%;"
                                                data-chart-tooltip="1"
                                                data-chart-period="{{ $twoMonthsAgoLabel ?? '2 Bulan Lalu' }}"
                                                data-chart-label="Status: DP / Pending"
                                                data-chart-value="Rp {{ number_format($m0DP, 0, ',', '.') }}"
                                                data-chart-pct="{{ number_format($m0DPPct, 1) }}%"
                                                data-chart-color="#F59E0B"
                                                title="{{ $twoMonthsAgoLabel ?? '2 Bulan Lalu' }} - DP/Pending: Rp {{ number_format($m0DP, 0, ',', '.') }} ({{ number_format($m0DPPct, 1) }}%)"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bulan 2 (Bulan Lalu) -->
                                <div class="flex flex-col items-center h-full justify-end">
                                    <div class="w-full flex items-end justify-center gap-1.5 h-full">
                                        @php
                                            $hAPaid = $maxBarValue > 0 ? max(($mAPaid > 0 ? 8 : 2), round(($mAPaid / $maxBarValue) * 100)) : 2;
                                            $hADP = $maxBarValue > 0 ? max(($mADP > 0 ? 8 : 2), round(($mADP / $maxBarValue) * 100)) : 2;
                                        @endphp
                                        <div class="flex flex-col items-center justify-end h-full w-6 group relative">
                                            <span class="text-[8px] font-semibold text-green-600 dark:text-green-400 mb-0.5 truncate max-w-[40px]">
                                                {{ $formatShortRp($mAPaid) }}
                                            </span>
                                            <div class="w-full bg-green-500 dark:bg-green-500 rounded-t transition-all duration-200 hover:brightness-110 cursor-pointer"
                                                style="height: {{ $hAPaid }}%;"
                                                data-chart-tooltip="1"
                                                data-chart-period="{{ $lastMonthLabel ?? 'Bulan Lalu' }}"
                                                data-chart-label="Status: Lunas"
                                                data-chart-value="Rp {{ number_format($mAPaid, 0, ',', '.') }}"
                                                data-chart-pct="{{ number_format($mAPaidPct, 1) }}%"
                                                data-chart-color="#10B981"
                                                title="{{ $lastMonthLabel ?? 'Bulan Lalu' }} - Lunas: Rp {{ number_format($mAPaid, 0, ',', '.') }} ({{ number_format($mAPaidPct, 1) }}%)"></div>
                                        </div>
                                        <div class="flex flex-col items-center justify-end h-full w-6 group relative">
                                            <span class="text-[8px] font-semibold text-amber-600 dark:text-amber-400 mb-0.5 truncate max-w-[40px]">
                                                {{ $formatShortRp($mADP) }}
                                            </span>
                                            <div class="w-full bg-amber-400 dark:bg-amber-500 rounded-t transition-all duration-200 hover:brightness-110 cursor-pointer"
                                                style="height: {{ $hADP }}%;"
                                                data-chart-tooltip="1"
                                                data-chart-period="{{ $lastMonthLabel ?? 'Bulan Lalu' }}"
                                                data-chart-label="Status: DP / Pending"
                                                data-chart-value="Rp {{ number_format($mADP, 0, ',', '.') }}"
                                                data-chart-pct="{{ number_format($mADPPct, 1) }}%"
                                                data-chart-color="#F59E0B"
                                                title="{{ $lastMonthLabel ?? 'Bulan Lalu' }} - DP/Pending: Rp {{ number_format($mADP, 0, ',', '.') }} ({{ number_format($mADPPct, 1) }}%)"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bulan 3 (Bulan Ini) -->
                                <div class="flex flex-col items-center h-full justify-end">
                                    <div class="w-full flex items-end justify-center gap-1.5 h-full">
                                        @php
                                            $hBPaid = $maxBarValue > 0 ? max(($mBPaid > 0 ? 8 : 2), round(($mBPaid / $maxBarValue) * 100)) : 2;
                                            $hBDP = $maxBarValue > 0 ? max(($mBDP > 0 ? 8 : 2), round(($mBDP / $maxBarValue) * 100)) : 2;
                                        @endphp
                                        <div class="flex flex-col items-center justify-end h-full w-6 group relative">
                                            <span class="text-[8px] font-semibold text-green-600 dark:text-green-400 mb-0.5 truncate max-w-[40px]">
                                                {{ $formatShortRp($mBPaid) }}
                                            </span>
                                            <div class="w-full bg-green-600 dark:bg-green-400 rounded-t transition-all duration-200 hover:brightness-110 cursor-pointer"
                                                style="height: {{ $hBPaid }}%;"
                                                data-chart-tooltip="1"
                                                data-chart-period="{{ $currentMonthLabel ?? 'Bulan Ini' }}"
                                                data-chart-label="Status: Lunas"
                                                data-chart-value="Rp {{ number_format($mBPaid, 0, ',', '.') }}"
                                                data-chart-pct="{{ number_format($mBPaidPct, 1) }}%"
                                                data-chart-color="#10B981"
                                                title="{{ $currentMonthLabel ?? 'Bulan Ini' }} - Lunas: Rp {{ number_format($mBPaid, 0, ',', '.') }} ({{ number_format($mBPaidPct, 1) }}%)"></div>
                                        </div>
                                        <div class="flex flex-col items-center justify-end h-full w-6 group relative">
                                            <span class="text-[8px] font-semibold text-amber-600 dark:text-amber-400 mb-0.5 truncate max-w-[40px]">
                                                {{ $formatShortRp($mBDP) }}
                                            </span>
                                            <div class="w-full bg-amber-500 dark:bg-amber-400 rounded-t transition-all duration-200 hover:brightness-110 cursor-pointer"
                                                style="height: {{ $hBDP }}%;"
                                                data-chart-tooltip="1"
                                                data-chart-period="{{ $currentMonthLabel ?? 'Bulan Ini' }}"
                                                data-chart-label="Status: DP / Pending"
                                                data-chart-value="Rp {{ number_format($mBDP, 0, ',', '.') }}"
                                                data-chart-pct="{{ number_format($mBDPPct, 1) }}%"
                                                data-chart-color="#F59E0B"
                                                title="{{ $currentMonthLabel ?? 'Bulan Ini' }} - DP/Pending: Rp {{ number_format($mBDP, 0, ',', '.') }} ({{ number_format($mBDPPct, 1) }}%)"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- X-Axis Labels (3 Bulan Terakhir) -->
                            <div class="grid grid-cols-3 gap-1.5 pt-1.5 text-center">
                                <div>
                                    <div class="text-[10px] font-bold text-gray-600 dark:text-gray-300">{{ $twoMonthsAgoLabel ?? '2 Bln Lalu' }}</div>
                                    <div class="text-[9px] text-gray-500 dark:text-gray-400">Rp {{ number_format($m0Total, 0, ',', '.') }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-gray-700 dark:text-gray-200">{{ $lastMonthLabel ?? 'Bln Lalu' }}</div>
                                    <div class="text-[9px] text-gray-500 dark:text-gray-400">Rp {{ number_format($mATotal, 0, ',', '.') }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">{{ $currentMonthLabel ?? 'Bln Ini' }}</div>
                                    <div class="text-[9px] text-gray-500 dark:text-gray-400">Rp {{ number_format($mBTotal, 0, ',', '.') }}</div>
                                </div>
                            </div>

                            <!-- Bar Legend -->
                            <div class="flex items-center justify-center gap-4 mt-2 pt-2 border-t border-gray-200/70 dark:border-gray-700/70 text-[10px]">
                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300">
                                    <span class="w-2 h-2 rounded-sm bg-green-500 inline-block"></span> Lunas
                                </span>
                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300">
                                    <span class="w-2 h-2 rounded-sm bg-amber-400 inline-block"></span> DP/Pending
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Data Keterangan Bulan Ini -->
                    <div class="mt-3 pt-2.5 border-t border-gray-100 dark:border-gray-700 space-y-1.5 text-xs">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                            Rincian Bulan Ini ({{ $currentMonthLabel ?? 'Bulan Ini' }})
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-green-500 inline-block flex-shrink-0"></span>
                                <span class="text-gray-600 dark:text-gray-300">Lunas</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-[11px] font-bold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">
                                    {{ number_format($mBPaidPct, 1) }}%
                                </span>
                                <span class="font-semibold text-green-600 dark:text-green-400">Rp {{ number_format($mBPaid, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block flex-shrink-0"></span>
                                <span class="text-gray-600 dark:text-gray-300">Uang DP/Pending</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-[11px] font-bold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">
                                    {{ number_format($mBDPPct, 1) }}%
                                </span>
                                <span class="font-semibold text-yellow-600 dark:text-yellow-400">Rp {{ number_format($mBDP, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==================== CARD 2: BREAKDOWN TIPE PELANGGAN (3 BULAN 2D PIE CHARTS) ==================== -->
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                <i class="fas fa-chart-pie text-blue-500 mr-1.5"></i>Breakdown Tipe Pelanggan (3 Bulan)
                            </h4>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">
                            Perbandingan <strong>{{ $twoMonthsAgoLabel ?? '2 Bln Lalu' }}</strong>, <strong>{{ $lastMonthLabel ?? 'Bulan Lalu' }}</strong> &amp; <strong>{{ $currentMonthLabel ?? 'Bulan Ini' }}</strong>
                        </p>

                        <!-- 3-Month 2D Pie Charts Grid -->
                        <div class="bg-gray-50 dark:bg-gray-900/50 rounded-lg p-3 border border-gray-100 dark:border-gray-700/60">
                            <div class="grid grid-cols-3 gap-2 items-center pb-2.5 border-b border-gray-300 dark:border-gray-600">
                                @foreach($customerPies3M as $mPieItem)
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="relative w-20 h-20 sm:w-24 sm:h-24">
                                            @if($mPieItem['pie']['total'] > 0)
                                                <svg viewBox="-1.05 -1.05 2.1 2.1" class="w-full h-full drop-shadow-sm">
                                                    @foreach($mPieItem['pie']['slices'] as $slice)
                                                        @if($slice['fraction'] >= 0.9999)
                                                            <circle cx="0" cy="0" r="1" fill="{{ $slice['color'] }}"
                                                                class="hover:brightness-110 transition-all cursor-pointer"
                                                                data-chart-tooltip="1"
                                                                data-chart-period="{{ $mPieItem['label'] }}"
                                                                data-chart-label="Pelanggan: {{ $slice['label'] }}"
                                                                data-chart-value="Rp {{ number_format($slice['value'], 0, ',', '.') }}"
                                                                data-chart-pct="{{ number_format($slice['pct'], 1) }}%"
                                                                data-chart-color="{{ $slice['color'] }}">
                                                                <title>{{ $mPieItem['label'] }} - {{ $slice['label'] }}: {{ number_format($slice['pct'], 1) }}% (Rp {{ number_format($slice['value'], 0, ',', '.') }})</title>
                                                            </circle>
                                                        @elseif($slice['fraction'] > 0)
                                                            <path d="{{ $slice['path'] }}" fill="{{ $slice['color'] }}" stroke="#ffffff" stroke-width="0.03"
                                                                class="dark:stroke-gray-800 hover:brightness-110 transition-all cursor-pointer"
                                                                data-chart-tooltip="1"
                                                                data-chart-period="{{ $mPieItem['label'] }}"
                                                                data-chart-label="Pelanggan: {{ $slice['label'] }}"
                                                                data-chart-value="Rp {{ number_format($slice['value'], 0, ',', '.') }}"
                                                                data-chart-pct="{{ number_format($slice['pct'], 1) }}%"
                                                                data-chart-color="{{ $slice['color'] }}">
                                                                <title>{{ $mPieItem['label'] }} - {{ $slice['label'] }}: {{ number_format($slice['pct'], 1) }}% (Rp {{ number_format($slice['value'], 0, ',', '.') }})</title>
                                                            </path>
                                                        @endif
                                                    @endforeach
                                                </svg>
                                            @else
                                                <div class="w-full h-full rounded-full border-2 border-dashed border-gray-300 dark:border-gray-700 flex items-center justify-center text-[10px] text-gray-400">
                                                    0%
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Month Labels under each Pie Chart -->
                            <div class="grid grid-cols-3 gap-1.5 pt-1.5 text-center">
                                @foreach($customerPies3M as $mPieItem)
                                    <div>
                                        <div class="text-[10px] font-bold {{ $mPieItem['is_current'] ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-700 dark:text-gray-200' }}">
                                            {{ $mPieItem['label'] }}
                                        </div>
                                        <div class="text-[9px] text-gray-500 dark:text-gray-400">
                                            Rp {{ number_format($mPieItem['pie']['total'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Compact Legend -->
                            <div class="flex flex-wrap items-center justify-center gap-3 mt-2 pt-2 border-t border-gray-200/70 dark:border-gray-700/70 text-[10px]">
                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background:#10B981"></span> Umum
                                </span>
                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background:#3B82F6"></span> Reseller
                                </span>
                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background:#F59E0B"></span> Grosir
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Data Keterangan Bulan Ini -->
                    <div class="mt-3 pt-2.5 border-t border-gray-100 dark:border-gray-700 space-y-1.5">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                            Rincian Bulan Ini ({{ $currentMonthLabel ?? 'Bulan Ini' }})
                        </div>
                        @foreach($customerCurrentPie['slices'] as $slice)
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full inline-block flex-shrink-0" style="background-color: {{ $slice['color'] }};"></span>
                                    <span class="text-gray-600 dark:text-gray-300">{{ $slice['label'] }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[11px] font-bold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">
                                        {{ number_format($slice['pct'], 1) }}%
                                    </span>
                                    <span class="font-semibold text-blue-600 dark:text-blue-400">
                                        Rp {{ number_format($slice['value'], 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- ==================== CARD 3: BREAKDOWN METODE BAYAR (3 BULAN 2D PIE CHARTS) ==================== -->
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                <i class="fas fa-chart-pie text-emerald-500 mr-1.5"></i>Breakdown Metode Bayar (3 Bulan)
                            </h4>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">
                            Perbandingan <strong>{{ $twoMonthsAgoLabel ?? '2 Bln Lalu' }}</strong>, <strong>{{ $lastMonthLabel ?? 'Bulan Lalu' }}</strong> &amp; <strong>{{ $currentMonthLabel ?? 'Bulan Ini' }}</strong>
                        </p>

                        <!-- 3-Month 2D Pie Charts Grid -->
                        <div class="bg-gray-50 dark:bg-gray-900/50 rounded-lg p-3 border border-gray-100 dark:border-gray-700/60">
                            <div class="grid grid-cols-3 gap-2 items-center pb-2.5 border-b border-gray-300 dark:border-gray-600">
                                @foreach($paymentPies3M as $mPieItem)
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="relative w-20 h-20 sm:w-24 sm:h-24">
                                            @if($mPieItem['pie']['total'] > 0)
                                                <svg viewBox="-1.05 -1.05 2.1 2.1" class="w-full h-full drop-shadow-sm">
                                                    @foreach($mPieItem['pie']['slices'] as $slice)
                                                        @if($slice['fraction'] >= 0.9999)
                                                            <circle cx="0" cy="0" r="1" fill="{{ $slice['color'] }}"
                                                                class="hover:brightness-110 transition-all cursor-pointer"
                                                                data-chart-tooltip="1"
                                                                data-chart-period="{{ $mPieItem['label'] }}"
                                                                data-chart-label="Metode: {{ $slice['label'] }}"
                                                                data-chart-value="Rp {{ number_format($slice['value'], 0, ',', '.') }}"
                                                                data-chart-pct="{{ number_format($slice['pct'], 1) }}%"
                                                                data-chart-color="{{ $slice['color'] }}">
                                                                <title>{{ $mPieItem['label'] }} - {{ $slice['label'] }}: {{ number_format($slice['pct'], 1) }}% (Rp {{ number_format($slice['value'], 0, ',', '.') }})</title>
                                                            </circle>
                                                        @elseif($slice['fraction'] > 0)
                                                            <path d="{{ $slice['path'] }}" fill="{{ $slice['color'] }}" stroke="#ffffff" stroke-width="0.03"
                                                                class="dark:stroke-gray-800 hover:brightness-110 transition-all cursor-pointer"
                                                                data-chart-tooltip="1"
                                                                data-chart-period="{{ $mPieItem['label'] }}"
                                                                data-chart-label="Metode: {{ $slice['label'] }}"
                                                                data-chart-value="Rp {{ number_format($slice['value'], 0, ',', '.') }}"
                                                                data-chart-pct="{{ number_format($slice['pct'], 1) }}%"
                                                                data-chart-color="{{ $slice['color'] }}">
                                                                <title>{{ $mPieItem['label'] }} - {{ $slice['label'] }}: {{ number_format($slice['pct'], 1) }}% (Rp {{ number_format($slice['value'], 0, ',', '.') }})</title>
                                                            </path>
                                                        @endif
                                                    @endforeach
                                                </svg>
                                            @else
                                                <div class="w-full h-full rounded-full border-2 border-dashed border-gray-300 dark:border-gray-700 flex items-center justify-center text-[10px] text-gray-400">
                                                    0%
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Month Labels under each Pie Chart -->
                            <div class="grid grid-cols-3 gap-1.5 pt-1.5 text-center">
                                @foreach($paymentPies3M as $mPieItem)
                                    <div>
                                        <div class="text-[10px] font-bold {{ $mPieItem['is_current'] ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-700 dark:text-gray-200' }}">
                                            {{ $mPieItem['label'] }}
                                        </div>
                                        <div class="text-[9px] text-gray-500 dark:text-gray-400">
                                            Rp {{ number_format($mPieItem['pie']['total'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Compact Legend -->
                            <div class="flex flex-wrap items-center justify-center gap-3 mt-2 pt-2 border-t border-gray-200/70 dark:border-gray-700/70 text-[10px]">
                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background:#10B981"></span> Tunai
                                </span>
                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background:#3B82F6"></span> Transfer
                                </span>
                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background:#F59E0B"></span> QRIS
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Data Keterangan Bulan Ini -->
                    <div class="mt-3 pt-2.5 border-t border-gray-100 dark:border-gray-700 space-y-1.5">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                            Rincian Bulan Ini ({{ $currentMonthLabel ?? 'Bulan Ini' }})
                        </div>
                        @foreach($paymentCurrentPie['slices'] as $slice)
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full inline-block flex-shrink-0" style="background-color: {{ $slice['color'] }};"></span>
                                    <span class="text-gray-600 dark:text-gray-300">{{ $slice['label'] }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[11px] font-bold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">
                                        {{ number_format($slice['pct'], 1) }}%
                                    </span>
                                    <span class="font-semibold text-blue-600 dark:text-blue-400">
                                        Rp {{ number_format($slice['value'], 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

@php
    $txSortCol = request('sort', '');
    $txSortDir = strtolower((string) request('direction', ''));

    $txSortIcon = function($col) use ($txSortCol, $txSortDir) {
        if ($txSortCol !== $col || !in_array($txSortDir, ['asc', 'desc'])) {
            return '<i class="fas fa-sort text-gray-400 ml-1"></i>';
        }
        return $txSortDir === 'asc'
            ? '<i class="fas fa-sort-up text-blue-600 ml-1"></i>'
            : '<i class="fas fa-sort-down text-blue-600 ml-1"></i>';
    };

    $txSortUrl = function($col) use ($txSortCol, $txSortDir) {
        // Tri-State: default -> asc -> desc -> default
        if ($txSortCol !== $col || !in_array($txSortDir, ['asc', 'desc'])) {
            return request()->fullUrlWithQuery(['sort' => $col, 'direction' => 'asc', 'page' => null]);
        }
        if ($txSortDir === 'asc') {
            return request()->fullUrlWithQuery(['sort' => $col, 'direction' => 'desc', 'page' => null]);
        }
        return request()->fullUrlWithQuery(['sort' => null, 'direction' => null, 'page' => null]);
    };
@endphp

<div class="card bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mb-8">
    <div class="card-header flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Daftar Transaksi</h3>
        <div class="text-sm text-gray-600 dark:text-gray-400 font-medium">
            Menampilkan {{ $transactions->firstItem() ?? 0 }}-{{ $transactions->lastItem() ?? 0 }} dari
            {{ $transactions->total() }} transaksi
        </div>
    </div>
    <div class="card-body p-0">
        @if($transactions->count() > 0)
            <div class="table-responsive">
                <table class="table w-full border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-700/50">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                                <a href="{{ $txSortUrl('invoice_id') }}" class="inline-flex items-center gap-1 hover:text-blue-600 transition-colors">
                                    <span>Invoice ID</span>
                                    {!! $txSortIcon('invoice_id') !!}
                                </a>
                            </th>
                            <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                                <a href="{{ $txSortUrl('created_at') }}" class="inline-flex items-center gap-1 hover:text-blue-600 transition-colors">
                                    <span>Tanggal & Jam</span>
                                    {!! $txSortIcon('created_at') !!}
                                </a>
                            </th>
                            @if(Auth::user()->role === 'admin')
                                <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">Kasir</th>
                            @endif
                            <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                                <a href="{{ $txSortUrl('customer_name') }}" class="inline-flex items-center gap-1 hover:text-blue-600 transition-colors">
                                    <span>Pelanggan</span>
                                    {!! $txSortIcon('customer_name') !!}
                                </a>
                            </th>
                            <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                                <a href="{{ $txSortUrl('customer_type') }}" class="inline-flex items-center gap-1 hover:text-blue-600 transition-colors">
                                    <span>Tipe</span>
                                    {!! $txSortIcon('customer_type') !!}
                                </a>
                            </th>
                            <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                                <a href="{{ $txSortUrl('payment_method') }}" class="inline-flex items-center gap-1 hover:text-blue-600 transition-colors">
                                    <span>Metode Bayar</span>
                                    {!! $txSortIcon('payment_method') !!}
                                </a>
                            </th>
                            <th class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                                <a href="{{ $txSortUrl('total_amount') }}" class="inline-flex items-center justify-end gap-1 hover:text-blue-600 transition-colors w-full">
                                    <span>Total</span>
                                    {!! $txSortIcon('total_amount') !!}
                                </a>
                            </th>
                            @if(Auth::user()->role === 'admin')
                                <th class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-black uppercase text-gray-500 dark:text-gray-400">Margin</th>
                            @endif
                            <th class="whitespace-nowrap px-4 py-3.5 text-left text-xs font-black uppercase text-gray-500 dark:text-gray-400">
                                <a href="{{ $txSortUrl('status') }}" class="inline-flex items-center gap-1 hover:text-blue-600 transition-colors">
                                    <span>Status</span>
                                    {!! $txSortIcon('status') !!}
                                </a>
                            </th>
                            <th class="whitespace-nowrap px-4 py-3.5 text-center text-xs font-black uppercase text-gray-500 dark:text-gray-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($transactions as $transaction)
                            @php
                                $isBookingTx = str_starts_with((string) $transaction->invoice_id, 'INV-BK-');
                                // DP hanya dianggap ada jika uangnya BENAR-BENAR diterima (DP 0 = bayar nanti)
                                $dpAmt = (float) $transaction->down_payment;
                                $hasDp = $dpAmt > 0;
                                $remAmt = max(0, (float) $transaction->total_amount - $dpAmt);
                                $settlementMethodRow = $transaction->getEffectiveSettlementMethod();
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                <td class="px-4 py-3.5 font-semibold text-sm text-blue-600 dark:text-blue-400 whitespace-nowrap">
                                    {{ $transaction->invoice_id }}
                                    @if($isBookingTx)
                                        <span class="block text-[10px] font-bold text-purple-600 dark:text-purple-400 uppercase">Booking Studio</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-sm whitespace-nowrap">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                                @if(Auth::user()->role === 'admin')
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8 flex items-center justify-center rounded-full bg-blue-100 text-blue-800 font-bold text-sm">
                                                {{ strtoupper(substr($transaction->user->name ?? 'S', 0, 1)) }}
                                            </div>
                                            <div class="ml-2">
                                                <div class="text-sm font-medium">
                                                    @if($transaction->user)
                                                        {{ $transaction->user->name }}
                                                    @else
                                                        <span class="text-gray-400 italic">System/Deleted</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-sm text-gray-800 dark:text-gray-100">{{ $transaction->customer_name ?? 'Pelanggan Umum' }}</div>
                                    @if($transaction->customer_phone)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $transaction->customer_phone }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($transaction->customer_type === 'umum')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-badge text-xs font-medium bg-gray-100 text-gray-800">
                                            Umum
                                        </span>
                                    @elseif($transaction->customer_type === 'agen1')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-badge text-xs font-medium bg-blue-100 text-blue-800">
                                            Agen Reseller
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-badge text-xs font-medium bg-purple-100 text-purple-800">
                                            Agen Grosir
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @php
                                        $dpMethodRow = \App\Models\Transaction::normalizePaymentMethod($transaction->payment_method);
                                        $finalMethodRow = $transaction->getSettlementMethod() ?: $dpMethodRow;

                                        $renderMethodBadge = function($method, $prefix = '') {
                                            if ($method === 'Cash') {
                                                return '<span class="inline-flex items-center px-2 py-0.5 rounded-badge text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-money-bill-wave mr-1"></i>' . ($prefix ? $prefix . ': ' : '') . 'Tunai</span>';
                                            } elseif ($method === 'Transfer') {
                                                return '<span class="inline-flex items-center px-2 py-0.5 rounded-badge text-xs font-medium bg-blue-100 text-blue-800"><i class="fas fa-university mr-1"></i>' . ($prefix ? $prefix . ': ' : '') . 'Transfer</span>';
                                            } else {
                                                return '<span class="inline-flex items-center px-2 py-0.5 rounded-badge text-xs font-medium bg-yellow-100 text-yellow-800"><i class="fas fa-qrcode mr-1"></i>' . ($prefix ? $prefix . ': ' : '') . 'QRIS</span>';
                                            }
                                        };
                                    @endphp
                                    @if($hasDp)
                                        <div class="flex flex-col gap-1 items-start">
                                            {!! $renderMethodBadge($dpMethodRow, 'DP') !!}
                                            @if($transaction->status === 'paid')
                                                {!! $renderMethodBadge($finalMethodRow, 'Lunas') !!}
                                            @elseif($transaction->status === 'pending')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-badge text-[11px] font-medium bg-red-50 text-red-600">
                                                    <i class="fas fa-hourglass-half mr-1"></i> Sisa: Belum Lunas
                                                </span>
                                            @endif
                                        </div>
                                    @elseif($transaction->status === 'paid')
                                        {{-- Tanpa DP: seluruh uang masuk lewat metode pelunasan yang dipilih saat klik Lunas --}}
                                        {!! $renderMethodBadge($settlementMethodRow) !!}
                                    @elseif($transaction->status === 'pending')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-badge text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                            <i class="fas fa-wallet mr-1"></i> Belum Bayar
                                        </span>
                                    @else
                                        {!! $renderMethodBadge($dpMethodRow) !!}
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="font-bold text-green-600 text-sm">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</div>
                                    @if($hasDp)
                                        <div class="text-[10px] text-gray-500 mt-0.5">
                                            DP ({{ $dpMethodRow === 'Cash' ? 'Tunai' : $dpMethodRow }}): Rp {{ number_format($dpAmt, 0, ',', '.') }}
                                        </div>
                                        @if($remAmt > 0)
                                            <div class="text-[10px] {{ $transaction->status === 'paid' ? 'text-blue-600 dark:text-blue-400 font-semibold' : 'text-red-500 font-medium' }}">
                                                {{ $transaction->status === 'paid' ? 'Pelunasan (' . ($finalMethodRow === 'Cash' ? 'Tunai' : $finalMethodRow) . ')' : 'Sisa' }}: Rp {{ number_format($remAmt, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @elseif($remAmt > 0 && $transaction->status !== 'cancelled')
                                        <div class="text-[10px] {{ $transaction->status === 'paid' ? 'text-blue-600 dark:text-blue-400 font-semibold' : 'text-red-500 font-medium' }}">
                                            {{ $transaction->status === 'paid'
                                                ? 'Pelunasan (' . ($settlementMethodRow === 'Cash' ? 'Tunai' : $settlementMethodRow) . ')'
                                                : 'Sisa (Belum Bayar)' }}: Rp {{ number_format($remAmt, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                @if(Auth::user()->role === 'admin')
                                    <td class="px-4 py-3.5 text-right font-medium text-blue-600 text-sm whitespace-nowrap">Rp
                                        {{ number_format($transaction->calculated_margin, 0, ',', '.') }}</td>
                                @endif
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($transaction->status === 'paid')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-badge text-xs font-medium bg-green-100 text-green-800">
                                            <i class="fas fa-check-circle mr-1"></i> Lunas
                                        </span>
                                    @elseif($transaction->status === 'pending')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-badge text-xs font-medium bg-yellow-100 text-yellow-800">
                                            <i class="fas fa-clock mr-1"></i> Pending
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-badge text-xs font-medium bg-red-100 text-red-800">
                                            <i class="fas fa-times-circle mr-1"></i> Dibatalkan
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-2">
                                        <button type="button" class="btn btn-warning text-xs py-1.5 px-3 rounded-lg font-bold btn-view-details"
                                            data-id="{{ $transaction->id }}">
                                            <i class="fas fa-eye mr-1"></i> Detail
                                        </button>
                                        <a href="{{ Route::has('transaction.invoice.pdf') ? route('transaction.invoice.pdf', $transaction->id) : url('/transaksi/invoice-pdf/' . $transaction->id) }}"
                                            target="_blank"
                                            class="btn btn-secondary text-xs py-1.5 px-3 rounded-lg font-bold"
                                            title="Buat Invoice PDF & Kirim ke WhatsApp">
                                            <i class="fas fa-file-pdf mr-1"></i> PDF
                                        </a>
                                        @if(in_array($transaction->status, ['paid', 'pending']) && (Auth::user()->role === 'admin' || Auth::id() == $transaction->user_id))
                                            <button type="button" class="btn btn-danger text-xs py-1.5 px-3 rounded-lg font-bold btn-cancel-trans"
                                                data-id="{{ $transaction->id }}">
                                                <i class="fas fa-times-circle mr-1"></i> Batal
                                            </button>
                                        @endif
                                        @if($transaction->status === 'pending' && (Auth::user()->role === 'admin' || Auth::id() == $transaction->user_id))
                                            <button type="button" class="btn btn-success text-xs py-1.5 px-3 rounded-lg font-bold btn-mark-paid"
                                                data-id="{{ $transaction->id }}"
                                                data-invoice="{{ $transaction->invoice_id }}"
                                                data-total="{{ (float)$transaction->total_amount }}"
                                                data-dp="{{ (float)$transaction->down_payment }}"
                                                data-dp-method="{{ $dpMethodRow }}"
                                                data-final-method="{{ $transaction->getSettlementMethod() ?? '' }}">
                                                <i class="fas fa-check-circle mr-1"></i> Lunas
                                            </button>
                                        @endif
                                        @if($transaction->status === 'cancelled' && Auth::user()->role === 'admin' && !$transaction->items->contains('product_id', null))
                                            <button type="button" class="btn btn-primary text-xs py-1.5 px-3 rounded-lg font-bold btn-redo-trans"
                                                data-id="{{ $transaction->id }}">
                                                <i class="fas fa-undo mr-1"></i> Redo
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row justify-between items-center gap-4 text-sm">
                <div class="text-gray-500 dark:text-gray-400 font-medium">
                    Melihat {{ $transactions->firstItem() ?? 0 }}-{{ $transactions->lastItem() ?? 0 }} dari {{ $transactions->total() }} transaksi
                </div>
                <div class="flex flex-wrap items-center justify-center sm:justify-end gap-3">
                    <form action="{{ route('transaction.history') }}" method="GET" class="flex items-center gap-1.5">
                        @foreach(request()->except('page') as $key => $val)
                            @if(is_array($val))
                                @foreach($val as $arrayVal)
                                    <input type="hidden" name="{{ $key }}[]" value="{{ $arrayVal }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                            @endif
                        @endforeach
                        <label for="txPageInput" class="text-xs font-semibold text-gray-600 dark:text-gray-400">Ke hal:</label>
                        <input type="number" id="txPageInput" name="page" min="1" max="{{ $transactions->lastPage() }}" value="{{ $transactions->currentPage() }}"
                               class="w-14 px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-gray-100 text-center font-bold">
                        <button type="submit" class="btn btn-secondary py-1 px-2.5 text-xs font-bold rounded-lg shadow-sm">Go</button>
                    </form>
                    <div class="pagination">
                        {{ $transactions->links() }}
                    </div>
                </div>
            </div>
        @else
            <div class="text-center py-12 text-gray-600">
                <div class="text-4xl mb-2 opacity-30"><i class="fas fa-chart-bar"></i></div>
                <p class="text-lg font-medium mb-2">Tidak ada transaksi yang ditemukan</p>
                <p class="text-sm">Coba ubah filter pencarian atau mulai transaksi baru di kasir.</p>
                <a href="{{ route('transaction.index') }}" class="btn btn-primary mt-4">
                    <i class="fas fa-cash-register mr-1"></i> Ke Kasir
                </a>
            </div>
        @endif
    </div>
</div>

<!-- Transaction Details Modal -->
<div class="modal" id="transactionDetailsModal">
    <div class="modal-content" style="max-width: 400px; width: 100%;">
        <div class="modal-header">
            <h3 class="text-lg font-semibold text-gray-900">Detail Transaksi</h3>
            <div class="flex gap-2">
                <button type="button" class="btn btn-secondary" onclick="openInvoicePdf()">
                    <i class="fas fa-file-pdf mr-1"></i> PDF
                </button>
                <button type="button" class="btn btn-primary" onclick="printTransactionDetails()">
                    <i class="fas fa-print mr-1"></i> Cetak
                </button>
                <button type="button" onclick="closeModal('transactionDetailsModal')" class="btn btn-danger">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="modal-body" style="padding: 0;">
            <div id="transactionDetailsContent" style="width: 100%;">
                <!-- Details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal" id="receiptModal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3 class="text-lg font-semibold text-gray-900">Struk Transaksi</h3>
            <div class="flex gap-2">
                <button type="button" class="btn btn-primary" onclick="printReceipt()">
                    <i class="fas fa-print mr-1"></i> Cetak
                </button>
                <button type="button" onclick="closeModal('receiptModal')" class="btn btn-danger">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="modal-body">
            <div id="receiptContent">
                <!-- Receipt will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
    // Combine into a single robust script block
    (function () {
        window.exportToExcel = function () {
            // Deprecated: Export 1-Month is now used instead via Modal
        };

        window.viewReceipt = function (receiptUrl) {
            fetch(receiptUrl)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('receiptContent').innerHTML = html;
                    openModal('receiptModal');
                })
                .catch(err => {
                    console.error('Error loading receipt:', err);
                    alert('Gagal memuat struk transaksi');
                });
        };

        window.printReceipt = function () {
            const receiptContent = document.getElementById('receiptContent');
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Cetak Struk</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                        @media print { body { padding: 0; } .no-print { display: none !important; } }
                    </style>
                </head>
                <body>
                    ${receiptContent.innerHTML}
                    <div class="no-print" style="margin-top: 20px; text-align: center;">
                        <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Cetak</button>
                        <button onclick="window.close()" style="padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">Tutup</button>
                    </div>
                </body>
                </html>
            `);
            printWindow.document.close();
        };

        window.directPrintReceipt = function (receiptUrl) {
            const printWindow = window.open(receiptUrl, '_blank');
            printWindow.onload = function () { printWindow.print(); };
        };

        const filterForm = document.getElementById('filterForm');
        if (filterForm) {
            filterForm.addEventListener('submit', function (e) {
                const startDateInput = document.querySelector('input[name="start_date"]');
                const endDateInput = document.querySelector('input[name="end_date"]');
                if (startDateInput && endDateInput && startDateInput.value && endDateInput.value) {
                    if (new Date(startDateInput.value) > new Date(endDateInput.value)) {
                        e.preventDefault();
                        alert('Tanggal mulai tidak boleh melewati tanggal akhir!');
                        startDateInput.focus();
                    }
                }
            });
            document.querySelectorAll('input[type="date"], select[name="status"], select[name="customer_type"]').forEach(input => {
                input.addEventListener('change', () => filterForm.submit());
            });
        }

        window.currentTransactionId = null;
        window.resizeIframe = function (obj) {
            obj.style.height = (obj.contentWindow.document.documentElement.scrollHeight + 100) + 'px';
        };

        window.viewTransactionDetails = function (transactionId) {
            window.currentTransactionId = transactionId;
            const content = document.getElementById('transactionDetailsContent');
            content.innerHTML = `
                <iframe 
                    src="/transaksi/struk-iframe/${transactionId}" 
                    style="width: 100%; border: none; overflow: auto;"
                    frameborder="0"
                    allowfullscreen
                    onload="resizeIframe(this)"
                ></iframe>`;
            openModal('transactionDetailsModal');
        };

        window.printTransactionDetails = function (transactionId) {
            const id = transactionId || window.currentTransactionId;
            if (!id) return alert('Tidak ada transaksi yang dipilih');
            const printWindow = window.open(`/transaksi/struk-iframe/${id}`, '_blank');
            printWindow.onload = () => printWindow.print();
        };

        window.openInvoicePdf = function (transactionId) {
            const id = transactionId || window.currentTransactionId;
            if (!id) return alert('Tidak ada transaksi yang dipilih');
            window.open(`/transaksi/invoice-pdf/${id}`, '_blank');
        };

        window.cancelTransaction = function (transactionId) {
            if (!confirm('Apakah Anda yakin ingin membatalkan transaksi ini? Stok produk akan dikembalikan.')) return;

            fetch(`/transaksi/${transactionId}/cancel`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Transaksi berhasil dibatalkan!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Gagal membatalkan transaksi.');
                });
        };

        window.currentMarkAsPaidId = null;

        window.openMarkAsPaidModal = function (transactionId, invoiceId, totalAmount, dpAmount, dpMethod, finalMethod) {
            window.currentMarkAsPaidId = transactionId;
            const formatRp = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, num));
            const remaining = Math.max(0, totalAmount - dpAmount);

            document.getElementById('markPaidInvoice').textContent = invoiceId;
            document.getElementById('markPaidTotal').textContent = formatRp(totalAmount);
            document.getElementById('markPaidDp').textContent = formatRp(dpAmount) + ' (' + (dpMethod === 'Cash' ? 'Tunai' : dpMethod) + ')';
            document.getElementById('markPaidRemaining').textContent = formatRp(remaining);

            const selectEl = document.getElementById('markPaidFinalMethod');
            if (selectEl) {
                // Prioritas: metode pelunasan yang sudah tersimpan -> metode DP (jika ada DP) -> Cash.
                // Untuk DP 0 (bayar nanti) JANGAN memakai metode dari transaksi/booking,
                // karena pembayaran baru terjadi saat pelunasan ini.
                let defaultMethod = 'Cash';
                if (['Cash', 'Transfer', 'QRIS'].includes(finalMethod)) {
                    defaultMethod = finalMethod;
                } else if (dpAmount > 0 && ['Cash', 'Transfer', 'QRIS'].includes(dpMethod)) {
                    defaultMethod = dpMethod;
                }
                selectEl.value = defaultMethod;
            }

            openModal('markAsPaidModal');
        };

        window.markAsPaid = function (transactionId, finalPaymentMethod = null) {
            const idToPay = transactionId || window.currentMarkAsPaidId;
            if (!idToPay) return;
            const chosenMethod = finalPaymentMethod || (document.getElementById('markPaidFinalMethod') ? document.getElementById('markPaidFinalMethod').value : 'Cash');

            fetch(`/transaksi/${idToPay}/mark-as-paid`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    final_payment_method: chosenMethod
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        closeModal('markAsPaidModal');
                        alert('Transaksi berhasil ditandai LUNAS!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(err => alert('Gagal memproses.'));
        };

        window.redoTransaction = function (transactionId) {
            if (!confirm('Aksi REDO akan membatalkan status Batal dan memotong kembali stok barang sesuai data transaksi ini. Lanjutkan?')) return;

            fetch(`/transaksi/${transactionId}/redo`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Transaksi berhasil di-redo kembai ke status sukses!');
                        location.reload();
                    } else {
                        // Tampilkan pesan error spesifik stok jika ada
                        alert(data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Gagal melakukan redo transaksi.');
                });
        };

        window.toggleFilter = function () {
            const cont = document.getElementById('filterFormContainer');
            const btn = document.getElementById('toggleFilterBtn');
            const isHidden = cont.style.display === 'none';
            cont.style.display = isHidden ? 'block' : 'none';
            btn.querySelector('span').textContent = isHidden ? 'Sembunyikan Filter' : 'Tampilkan Filter';
            btn.querySelector('i').className = isHidden ? 'fas fa-chevron-up mr-1' : 'fas fa-chevron-down mr-1';
        };

        document.addEventListener('DOMContentLoaded', function () {
            // Initial filter visibility
            const startDate = document.querySelector('input[name="start_date"]');
            const statusSelect = document.querySelector('select[name="status"]');
            const hasFilter = (startDate && startDate.value) || (statusSelect && statusSelect.value !== 'all');
            if (!hasFilter) {
                const cont = document.getElementById('filterFormContainer');
                if (cont) cont.style.display = 'none';
            }

            // Global click listener for buttons (Event Delegation)
            document.addEventListener('click', function (e) {
                const viewBtn = e.target.closest('.btn-view-details');
                const cancelBtn = e.target.closest('.btn-cancel-trans');
                const markBtn = e.target.closest('.btn-mark-paid');

                if (viewBtn) return window.viewTransactionDetails(viewBtn.dataset.id);
                if (cancelBtn) return window.cancelTransaction(cancelBtn.dataset.id);
                if (markBtn) {
                    return window.openMarkAsPaidModal(
                        markBtn.dataset.id,
                        markBtn.dataset.invoice || '-',
                        parseFloat(markBtn.dataset.total || 0),
                        parseFloat(markBtn.dataset.dp || 0),
                        markBtn.dataset.dpMethod || 'Cash',
                        markBtn.dataset.finalMethod || 'Cash'
                    );
                }
                if (e.target.closest('.btn-redo-trans')) return window.redoTransaction(e.target.closest('.btn-redo-trans').dataset.id);
            });
        });
    })();
</script>

<style>
    /* --- Pagination Fix --- */
    .pagination nav {
        display: block !important;
        width: 100% !important;
    }

    /* Hide the mobile-only div by default on desktop */
    .pagination .sm\:hidden {
        display: none !important;
    }

    /* Target the desktop-only container */
    .pagination .hidden.sm\:flex-1 {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        width: 100% !important;
        flex-wrap: wrap !important;
        gap: 1rem !important;
    }

    @media (max-width: 640px) {
        .pagination .sm\:hidden {
            display: flex !important;
            justify-content: space-between !important;
            width: 100% !important;
        }

        .pagination .hidden.sm\:flex-1 {
            display: none !important;
        }
    }

    /* Style the result text */
    .pagination p.text-sm {
        margin: 0 !important;
        color: #4b5563 !important;
    }

    /* Style the page number buttons/links */
    .pagination .inline-flex.shadow-sm {
        display: inline-flex !important;
        border-radius: 0.375rem !important;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
        overflow: hidden !important;
        border: none !important;
    }

    .pagination a,
    .pagination .inline-flex.shadow-sm>span>span,
    .pagination .inline-flex.shadow-sm>a,
    .pagination [aria-current="page"]>span,
    .pagination [aria-disabled="true"]>span {
        position: relative !important;
        display: inline-flex !important;
        align-items: center !important;
        padding: 0.5rem 0.75rem !important;
        font-size: 0.875rem !important;
        font-weight: 500 !important;
        line-height: 1.25rem !important;
        text-decoration: none !important;
        background-color: #fff !important;
        border: 1px solid #d1d5db !important;
        margin-left: -1px !important;
        color: #374151 !important;
        transition: background-color 0.2s !important;
    }

    .pagination a:hover {
        background-color: #f9fafb !important;
    }

    .pagination [aria-current="page"]>span {
        background-color: #3b82f6 !important;
        color: white !important;
        border-color: #3b82f6 !important;
        z-index: 10 !important;
    }

    .pagination [aria-disabled="true"]>span {
        color: #9ca3af !important;
        cursor: not-allowed !important;
        background-color: #f3f4f6 !important;
    }

    /* Fix oversized SVG icons */
    .pagination svg {
        width: 1.25rem !important;
        height: 1.25rem !important;
        display: inline-block !important;
        vertical-align: middle !important;
    }

    /* Mobile buttons style */
    .pagination .sm\:hidden a,
    .pagination .sm\:hidden span {
        border-radius: 0.375rem !important;
        margin: 0 !important;
    }

    /* Dark mode support */
    .dark-mode .pagination a,
    .dark-mode .pagination [aria-disabled="true"]>span {
        background-color: #1f2937 !important;
        border-color: #374151 !important;
        color: #d1d5db !important;
    }

    .dark-mode .pagination a:hover {
        background-color: #374151 !important;
    }

    .dark-mode .pagination p.text-sm {
        color: #9ca3af !important;
    }

    .dark-mode .pagination [aria-current="page"]>span {
        background-color: #3b82f6 !important;
        color: white !important;
    }
</style>

<!-- Mark As Paid Modal -->
<div id="markAsPaidModal" class="modal">
    <div class="modal-content" style="max-width: 440px; width: 92%;">
        <div class="modal-header">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Pelunasan Transaksi</h3>
            <button type="button" class="btn btn-danger" onclick="closeModal('markAsPaidModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body p-6 space-y-4">
            <div class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 text-sm space-y-1">
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Invoice:</span>
                    <span id="markPaidInvoice" class="font-bold text-blue-600 dark:text-blue-400">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Total Tagihan:</span>
                    <span id="markPaidTotal" class="font-bold text-gray-900 dark:text-gray-100">Rp 0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Sudah Dibayar (DP):</span>
                    <span id="markPaidDp" class="font-semibold text-green-600 dark:text-green-400">Rp 0</span>
                </div>
                <div class="flex justify-between pt-2 mt-2 border-t border-gray-200 dark:border-gray-700">
                    <span class="font-semibold text-gray-700 dark:text-gray-300">Nominal Pelunasan:</span>
                    <span id="markPaidRemaining" class="font-bold text-blue-600 dark:text-blue-400 text-base">Rp 0</span>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label font-semibold text-sm">Metode Pembayaran Pelunasan</label>
                <select id="markPaidFinalMethod" class="form-control">
                    <option value="Cash">Tunai (Cash)</option>
                    <option value="Transfer">Transfer Bank</option>
                    <option value="QRIS">QRIS</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('markAsPaidModal')">Batal</button>
            <button type="button" class="btn btn-success inline-flex items-center gap-1.5" onclick="markAsPaid()">
                <i class="fas fa-check-circle"></i>
                <span>Konfirmasi Lunas</span>
            </button>
        </div>
    </div>
</div>

<!-- Financial Export Modal -->
<div id="financialExportModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="text-lg font-semibold text-gray-900">Export Laporan Keuangan (3 Bulan)</h3>
            <button type="button" class="btn btn-danger" onclick="closeModal('financialExportModal')">×</button>
        </div>
        <form action="{{ route('transaction.export.financial') }}" method="GET">
            <div class="modal-body p-6">
                <p class="mb-4 text-gray-700">Pilih bulan terakhir untuk laporan 3 bulan. <br><small
                        class="text-gray-500">Sistem akan menarik data selama 3 bulan ke belakang dari bulan yang
                        dipilih.</small></p>
                <div class="form-group">
                    <label class="form-label">Bulan Terakhir</label>
                    <input type="month" name="end_month" class="form-control" value="{{ date('Y-m') }}" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                    onclick="closeModal('financialExportModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Download Spreadsheet</button>
            </div>
        </form>
    </div>
</div>

<!-- 1-Month Financial Export Modal -->
<div id="financialExport1MonthModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="text-lg font-semibold text-gray-900">Export Laporan Keuangan (1 Bulan)</h3>
            <button type="button" class="btn btn-danger" onclick="closeModal('financialExport1MonthModal')">×</button>
        </div>
        <form action="{{ route('transaction.export') }}" method="GET">
            <div class="modal-body p-6">
                <p class="mb-4 text-gray-700">Pilih bulan untuk laporan keuangan 1 bulan.</p>
                <div class="form-group">
                    <label class="form-label">Pilih Bulan</label>
                    <input type="month" name="month" class="form-control" value="{{ date('Y-m') }}" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('financialExport1MonthModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Download Spreadsheet</button>
            </div>
        </form>
    </div>
</div>

@endsection