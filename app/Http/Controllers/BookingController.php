<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\BookingPackage;
use App\Models\BookingPackageItem;
use App\Models\BookingAddon;
use App\Models\BookingAddonDetail;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BookingController extends Controller
{
    // Menampilkan form booking baru
    public function create()
    {
        $packages = $this->getPackageOptions();
        $packagesMeta = $this->getPackagesMeta();
        $addons = $this->getActiveAddons();
        $extraPersonPrice = BookingAddon::getExtraPersonPrice();

        return view('booking.create', compact('packages', 'packagesMeta', 'addons', 'extraPersonPrice'));
    }

    // Menyimpan booking baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'studio_category' => 'required|in:family_graduation,prewedding_indoor,studio_outdoor,sewa_event,custom',
            'package_type' => 'required|string|max:255',
            'booking_date' => 'required|date',
            'number_of_people' => 'required|integer|min:1',
            'down_payment' => 'required|numeric|min:0',
            'payment_method' => 'required|in:Cash,Transfer,QRIS',
            'notes' => 'nullable|string',
            'addons' => 'nullable|array',
        ]);

        // Hitung harga paket + add-on
        $priceData = $this->calculatePackagePriceWithBreakdown(
            $validated['studio_category'],
            $validated['package_type'],
            (int) $validated['number_of_people'],
            $request->input('addons', [])
        );

        $basePackagePrice = $priceData['base_price'];
        $additionalCharge = $priceData['additional_charge'];
        $packagePrice = $priceData['total_price'];
        $totalAmount = $packagePrice;
        $remainingAmount = max(0, $totalAmount - (float) $validated['down_payment']);

        $bookingData = [
            'booking_code' => Booking::generateBookingCode(),
            'user_id' => Auth::id(),
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'studio_category' => $validated['studio_category'],
            'package_type' => $validated['package_type'],
            'package_price' => $packagePrice,
            'base_package_price' => $basePackagePrice,
            'additional_charge' => $additionalCharge,
            'booking_date' => $validated['booking_date'],
            'number_of_people' => $validated['number_of_people'],
            'down_payment' => $validated['down_payment'],
            'payment_method' => $validated['payment_method'],
            'total_amount' => $totalAmount,
            'remaining_amount' => $remainingAmount,
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ];

        if ($priceData['package_id'] && Schema::hasColumn('bookings', 'package_id')) {
            $bookingData['package_id'] = $priceData['package_id'];
        }

        $booking = Booking::create($bookingData);

        // Simpan detail add-on jika tabel tersedia
        $this->syncBookingAddonDetails($booking, $priceData['addon_items']);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'booking added',
            'details' => $booking->load('addonDetails')->toArray(),
        ]);

        return redirect()->route('booking.index')->with('success', 'Booking berhasil dibuat!');
    }

    // Menampilkan daftar booking
    public function index(Request $request)
    {
        $query = Booking::with(['user', 'addonDetails', 'transaction']);

        // Filter: Pencarian (Nama Pelanggan, Kode Booking, & No HP)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('booking_code', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        // Filter: Kategori Studio
        $category = $request->input('category', $request->input('category_id'));
        if (!empty($category) && $category !== 'all') {
            $query->where('studio_category', $category);
        }

        // Filter: Status
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'completed' || $request->status === 'done') {
                $query->whereIn('status', ['completed', 'done']);
            } else {
                $query->where('status', $request->status);
            }
        }

        // Filter: Bulan dan Tahun
        if ($request->filled('month') && $request->month !== 'all') {
            $query->whereMonth('booking_date', $request->month);
        }
        if ($request->filled('year') && $request->year !== 'all') {
            $query->whereYear('booking_date', $request->year);
        }

        // Tri-State Sorting: default (no sort param) -> asc -> desc
        $sortField = $request->input('sort');
        $sortDirection = strtolower((string) $request->input('direction', ''));

        $allowedSorts = [
            'booking_code',
            'customer_name',
            'studio_category',
            'package_type',
            'booking_date',
            'total_amount',
            'status',
            'created_at',
        ];

        if (!empty($sortField) && in_array($sortField, $allowedSorts, true) && in_array($sortDirection, ['asc', 'desc'], true)) {
            $query->orderBy($sortField, $sortDirection);
        } else {
            // Default sort order
            $query->latest('created_at');
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('booking.index', compact('bookings'));
    }

    // Menampilkan detail booking
    public function show(Request $request, Booking $booking)
    {
        $booking->load(['addonDetails', 'transaction']);
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return view('booking.show_modal_content', compact('booking'));
        }
        return view('booking.show', compact('booking'));
    }

    // Menampilkan form edit booking
    public function edit(Booking $booking)
    {
        if (in_array($booking->status, ['completed', 'done'])) {
            return redirect()->route('booking.show', $booking)->with('error', 'Booking yang sudah selesai tidak dapat diedit.');
        }

        $booking->load('addonDetails');
        $packages = $this->getPackageOptions();
        $packagesMeta = $this->getPackagesMeta();
        $addons = $this->getActiveAddons();
        $extraPersonPrice = BookingAddon::getExtraPersonPrice();

        return view('booking.edit', compact('booking', 'packages', 'packagesMeta', 'addons', 'extraPersonPrice'));
    }

    // Update booking
    public function update(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'studio_category' => 'required|in:family_graduation,prewedding_indoor,studio_outdoor,sewa_event,custom',
            'package_type' => 'required|string|max:255',
            'booking_date' => 'required|date',
            'number_of_people' => 'required|integer|min:1',
            'down_payment' => 'required|numeric|min:0',
            'payment_method' => 'required|in:Cash,Transfer,QRIS',
            'notes' => 'nullable|string',
            'addons' => 'nullable|array',
        ]);

        $priceData = $this->calculatePackagePriceWithBreakdown(
            $validated['studio_category'],
            $validated['package_type'],
            (int) $validated['number_of_people'],
            $request->input('addons', [])
        );

        $basePackagePrice = $priceData['base_price'];
        $additionalCharge = $priceData['additional_charge'];
        $packagePrice = $priceData['total_price'];
        $totalAmount = $packagePrice;
        $remainingAmount = max(0, $totalAmount - (float) $validated['down_payment']);

        $before = $booking->load('addonDetails')->toArray();

        $updateData = [
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'studio_category' => $validated['studio_category'],
            'package_type' => $validated['package_type'],
            'package_price' => $packagePrice,
            'base_package_price' => $basePackagePrice,
            'additional_charge' => $additionalCharge,
            'booking_date' => $validated['booking_date'],
            'number_of_people' => $validated['number_of_people'],
            'down_payment' => $validated['down_payment'],
            'payment_method' => $validated['payment_method'],
            'total_amount' => $totalAmount,
            'remaining_amount' => $remainingAmount,
            'notes' => $validated['notes'] ?? null,
        ];

        if ($priceData['package_id'] && Schema::hasColumn('bookings', 'package_id')) {
            $updateData['package_id'] = $priceData['package_id'];
        }

        $booking->update($updateData);

        $this->syncBookingAddonDetails($booking, $priceData['addon_items']);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'booking edited',
            'details' => [
                'before' => $before,
                'after' => $booking->fresh()->load('addonDetails')->toArray(),
            ],
        ]);

        return redirect()->route('booking.index')->with('success', 'Booking berhasil diperbarui!');
    }

    // Hapus booking
    public function destroy(Booking $booking)
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'booking deleted',
            'details' => $booking->toArray(),
        ]);

        $booking->delete();
        return redirect()->route('booking.index')->with('success', 'Booking berhasil dihapus!');
    }

    // Selesaikan booking & otomatis buat transaksi di Riwayat Transaksi
    public function markAsDone(Request $request, Booking $booking)
    {
        $dpAmount = (float) ($booking->down_payment ?? 0);
        $dpMethod = Transaction::normalizePaymentMethod($booking->payment_method ?: 'Cash');
        $remainingAmt = max(0, (float) $booking->total_amount - $dpAmount);
        $requestedFinal = trim((string) $request->input('final_payment_method', ''));

        // Metode pelunasan: utamakan pilihan user di form pelunasan.
        // Jika DP = 0 (belum ada pembayaran saat booking), JANGAN memakai metode DP/booking
        // karena seluruh uang baru diterima pada pelunasan ini.
        $finalMethod = null;
        if ($remainingAmt > 0) {
            if ($requestedFinal !== '') {
                $finalMethod = Transaction::normalizePaymentMethod($requestedFinal);
            } elseif (!empty($booking->final_payment_method)) {
                $finalMethod = Transaction::normalizePaymentMethod($booking->final_payment_method);
            } elseif ($dpAmount > 0) {
                $finalMethod = $dpMethod;
            } else {
                $finalMethod = Transaction::normalizePaymentMethod('Cash');
            }
        }

        try {
            return DB::transaction(function () use ($request, $booking, $dpAmount, $dpMethod, $finalMethod, $remainingAmt) {
                $beforeBooking = $booking->toArray();

                $updatePayload = [
                    'status' => 'completed',
                    'remaining_amount' => 0,
                ];

                if (Schema::hasColumn('bookings', 'final_payment_method')) {
                    $updatePayload['final_payment_method'] = $finalMethod;
                }

                $booking->update($updatePayload);

                $transaction = $this->migrateToTransaction($booking, $finalMethod);
                $transaction->load('items.product');

                $deductedStockSummary = $transaction->items
                    ->filter(fn($item) => !is_null($item->product_id) && (float) $item->price_at_transaction == 0)
                    ->map(fn($item) => ($item->product_name ?? $item->product?->name ?? 'Barang') . ' (Qty: -' . $item->quantity . ', HPP: Rp ' . number_format((float) ($item->product?->buy_price ?? 0), 0, ',', '.') . ')')
                    ->values()
                    ->all();

                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'booking completed',
                    'details' => [
                        'booking_code' => $booking->booking_code,
                        'customer_name' => $booking->customer_name,
                        'package' => "{$booking->studio_category_label} - {$booking->package_type}",
                        'migrated_transaction_id' => $transaction->id,
                        'invoice_id' => $transaction->invoice_id,
                        'total_amount' => (float) $booking->total_amount,
                        'dp_payment' => $dpAmount > 0
                            ? ('Rp ' . number_format($dpAmount, 0, ',', '.') . " ({$dpMethod})")
                            : '- (belum ada DP / bayar nanti)',
                        'final_payment' => $remainingAmt > 0
                            ? ('Rp ' . number_format($remainingAmt, 0, ',', '.') . " ({$finalMethod})")
                            : 'Lunas saat Booking (Rp 0)',
                        'calculated_margin' => 'Rp ' . number_format((float) $transaction->margin, 0, ',', '.'),
                        'package_stock_deducted' => !empty($deductedStockSummary) ? implode(', ', $deductedStockSummary) : 'Tidak ada pengurangan stok',
                        'items' => $transaction->items->toArray(),
                    ],
                ]);

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Booking telah diselesaikan dan masuk ke Riwayat Transaksi!',
                        'transaction_id' => $transaction->id,
                        'receipt_url' => route('transaction.receipt.iframe', $transaction->id),
                    ]);
                }

                return redirect()->route('booking.index')
                    ->with('success', "Booking selesai! Otomatis masuk ke Riwayat Transaksi ({$transaction->invoice_id}) dan stok barang paket telah dikurangi.")
                    ->with('completed_transaction_id', $transaction->id)
                    ->with('receipt_url', route('transaction.receipt.iframe', $transaction->id));
            });
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
            }
            return redirect()->back()->withErrors(['error' => $e->getMessage()])->with('error', $e->getMessage());
        }
    }

    /**
     * Otomatis konversi Booking yang selesai menjadi Transaction & TransactionItem
     */
    private function migrateToTransaction(Booking $booking, ?string $finalMethod = null): Transaction
    {
        if ($booking->transaction_id) {
            $existing = Transaction::find($booking->transaction_id);
            if ($existing) {
                return $existing;
            }
        }

        $relations = Schema::hasTable('booking_package_items')
            ? ['addonDetails', 'package.packageItems.product.category']
            : ['addonDetails', 'package'];
        $booking->load($relations);

        $date = date('Ymd');
        do {
            $randomSuffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $invoiceId = "INV-BK-{$date}-{$randomSuffix}";
        } while (Transaction::where('invoice_id', $invoiceId)->exists());

        $dpMethod = Transaction::normalizePaymentMethod($booking->payment_method ?: 'Cash');
        $remainingAmt = max(0, (float) $booking->total_amount - (float) ($booking->down_payment ?? 0));
        $resolvedFinalMethod = $remainingAmt > 0
            ? Transaction::normalizePaymentMethod($finalMethod ?: ($booking->final_payment_method ?: $dpMethod))
            : null;

        $txData = [
            'invoice_id' => $invoiceId,
            'user_id' => auth()->id() ?? $booking->user_id ?? 1,
            'customer_name' => $booking->customer_name,
            'customer_phone' => $booking->customer_phone,
            'customer_type' => 'umum',
            'payment_method' => $dpMethod,
            'total_amount' => $booking->total_amount,
            'down_payment' => $booking->down_payment,
            'remaining_amount' => 0,
            'status' => 'paid',
            'margin' => $booking->total_amount,
        ];

        if (Schema::hasColumn('transactions', 'final_payment_method')) {
            $txData['final_payment_method'] = $resolvedFinalMethod;
        }

        $transaction = Transaction::create($txData);

        $hasProductNameCol = Schema::hasColumn('transaction_items', 'product_name');
        $totalCalculatedMargin = 0.0;

        // 1. Item Utama (Paket Studio)
        $basePrice = (float) ($booking->base_package_price > 0
            ? $booking->base_package_price
            : max(0, (float) $booking->total_amount - (float) $booking->additional_charge));

        $mainItemName = "Booking Studio: {$booking->studio_category_label} - {$booking->package_type}";

        $mainItemPayload = [
            'transaction_id' => $transaction->id,
            'product_id' => null,
            'quantity' => 1,
            'price_at_transaction' => $basePrice,
            'subtotal' => $basePrice,
            'margin' => $basePrice,
        ];
        if ($hasProductNameCol) {
            $mainItemPayload['product_name'] = $mainItemName;
        }
        TransactionItem::create($mainItemPayload);
        $totalCalculatedMargin += $basePrice;

        // 2. Item Add-Ons dari booking_addon_details
        $recordedAddonsSubtotal = 0;
        foreach ($booking->addonDetails as $detail) {
            if ($detail->quantity > 0) {
                $addonPayload = [
                    'transaction_id' => $transaction->id,
                    'product_id' => null,
                    'quantity' => $detail->quantity,
                    'price_at_transaction' => $detail->price,
                    'subtotal' => $detail->subtotal,
                    'margin' => $detail->subtotal,
                ];
                if ($hasProductNameCol) {
                    $addonPayload['product_name'] = "Add-on: {$detail->name}";
                }
                TransactionItem::create($addonPayload);
                $recordedAddonsSubtotal += (float) $detail->subtotal;
                $totalCalculatedMargin += (float) $detail->subtotal;
            }
        }

        // 3. Jika ada selisih additional_charge (misal dari booking lama sebelum tabel addon_details)
        $remainingAdditional = (float) $booking->additional_charge - $recordedAddonsSubtotal;
        if ($remainingAdditional > 0) {
            $extraPeople = max(1, (int) $booking->number_of_people - 15);
            $unitPrice = $extraPeople > 0 ? ($remainingAdditional / $extraPeople) : $remainingAdditional;
            $extraPayload = [
                'transaction_id' => $transaction->id,
                'product_id' => null,
                'quantity' => $extraPeople,
                'price_at_transaction' => $unitPrice,
                'subtotal' => $remainingAdditional,
                'margin' => $remainingAdditional,
            ];
            if ($hasProductNameCol) {
                $extraPayload['product_name'] = 'Add-on: Tambah Orang';
            }
            TransactionItem::create($extraPayload);
            $totalCalculatedMargin += $remainingAdditional;
        }

        // 4. Kurangi stok barang paket & masukkan ke transaction_items dengan harga Rp 0 (Included in Price)
        $packageModel = $booking->package;
        if (!$packageModel && $booking->studio_category !== 'custom') {
            $packageModel = BookingPackage::where('category_key', $booking->studio_category)
                ->get()
                ->first(function ($pkg) use ($booking) {
                    return $pkg->legacy_label === $booking->package_type
                        || $pkg->display_label === $booking->package_type
                        || $pkg->name === $booking->package_type
                        || str_starts_with((string) $booking->package_type, (string) $pkg->name);
                });
            if ($packageModel && Schema::hasTable('booking_package_items')) {
                $packageModel->load('packageItems.product.category');
            }
        }

        if ($packageModel && Schema::hasTable('booking_package_items') && $packageModel->packageItems->count() > 0) {
            foreach ($packageModel->packageItems as $pkgItem) {
                $product = Product::lockForUpdate()->find($pkgItem->product_id);
                if (!$product) {
                    continue;
                }

                if (!$product->isServiceProduct()) {
                    if ($product->stock < $pkgItem->quantity) {
                        throw new \Exception("Stok barang '{$product->name}' tidak mencukupi untuk menyelesaikan paket '{$packageModel->name}' (Sisa stok: {$product->stock}, dibutuhkan: {$pkgItem->quantity}).");
                    }
                    $product->decrement('stock', $pkgItem->quantity);
                }

                $itemBuyPrice = (float) ($product->buy_price ?? 0);
                $itemMarginCost = (0 - $itemBuyPrice) * $pkgItem->quantity;

                $pkgItemPayload = [
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'quantity' => $pkgItem->quantity,
                    'price_at_transaction' => 0,
                    'subtotal' => 0,
                    'margin' => $itemMarginCost,
                ];
                if ($hasProductNameCol) {
                    $pkgItemPayload['product_name'] = '[Paket] ' . $product->name;
                }
                TransactionItem::create($pkgItemPayload);

                $totalCalculatedMargin += $itemMarginCost;
            }

            cache()->forget('products.available');
            cache()->forget('products.popular');
        }

        $transaction->update(['margin' => $totalCalculatedMargin]);
        $booking->update(['transaction_id' => $transaction->id]);

        return $transaction;
    }

    // Menampilkan invoice dalam iframe / tab baru
    public function invoice(Booking $booking)
    {
        $booking->load('addonDetails');
        return view('booking.invoice', compact('booking'));
    }

    /**
     * Simpan rincian add-on ke tabel booking_addon_details
     */
    private function syncBookingAddonDetails(Booking $booking, array $addonItems): void
    {
        try {
            if (!Schema::hasTable('booking_addon_details')) {
                return;
            }
            $booking->addonDetails()->delete();
            foreach ($addonItems as $item) {
                if (($item['quantity'] ?? 0) > 0) {
                    BookingAddonDetail::create([
                        'booking_id' => $booking->id,
                        'addon_id' => $item['addon_id'] ?? null,
                        'name' => $item['name'],
                        'price' => $item['price'],
                        'quantity' => $item['quantity'],
                        'subtotal' => $item['subtotal'],
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Ignore if table not migrated yet
        }
    }

    /**
     * Ambil daftar opsi paket (mendukung DB dinamis + fallback statis)
     */
    private function getPackageOptions(): array
    {
        $dbPackages = BookingPackage::getAllActive();
        if ($dbPackages->isNotEmpty()) {
            $grouped = [
                'family_graduation' => [],
                'prewedding_indoor' => [],
                'studio_outdoor' => [],
                'sewa_event' => [],
                'custom' => ['Custom Price'],
            ];
            foreach ($dbPackages as $pkg) {
                $label = $pkg->legacy_label ?: $pkg->display_label;
                $grouped[$pkg->category_key][] = $label;
            }
            return $grouped;
        }

        return [
            'family_graduation' => [
                'Paket 1 250k (max 5 orang)',
                'Paket 2 450k (max 10 orang)',
                'Paket 3 750k (max 15 orang)',
            ],
            'prewedding_indoor' => [
                'Paket 1 350k',
                'Paket 2 500k',
                'Paket 3 850k',
            ],
            'studio_outdoor' => [
                'Paket Lite (1.250k)',
                'Paket Pro (1.750k)',
            ],
            'sewa_event' => [
                'Bronze (1.750k)',
                'Silver (2.750k)',
                'Gold (4.250k)',
            ],
            'custom' => [
                'Custom Price',
            ],
        ];
    }

    /**
     * Metadata lengkap paket untuk kalkulasi harga otomatis di frontend JS
     */
    private function getPackagesMeta(): array
    {
        $dbPackages = BookingPackage::getAllActive();
        $meta = [];

        if ($dbPackages->isNotEmpty()) {
            foreach ($dbPackages as $pkg) {
                $label = $pkg->legacy_label ?: $pkg->display_label;
                $meta[$pkg->category_key][$label] = [
                    'id' => $pkg->id,
                    'name' => $pkg->name,
                    'label' => $label,
                    'price' => (float) $pkg->price,
                    'max_people' => $pkg->max_people,
                    'has_extra_person_charge' => (bool) $pkg->has_extra_person_charge,
                ];
            }
            return $meta;
        }

        // Fallback
        return [
            'family_graduation' => [
                'Paket 1 250k (max 5 orang)' => ['id' => null, 'name' => 'Paket 1', 'label' => 'Paket 1 250k (max 5 orang)', 'price' => 250000, 'max_people' => 5, 'has_extra_person_charge' => false],
                'Paket 2 450k (max 10 orang)' => ['id' => null, 'name' => 'Paket 2', 'label' => 'Paket 2 450k (max 10 orang)', 'price' => 450000, 'max_people' => 10, 'has_extra_person_charge' => false],
                'Paket 3 750k (max 15 orang)' => ['id' => null, 'name' => 'Paket 3', 'label' => 'Paket 3 750k (max 15 orang)', 'price' => 750000, 'max_people' => 15, 'has_extra_person_charge' => true],
            ],
            'prewedding_indoor' => [
                'Paket 1 350k' => ['id' => null, 'name' => 'Paket 1', 'label' => 'Paket 1 350k', 'price' => 350000, 'max_people' => 2, 'has_extra_person_charge' => false],
                'Paket 2 500k' => ['id' => null, 'name' => 'Paket 2', 'label' => 'Paket 2 500k', 'price' => 500000, 'max_people' => 2, 'has_extra_person_charge' => false],
                'Paket 3 850k' => ['id' => null, 'name' => 'Paket 3', 'label' => 'Paket 3 850k', 'price' => 850000, 'max_people' => 2, 'has_extra_person_charge' => false],
            ],
            'studio_outdoor' => [
                'Paket Lite (1.250k)' => ['id' => null, 'name' => 'Paket Lite', 'label' => 'Paket Lite (1.250k)', 'price' => 1250000, 'max_people' => null, 'has_extra_person_charge' => false],
                'Paket Pro (1.750k)' => ['id' => null, 'name' => 'Paket Pro', 'label' => 'Paket Pro (1.750k)', 'price' => 1750000, 'max_people' => null, 'has_extra_person_charge' => false],
            ],
            'sewa_event' => [
                'Bronze (1.750k)' => ['id' => null, 'name' => 'Bronze', 'label' => 'Bronze (1.750k)', 'price' => 1750000, 'max_people' => null, 'has_extra_person_charge' => false],
                'Silver (2.750k)' => ['id' => null, 'name' => 'Silver', 'label' => 'Silver (2.750k)', 'price' => 2750000, 'max_people' => null, 'has_extra_person_charge' => false],
                'Gold (4.250k)' => ['id' => null, 'name' => 'Gold', 'label' => 'Gold (4.250k)', 'price' => 4250000, 'max_people' => null, 'has_extra_person_charge' => false],
            ],
        ];
    }

    /**
     * Ambil daftar Add-on aktif (Tambah Orang, Tambah Pose, dll)
     */
    private function getActiveAddons()
    {
        $addons = BookingAddon::getAllActive();
        if ($addons->isNotEmpty()) {
            return $addons;
        }

        // Fallback collection of stdClass objects if migration not run yet
        return collect([
            (object) ['id' => 1, 'name' => 'Tambah Orang', 'slug' => 'tambah_orang', 'unit' => 'orang', 'price' => 50000, 'is_active' => true],
            (object) ['id' => 2, 'name' => 'Tambah Pose', 'slug' => 'tambah_pose', 'unit' => 'pose', 'price' => 50000, 'is_active' => true],
        ]);
    }

    /**
     * Hitung harga dasar paket + biaya tambahan add-ons (Tambah Pose, Tambah Orang, dll)
     */
    private function calculatePackagePriceWithBreakdown(string $category, string $packageType, int $numberOfPeople, array $addonsInput = []): array
    {
        $basePrice = 0;
        $packageId = null;
        $maxPeople = null;
        $hasExtraPersonCharge = false;

        if ($category === 'custom') {
            $basePrice = (float) request()->input('custom_price', 0);
        } else {
            $dbPackages = BookingPackage::getAllActive();
            if ($dbPackages->isNotEmpty()) {
                $matched = $dbPackages->where('category_key', $category)->first(function ($pkg) use ($packageType) {
                    return $pkg->legacy_label === $packageType
                        || $pkg->display_label === $packageType
                        || $pkg->name === $packageType
                        || str_starts_with($packageType, $pkg->name);
                });

                if ($matched) {
                    $basePrice = (float) $matched->price;
                    $packageId = $matched->id;
                    $maxPeople = $matched->max_people;
                    $hasExtraPersonCharge = (bool) $matched->has_extra_person_charge;
                }
            } else {
                $meta = $this->getPackagesMeta();
                if (isset($meta[$category][$packageType])) {
                    $info = $meta[$category][$packageType];
                    $basePrice = (float) $info['price'];
                    $maxPeople = $info['max_people'];
                    $hasExtraPersonCharge = (bool) $info['has_extra_person_charge'];
                }
            }
        }

        $addonItems = [];
        $additionalCharge = 0;
        $explicitExtraPersonAdded = false;

        $activeAddons = $this->getActiveAddons()->keyBy('id');

        foreach ($addonsInput as $addonId => $addonData) {
            $isSelected = !empty($addonData['selected']);
            $qty = isset($addonData['quantity']) ? (int) $addonData['quantity'] : 0;

            if ($isSelected && $qty > 0 && $activeAddons->has($addonId)) {
                $addonObj = $activeAddons->get($addonId);
                $price = (float) $addonObj->price;
                $subtotal = $price * $qty;

                $addonItems[] = [
                    'addon_id' => is_numeric($addonObj->id) ? (int) $addonObj->id : null,
                    'name' => $addonObj->name,
                    'price' => $price,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];

                $additionalCharge += $subtotal;

                if (($addonObj->slug ?? '') === 'tambah_orang' || stripos($addonObj->name, 'Tambah Orang') !== false) {
                    $explicitExtraPersonAdded = true;
                }
            }
        }

        // Jika Paket 3 (has_extra_person_charge) melebihi max_people dan user belum mencentang manual Tambah Orang
        $limitPeople = $maxPeople ?: 15;
        if (!$explicitExtraPersonAdded && $hasExtraPersonCharge && $numberOfPeople > $limitPeople) {
            $extraPeople = $numberOfPeople - $limitPeople;
            $extraPersonAddon = $activeAddons->first(function ($a) {
                return ($a->slug ?? '') === 'tambah_orang' || stripos($a->name, 'Tambah Orang') !== false;
            });
            $extraPrice = $extraPersonAddon ? (float) $extraPersonAddon->price : BookingAddon::getExtraPersonPrice();
            $subtotal = $extraPeople * $extraPrice;

            $addonItems[] = [
                'addon_id' => $extraPersonAddon ? $extraPersonAddon->id : null,
                'name' => $extraPersonAddon ? $extraPersonAddon->name : 'Tambah Orang',
                'price' => $extraPrice,
                'quantity' => $extraPeople,
                'subtotal' => $subtotal,
            ];

            $additionalCharge += $subtotal;
        }

        $totalPrice = $basePrice + $additionalCharge;

        return [
            'package_id' => $packageId,
            'base_price' => $basePrice,
            'additional_charge' => $additionalCharge,
            'total_price' => $totalPrice,
            'addon_items' => $addonItems,
        ];
    }
}
