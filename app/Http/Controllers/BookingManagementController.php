<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BookingPackage;
use App\Models\BookingPackageItem;
use App\Models\BookingAddon;
use App\Models\Product;
use App\Models\AuditLog;
use App\Services\LandingPageSyncService;
use Illuminate\Support\Facades\Schema;

class BookingManagementController extends Controller
{
    public function index()
    {
        $relations = Schema::hasTable('booking_package_items')
            ? ['packageItems.product']
            : [];
        $packages = BookingPackage::with($relations)->orderBy('sort_order')->orderBy('id')->get();
        $groupedPackages = $packages->groupBy('category_key');
        $addons = BookingAddon::orderBy('id')->get();
        $products = Product::orderBy('name')->get();

        $categoryMeta = [
            'family_graduation' => [
                'label' => 'Family / Graduation',
                'icon' => 'fa-users',
                'color' => 'blue',
                'landing_key' => 'family',
            ],
            'prewedding_indoor' => [
                'label' => 'Prewedding Indoor',
                'icon' => 'fa-heart',
                'color' => 'pink',
                'landing_key' => 'prewed',
            ],
            'studio_outdoor' => [
                'label' => 'Studio Outdoor',
                'icon' => 'fa-camera-retro',
                'color' => 'emerald',
                'landing_key' => 'outdoor',
            ],
            'sewa_event' => [
                'label' => 'Sewa Event',
                'icon' => 'fa-calendar-star',
                'color' => 'amber',
                'landing_key' => 'event',
            ],
        ];

        return view('booking.management.index', compact('packages', 'groupedPackages', 'addons', 'products', 'categoryMeta'));
    }

