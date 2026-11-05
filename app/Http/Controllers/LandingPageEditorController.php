<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BookingPackage;
use App\Models\Setting;
use App\Models\AuditLog;
use App\Services\LandingPageSyncService;
use Illuminate\Support\Facades\File;

class LandingPageEditorController extends Controller
{
    public function index(LandingPageSyncService $syncService)
    {
        $syncService->ensureInitialized();

        $galleryList = $syncService->getGalleryList();
        $top3List = $syncService->getTop3Gallery();
        $packages = BookingPackage::orderBy('sort_order')->orderBy('id')->get();
        $pricingPreview = $syncService->buildPricingDataArray();

        $localRepoPath = $syncService->getLocalRepoPath();
        $localRepoExists = File::isDirectory($localRepoPath);

        $availableAssetImages = $galleryList;
        $assetDirs = [
            $localRepoPath . DIRECTORY_SEPARATOR . 'asset',
            $syncService->getBuildPath() . DIRECTORY_SEPARATOR . 'asset',
            $syncService->getPublicPreviewAssetPath(),
        ];
        foreach ($assetDirs as $dir) {
            if (File::isDirectory($dir)) {
                foreach (File::files($dir) as $fileObj) {
                    $ext = strtolower($fileObj->getExtension());
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $rel = 'asset/' . $fileObj->getFilename();
                        if (!in_array($rel, $availableAssetImages, true)) {
                            $availableAssetImages[] = $rel;
                        }
                    }
                }
            }
        }

        $savedProtocol = strtolower(trim((string) Setting::getValue('ftp_protocol', '')));
        if (!in_array($savedProtocol, ['ftp', 'ftps', 'sftp'], true)) {
            $savedProtocol = Setting::getValue('ftp_ssl', '0') === '1' ? 'ftps' : 'ftp';
        }

        $ftpHost = trim((string) Setting::getValue('ftp_host', ''));
        $ftpUsername = trim((string) Setting::getValue('ftp_username', ''));
        $ftpHasPassword = !empty(Setting::getValue('ftp_password', ''));
        $isFtpConfigured = !empty($ftpHost) && !empty($ftpUsername) && $ftpHasPassword;

        $settings = [
            'landing_local_path' => $localRepoPath,
            'ftp_enabled' => '1',
            'ftp_protocol' => $savedProtocol,
            'ftp_host' => $ftpHost,
            'ftp_port' => Setting::getValue('ftp_port', $savedProtocol === 'sftp' ? '22' : '21'),
            'ftp_username' => $ftpUsername,
            'ftp_has_password' => $ftpHasPassword,
            'is_ftp_configured' => $isFtpConfigured,
            'ftp_root' => Setting::getValue('ftp_root', '/public_html'),
            'ftp_ssl' => $savedProtocol === 'ftps' ? '1' : Setting::getValue('ftp_ssl', '0'),
            'ftp_passive' => Setting::getValue('ftp_passive', '1'),
            'sync_status' => Setting::getValue('landing_sync_status', 'idle'),
            'last_synced_at' => Setting::getValue('landing_last_synced_at', null),
            'last_sync_message' => Setting::getValue('landing_last_sync_message', 'Belum disinkronisasi'),
        ];