    /**
     * Update a single package price, features, & stock items
     */
    public function updatePackage(Request $request, BookingPackage $package, LandingPageSyncService $syncService)
    {
        $validated = $request->validate([
            'price' => 'required|numeric|min:0',
            'max_people' => 'nullable|integer|min:1',
            'bg' => 'nullable|string|max:255',
            'pose' => 'nullable|string|max:255',
            'members' => 'nullable|string|max:255',
            'costume' => 'nullable|string|max:255',
            'print' => 'nullable|string|max:255',
            'softfile' => 'nullable|string|max:255',
            'stock_items' => 'nullable|array',
            'stock_items.*.product_id' => 'required_with:stock_items|exists:products,id',
            'stock_items.*.quantity' => 'required_with:stock_items|integer|min:1',
        ]);

        $before = $package->load('packageItems')->toArray();

        $currentFeatures = $package->features;
        $updatedFeatures = [
            'bg' => $validated['bg'] ?? ($currentFeatures['bg'] ?? '-'),
            'pose' => $validated['pose'] ?? ($currentFeatures['pose'] ?? '-'),
            'members' => $validated['members'] ?? ($currentFeatures['members'] ?? ($validated['max_people'] ? "Maks. {$validated['max_people']} Orang" : 'Unlimited member')),
            'costume' => $validated['costume'] ?? ($currentFeatures['costume'] ?? '-'),
            'print' => $validated['print'] ?? ($currentFeatures['print'] ?? '-'),
            'softfile' => $validated['softfile'] ?? ($currentFeatures['softfile'] ?? 'G-Drive Link'),
        ];

        if ($package->category_key === 'family_graduation' && !empty($validated['max_people'])) {
            $updatedFeatures['members'] = "Maks. {$validated['max_people']} Orang";
        }

        // Update legacy_label dynamically if price changes
        $priceK = number_format((float) $validated['price'] / 1000, 0, ',', '.') . 'k';
        if ($package->category_key === 'family_graduation') {
            $maxStr = !empty($validated['max_people']) ? " (max {$validated['max_people']} orang)" : '';
            $legacyLabel = "{$package->name} {$priceK}{$maxStr}";
        } elseif ($package->category_key === 'prewedding_indoor') {
            $legacyLabel = "{$package->name} {$priceK}";
        } else {
            $legacyLabel = "{$package->name} ({$priceK})";
        }

        $package->update([
            'price' => $validated['price'],
            'max_people' => $validated['max_people'] ?? $package->max_people,
            'legacy_label' => $legacyLabel,
            'features_json' => json_encode($updatedFeatures),
        ]);

        // Sync stock items to deduct when booking completes
        $this->syncPackageItems($package, $request->input('stock_items', []));

        $freshPackage = $package->fresh()->load('packageItems.product');
        $afterData = $freshPackage->toArray();
        $afterData['stock_items_summary'] = $freshPackage->packageItems->map(function ($pi) {
            return ($pi->product ? $pi->product->name : 'Produk #' . $pi->product_id) . ' (-' . $pi->quantity . ')';
        })->implode(', ') ?: 'Tidak ada';

        $before['stock_items_summary'] = collect($before['package_items'] ?? [])->map(function ($pi) {
            $pName = $pi['product']['name'] ?? ('Produk #' . ($pi['product_id'] ?? ''));
            return $pName . ' (-' . ($pi['quantity'] ?? 1) . ')';
        })->implode(', ') ?: 'Tidak ada';

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'package price updated',
            'details' => [
                'before' => $before,
                'after' => $afterData,
            ],
        ]);

        // Automatically sync updated prices to Landing Page asynchronously
        try {
            $syncService->syncStaticFiles(true);
        } catch (\Throwable $e) {
            // Non-blocking
        }

        return redirect()->back()->with('success', "Paket {$package->name} ({$package->category_label}) berhasil diperbarui & disinkronkan!");
    }

    /**
     * Sync physical inventory items associated with a BookingPackage
     */
    private function syncPackageItems(BookingPackage $package, array $stockItems): void
    {
        if (!Schema::hasTable('booking_package_items')) {
            return;
        }

        $package->packageItems()->delete();

        $merged = [];
        foreach ($stockItems as $item) {
            $pid = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['quantity'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $merged[$pid] = ($merged[$pid] ?? 0) + $qty;
            }
        }

        foreach ($merged as $productId => $qty) {
            BookingPackageItem::create([
                'booking_package_id' => $package->id,
                'product_id' => $productId,
                'quantity' => $qty,
            ]);
        }
    }

    /**
     * Bulk update all package prices at once
     */
    public function bulkUpdatePackages(Request $request, LandingPageSyncService $syncService)
    {
        $request->validate([
            'packages' => 'required|array',
            'packages.*.price' => 'required|numeric|min:0',
            'packages.*.max_people' => 'nullable|integer|min:1',
        ]);

        foreach ($request->input('packages', []) as $id => $data) {
            $package = BookingPackage::find($id);
            if (!$package) {
                continue;
            }

            $price = (float) ($data['price'] ?? $package->price);
            $maxPeople = isset($data['max_people']) && $data['max_people'] !== '' ? (int) $data['max_people'] : $package->max_people;

            $features = $package->features;
            if (isset($data['bg'])) $features['bg'] = $data['bg'];
            if (isset($data['pose'])) $features['pose'] = $data['pose'];
            if (isset($data['members'])) $features['members'] = $data['members'];
            if (isset($data['costume'])) $features['costume'] = $data['costume'];
            if (isset($data['print'])) $features['print'] = $data['print'];
            if (isset($data['softfile'])) $features['softfile'] = $data['softfile'];

            if ($package->category_key === 'family_graduation' && $maxPeople) {
                $features['members'] = "Maks. {$maxPeople} Orang";
            }

            $priceK = number_format($price / 1000, 0, ',', '.') . 'k';
            if ($package->category_key === 'family_graduation') {
                $maxStr = $maxPeople ? " (max {$maxPeople} orang)" : '';
                $legacyLabel = "{$package->name} {$priceK}{$maxStr}";
            } elseif ($package->category_key === 'prewedding_indoor') {
                $legacyLabel = "{$package->name} {$priceK}";
            } else {
                $legacyLabel = "{$package->name} ({$priceK})";
            }

            $package->update([
                'price' => $price,
                'max_people' => $maxPeople,
                'legacy_label' => $legacyLabel,
                'features_json' => json_encode($features),
            ]);
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'bulk package prices updated',
            'details' => ['updated_count' => count($request->input('packages', []))],
        ]);

        try {
            $syncService->syncStaticFiles(true);
        } catch (\Throwable $e) {
            // Non-blocking
        }

        return redirect()->back()->with('success', 'Seluruh harga paket berhasil disimpan & disinkronkan ke Landing Page!');
    }

    /**
     * Store a new addon (e.g. beyond Tambah Orang & Tambah Pose)
     */
    public function storeAddon(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
        ]);

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim($validated['name'])));

        $addon = BookingAddon::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'unit' => $validated['unit'] ?: 'item',
            'price' => $validated['price'],
            'is_active' => true,
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'booking addon created',
            'details' => $addon->toArray(),
        ]);

        return redirect()->back()->with('success', "Add-on '{$addon->name}' berhasil ditambahkan!");
    }

    /**
     * Update an addon price / name / active status
     */
    public function updateAddon(Request $request, BookingAddon $addon)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $before = $addon->toArray();

        $addon->update([
            'name' => $validated['name'],
            'unit' => $validated['unit'] ?: $addon->unit,
            'price' => $validated['price'],
            'is_active' => $request->has('is_active') ? (bool) $request->boolean('is_active') : $addon->is_active,
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'booking addon updated',
            'details' => [
                'before' => $before,
                'after' => $addon->fresh()->toArray(),
            ],
        ]);

        return redirect()->back()->with('success', "Harga Add-on '{$addon->name}' berhasil diperbarui menjadi Rp " . number_format((float) $addon->price, 0, ',', '.') . "!");
    }

    /**
     * Delete custom addon (protects core Tambah Orang & Tambah Pose from accidental deletion, or allows deleting extra addons)
     */
    public function destroyAddon(BookingAddon $addon)
    {
        if (in_array($addon->slug, ['tambah_orang', 'tambah_pose'])) {
            return redirect()->back()->with('error', 'Add-on utama (Tambah Orang / Tambah Pose) tidak dapat dihapus, namun Anda dapat mengubah harganya.');
        }

        $addonData = $addon->toArray();
        $name = $addon->name;
        $addon->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'booking addon deleted',
            'details' => $addonData,
        ]);

        return redirect()->back()->with('success', "Add-on '{$name}' berhasil dihapus!");
    }
}