        return view('landing_editor.index', compact(
            'galleryList',
            'top3List',
            'packages',
            'pricingPreview',
            'localRepoExists',
            'availableAssetImages',
            'settings'
        ));
    }

    /**
     * Stage/Cache foto baru ke folder preview sementara (belum disimpan ke DB / FTP sampai klik Save Changes)
     */
    public function stageUploadPhoto(Request $request, LandingPageSyncService $syncService)
    {
        // 1. Tangani jika ukuran request melebihi batas post_max_size PHP
        // Pada kondisi ini PHP otomatis mengosongkan $_FILES dan $_POST namun $_SERVER['CONTENT_LENGTH'] terisi
        if (empty($_FILES) && empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
            $maxPost = ini_get('post_max_size');
            $maxUpload = ini_get('upload_max_filesize');
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            return response()->json([
                'success' => false,
                'message' => "Ukuran file terlalu besar untuk kapasitas upload server saat ini (post_max_size: {$maxPost}, upload_max_filesize: {$maxUpload}). Silakan gunakan foto yang lebih kecil atau sesuaikan batas di php.ini server.",
            ], 413);
        }

        // 2. Periksa error upload bawaan PHP pada file sebelum proses validasi
        $photo = $request->file('photo');
        if ($photo && !$photo->isValid()) {
            $error = $photo->getError();
            $maxUpload = ini_get('upload_max_filesize');
            $errorMsg = match ($error) {
                UPLOAD_ERR_INI_SIZE => "Ukuran file melebihi batas upload_max_filesize di php.ini server ({$maxUpload}). Silakan gunakan foto yang lebih kecil atau naikkan limit di php.ini.",
                UPLOAD_ERR_FORM_SIZE => "Ukuran file melebihi batas maksimal formulir.",
                UPLOAD_ERR_PARTIAL => "File foto hanya berhasil terunggah sebagian. Silakan coba kembali.",
                UPLOAD_ERR_NO_FILE => "Tidak ada file foto yang dipilih.",
                UPLOAD_ERR_NO_TMP_DIR => "Folder temporary upload PHP tidak ditemukan di server.",
                UPLOAD_ERR_CANT_WRITE => "Gagal menulis file foto ke disk server. Periksa hak akses / permission folder.",
                default => "Gagal mengunggah foto (Kode PHP: {$error}).",
            };
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            return response()->json([
                'success' => false,
                'message' => $errorMsg,
            ], 422);
        }

        try {
            $request->validate([
                'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
                'custom_name' => 'nullable|string|max:60',
            ], [
                'photo.required' => 'Pilih file foto terlebih dahulu.',
                'photo.image' => 'File yang dipilih harus berupa file gambar valid.',
                'photo.mimes' => 'Format gambar harus berupa JPG, JPEG, PNG, atau WEBP.',
                'photo.max' => 'Ukuran foto maksimal adalah 10 MB.',
            ]);

            $relativePath = $syncService->uploadGalleryPhoto(
                $request->file('photo'),
                $request->input('custom_name')
            );

            $filename = basename(str_replace('\\', '/', $relativePath));

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'landing gallery photo uploaded',
                'details' => [
                    'filename' => $filename,
                    'relative_path' => $relativePath,
                    'custom_name' => $request->input('custom_name') ?: '-',
                ],
            ]);

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            return response()->json([
                'success' => true,
                'path' => $relativePath,
                'filename' => $filename,
                'preview_url' => asset('landing-assets/' . $filename),
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            return response()->json([
                'success' => false,
                'message' => $ve->validator->errors()->first() ?: 'Validasi file gagal.',
                'errors' => $ve->validator->errors()->toArray(),
            ], 422);
        } catch (\Throwable $e) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengunggah foto: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Simpan seluruh perubahan (Top 3, Galeri, Harga Paket, dan Konfigurasi FTP/FTPS/SFTP) sekaligus ketika klik "Save Changes"
     */
    public function saveAll(Request $request, LandingPageSyncService $syncService)
    {
        $hasSavedPassword = !empty(Setting::getValue('ftp_password', ''));

        $validated = $request->validate([
            'ftp_protocol' => 'required|string|in:ftp,ftps,sftp',
            'ftp_host' => 'required|string|max:255',
            'ftp_port' => 'required|integer|min:1|max:65535',
            'ftp_username' => 'required|string|max:255',
            'ftp_password' => $hasSavedPassword ? 'nullable|string|max:255' : 'required|string|max:255',
            'ftp_root' => 'required|string|max:255',
            'ftp_passive' => 'nullable|boolean',
            'top3' => 'nullable|array|size:3',
            'top3.*.image' => 'required_with:top3|string',
            'top3.*.title' => 'required_with:top3|string|max:100',
            'images' => 'nullable|array|min:1',
            'images.*' => 'required|string',
            'staged_uploads' => 'nullable|array',
            'staged_uploads.*' => 'required|string',
            'packages' => 'nullable|array',
            'packages.*.price' => 'required|numeric|min:0',
            'packages.*.max_people' => 'nullable|integer|min:1',
        ]);

        // 1. Simpan Konfigurasi FTP/FTPS/SFTP (Wajib)
        $protocol = strtolower($validated['ftp_protocol']);
        Setting::setValue('ftp_enabled', '1');
        Setting::setValue('ftp_protocol', $protocol);
        Setting::setValue('ftp_host', trim($validated['ftp_host']));
        Setting::setValue('ftp_port', (string) $validated['ftp_port']);
        Setting::setValue('ftp_username', trim($validated['ftp_username']));
        if ($request->filled('ftp_password')) {
            Setting::setValue('ftp_password', (string) $request->input('ftp_password'));
        }
        Setting::setValue('ftp_root', trim($validated['ftp_root']));
        Setting::setValue('ftp_ssl', $protocol === 'ftps' ? '1' : '0');
        Setting::setValue('ftp_passive', $request->boolean('ftp_passive') ? '1' : '0');

        // Helper sanitasi path gambar agar bebas dari Path Traversal (hanya izinkan asset/nama_file.[jpg|jpeg|png|webp])
        $sanitizeAssetPath = function (string $rawPath): ?string {
            $clean = preg_replace('/\?.*$/', '', trim(str_replace('\\', '/', $rawPath)));
            $base = preg_replace('/[^A-Za-z0-9._-]/', '', basename($clean));
            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            if ($base === '' || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return null;
            }
            return 'asset/' . $base;
        };

        // 2. Simpan Top 3 Galeri
        if (!empty($validated['top3'])) {
            $safeTop3 = [];
            foreach (array_values($validated['top3']) as $card) {
                $safeImg = $sanitizeAssetPath((string) ($card['image'] ?? ''));
                if ($safeImg) {
                    $safeTop3[] = [
                        'image' => $safeImg,
                        'title' => strip_tags(trim((string) ($card['title'] ?? 'Galeri Studio'))),
                    ];
                }
            }
            if (count($safeTop3) === 3) {
                Setting::setValue('landing_top3_json', $safeTop3);
            }
        }

        // 3. Simpan Daftar & Urutan Galeri (hanya upload file gambar yang baru ditambahkan & tervalidasi)
        $extraAssets = [];
        if (!empty($validated['images'])) {
            $cleanImages = array_values(array_filter(array_map($sanitizeAssetPath, $validated['images'])));
            if (!empty($cleanImages)) {
                Setting::setValue('landing_gallery_json', $cleanImages);
            }
        }
        if (!empty($validated['staged_uploads'])) {
            $extraAssets = array_values(array_filter(array_map($sanitizeAssetPath, $validated['staged_uploads'])));
        }

        // 4. Simpan Harga Paket (jika ada perubahan di tab Harga Paket)
        if (!empty($validated['packages'])) {
            foreach ($validated['packages'] as $pkgId => $pkgData) {
                $pkg = BookingPackage::find($pkgId);
                if ($pkg) {
                    $features = $pkg->features;
                    $maxPeople = isset($pkgData['max_people']) && $pkgData['max_people'] !== '' ? (int) $pkgData['max_people'] : null;
                    if ($pkg->category_key === 'family_graduation' && $maxPeople) {
                        $features['members'] = "Maks. {$maxPeople} Orang";
                    }
                    $pkg->update([
                        'price' => (float) $pkgData['price'],
                        'max_people' => $maxPeople,
                        'features_json' => $features,
                    ]);
                }
            }
        }

        // 5. Generate script.js & index.html dan push ke FTP/FTPS/SFTP secara Asynchronous
        $syncService->syncStaticFiles(true, $extraAssets);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'landing page editor updated',
            'details' => [
                'protocol' => strtoupper($protocol),
                'host' => $validated['ftp_host'],
                'remote_root' => $validated['ftp_root'],
                'total_gallery_images' => isset($cleanImages) ? count($cleanImages) : count($syncService->getGalleryList()),
                'newly_staged_photos' => !empty($extraAssets) ? implode(', ', $extraAssets) : 'Tidak ada foto baru',
                'top3_titles' => !empty($validated['top3']) ? implode(', ', array_column($validated['top3'], 'title')) : '-',
            ],
        ]);

        return redirect()->back()->with('skip_ftp_modal', true)->with('success', 'Seluruh perubahan disimpan & sedang disinkronkan ke server ' . strtoupper($protocol) . '!');
    }

    /**
     * Login FTP/FTPS/SFTP -> Cek Login Status -> Cek Ketersediaan File -> Download Asset ke Server POS -> Deliver ke Admin
     */
    public function updateSettings(Request $request, LandingPageSyncService $syncService)
    {
        $savedPassword = (string) Setting::getValue('ftp_password', '');
        $hasSavedPassword = $savedPassword !== '';

        $validated = $request->validate([
            'ftp_protocol' => 'required|string|in:ftp,ftps,sftp',
            'ftp_host' => 'required|string|max:255',
            'ftp_port' => 'required|integer|min:1|max:65535',
            'ftp_username' => 'required|string|max:255',
            'ftp_password' => $hasSavedPassword ? 'nullable|string|max:255' : 'required|string|max:255',
            'ftp_root' => 'required|string|max:255',
            'ftp_passive' => 'nullable|boolean',
        ], [
            'ftp_host.required' => 'Host FTP/SFTP wajib diisi.',
            'ftp_port.required' => 'Port wajib diisi.',
            'ftp_username.required' => 'Username wajib diisi.',
            'ftp_password.required' => 'Password wajib diisi.',
            'ftp_root.required' => 'Remote Root Folder wajib diisi.',
        ]);

        $protocol = strtolower($validated['ftp_protocol']);
        $effectivePassword = $request->filled('ftp_password')
            ? (string) $request->input('ftp_password')
            : $savedPassword;

        try {
            // Jalankan alur: Login FTP -> Cek Login Status -> Cek Ketersediaan File -> Download Asset ke Server POS
            $pullResult = $syncService->loginCheckAndPullAssets([
                'ftp_protocol' => $protocol,
                'ftp_host' => trim($validated['ftp_host']),
                'ftp_port' => (int) $validated['ftp_port'],
                'ftp_username' => trim($validated['ftp_username']),
                'ftp_password' => $effectivePassword,
                'ftp_root' => trim($validated['ftp_root']),
                'ftp_passive' => $request->boolean('ftp_passive'),
            ]);
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return redirect()->back()->withInput($request->except('ftp_password'))->with('error', $e->getMessage());
        }

        // Simpan kredensial yang telah terverifikasi
        Setting::setValue('ftp_protocol', $protocol);
        Setting::setValue('ftp_enabled', '1');
        Setting::setValue('ftp_host', trim($validated['ftp_host']));
        Setting::setValue('ftp_port', (string) $validated['ftp_port']);
        Setting::setValue('ftp_username', trim($validated['ftp_username']));
        Setting::setValue('ftp_password', $effectivePassword);
        Setting::setValue('ftp_root', trim($validated['ftp_root']));
        Setting::setValue('ftp_ssl', $protocol === 'ftps' ? '1' : '0');
        Setting::setValue('ftp_passive', $request->boolean('ftp_passive') ? '1' : '0');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'landing ftp config updated',
            'details' => [
                'protocol' => strtoupper($protocol),
                'host' => trim($validated['ftp_host']),
                'port' => (int) $validated['ftp_port'],
                'username' => trim($validated['ftp_username']),
                'remote_root' => trim($validated['ftp_root']),
                'downloaded_files_count' => count($pullResult['downloaded_files'] ?? []),
                'downloaded_assets_count' => $pullResult['downloaded_asset_count'] ?? 0,
            ],
        ]);

        session()->flash('skip_ftp_modal', true);
        session()->flash('success', $pullResult['message']);

        if ($request->expectsJson()) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            return response()->json($pullResult);
        }

        return redirect()->back()->with('skip_ftp_modal', true)->with('success', $pullResult['message']);
    }

    /**
     * Legacy individual endpoints kept for compatibility
     */
    public function uploadPhoto(Request $request, LandingPageSyncService $syncService)
    {
        return $this->stageUploadPhoto($request, $syncService);
    }

    public function deletePhoto(Request $request, LandingPageSyncService $syncService)
    {
        return redirect()->back()->with('skip_ftp_modal', true);
    }

    public function updateGalleryOrder(Request $request, LandingPageSyncService $syncService)
    {
        return $this->saveAll($request, $syncService);
    }

    public function updateTop3(Request $request, LandingPageSyncService $syncService)
    {
        return $this->saveAll($request, $syncService);
    }

    public function syncNow(LandingPageSyncService $syncService)
    {
        $syncService->syncStaticFiles(true);
        return redirect()->back()->with('skip_ftp_modal', true)->with('success', 'Sinkronisasi berhasil dijalankan!');
    }

    public function pushFtpNow(LandingPageSyncService $syncService)
    {
        try {
            $syncService->syncStaticFiles(false);
            $res = $syncService->pushViaFtp();
            return redirect()->back()->with('skip_ftp_modal', true)->with('success', $res['message']);
        } catch (\Throwable $e) {
            return redirect()->back()->with('skip_ftp_modal', true)->with('error', 'Gagal unggah: ' . $e->getMessage());
        }
    }

    public function exportZip(LandingPageSyncService $syncService)
    {
        try {
            $zipPath = $syncService->createZipArchive();
            return response()->download($zipPath, 'dthree-studio-landing-page-static.zip');
        } catch (\Throwable $e) {
            return redirect()->back()->with('skip_ftp_modal', true)->with('error', 'Gagal membuat ZIP: ' . $e->getMessage());
        }
    }
}
