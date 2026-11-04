<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use ZipArchive;
use Illuminate\Support\Facades\File;

class BackupController extends Controller
{
    /**
     * Strict whitelist of database tables allowed for Backup & Restore
     * Ordered by foreign-key dependency so parent tables are restored before child tables.
     */
    protected const ALLOWED_TABLES = [
        // Master
        'categories',
        'products',
        'booking_packages',
        'booking_package_items',
        'booking_addons',
        // Operational
        'transactions',
        'transaction_items',
        'bookings',
        'booking_addon_details',
        // System
        'users',
        'settings',
        'audit_logs',
    ];

    public function index()
    {
        if (auth()->user()->role !== 'admin') abort(403);
        
        $backups = [];
        $backupsDir = storage_path('app/backups');
        
        if (File::exists($backupsDir)) {
            $files = File::files($backupsDir);
            foreach ($files as $file) {
                if (strtolower($file->getExtension()) === 'zip') {
                    $backups[] = [
                        'name' => $file->getFilename(),
                        'size' => round($file->getSize() / 1024, 2) . ' KB',
                        'date' => $file->getMTime(),
                        'path' => $file->getPathname()
                    ];
                }
            }
        }
        
        // Sort by date desc
        usort($backups, function($a, $b) {
            return $b['date'] <=> $a['date'];
        });

        return view('settings.backup', compact('backups'));
    }

    public function create(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        
        $request->validate([
            'options' => 'required|array',
            'options.*' => 'string|in:master,operational,system',
        ]);
        
        $tablesToBackup = [];
        if (in_array('master', $request->options, true)) {
            $tablesToBackup = array_merge($tablesToBackup, [
                'categories',
                'products',
                'booking_packages',
                'booking_package_items',
                'booking_addons',
            ]);
        }
        if (in_array('operational', $request->options, true)) {
            $tablesToBackup = array_merge($tablesToBackup, [
                'transactions',
                'transaction_items',
                'bookings',
                'booking_addon_details',
            ]);
        }
        if (in_array('system', $request->options, true)) {
            $tablesToBackup = array_merge($tablesToBackup, [
                'users',
                'settings',
                'audit_logs',
            ]);
        }
        
        $tablesToBackup = array_values(array_intersect(self::ALLOWED_TABLES, array_unique($tablesToBackup)));
        if (empty($tablesToBackup)) {
            return back()->with('error', 'Pilih minimal satu opsi backup.');
        }

        $tempDir = storage_path('app/temp_backup_' . time() . '_' . bin2hex(random_bytes(4)));
        File::makeDirectory($tempDir, 0755, true);

        try {
            $tableHashes = [];

            // Fetch Data and save to JSON
            foreach ($tablesToBackup as $table) {
                if (Schema::hasTable($table)) {
                    $data = DB::table($table)->get();
                    $jsonPayload = json_encode($data, JSON_UNESCAPED_UNICODE);
                    File::put($tempDir . DIRECTORY_SEPARATOR . $table . '.json', $jsonPayload);
                    $tableHashes[$table] = hash('sha256', (string) $jsonPayload);
                }
            }

            // Add metadata & HMAC integrity signature
            $batch = DB::table('migrations')->max('batch') ?? 0;
            $createdAt = now()->toDateTimeString();
            $metadata = [
                'app_version' => config('app.version', '1.0'),
                'migration_batch' => $batch,
                'tables' => $tablesToBackup,
                'table_hashes' => $tableHashes,
                'created_at' => $createdAt,
            ];
            $metadata['signature'] = hash_hmac(
                'sha256',
                json_encode([$metadata['app_version'], $metadata['migration_batch'], $metadata['tables'], $tableHashes, $createdAt]),
                (string) config('app.key', 'dthree-pos-backup-key')
            );

            File::put($tempDir . DIRECTORY_SEPARATOR . 'metadata.json', json_encode($metadata, JSON_PRETTY_PRINT));

            // Create ZIP
            $safeVersion = preg_replace('/[^A-Za-z0-9._-]/', '', (string) config('app.version', '1.0'));
            $zipFileName = 'backup_v' . $safeVersion . '_' . date('Ymd_His') . '.zip';
            $backupsDir = storage_path('app/backups');
            if (!File::exists($backupsDir)) {
                File::makeDirectory($backupsDir, 0755, true, true);
            }
            $zipPath = $backupsDir . DIRECTORY_SEPARATOR . $zipFileName;

            $zip = new ZipArchive;
            $res = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($res === TRUE) {
                $files = File::files($tempDir);
                foreach ($files as $file) {
                    $zip->addFile($file->getPathname(), $file->getFilename());
                }
                $zip->close();
            } else {
                throw new \RuntimeException('Gagal membuat arsip ZIP backup.');
            }
        } finally {
            // Always clean up temporary plaintext JSON folder!
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
        }

        // 10 Slot Rolling Backup Logic
        $allBackups = [];
        $files = File::files($backupsDir);
        foreach ($files as $file) {
            if (strtolower($file->getExtension()) === 'zip') {
                $allBackups[] = [
                    'path' => $file->getPathname(),
                    'time' => $file->getMTime()
                ];
            }
        }

        // Sort by time descending (newest first)
        usort($allBackups, function($a, $b) {
            return $b['time'] <=> $a['time'];
        });

        // Delete if more than 10
        if (count($allBackups) > 10) {
            $filesToDelete = array_slice($allBackups, 10);
            foreach ($filesToDelete as $oldFile) {
                File::delete($oldFile['path']);
            }
        }

        \App\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'sistem backup dibuat',
            'details' => [
                'file' => $zipFileName,
                'options' => $request->options,
                'tables' => $tablesToBackup,
            ],
        ]);

        return back()->with('success', 'Backup berhasil dibuat: ' . $zipFileName);
    }
    
    public function download($fileName)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        
        // Prevent Path Traversal
        $safeName = basename((string) $fileName);
        if ($safeName !== $fileName || !preg_match('/^backup_[A-Za-z0-9._-]+\.zip$/', $safeName)) {
            abort(400, 'Nama file backup tidak valid.');
        }

        $backupsDir = realpath(storage_path('app/backups'));
        $fullPath = $backupsDir ? realpath($backupsDir . DIRECTORY_SEPARATOR . $safeName) : false;
        
        if ($fullPath && $backupsDir && str_starts_with($fullPath, $backupsDir) && File::exists($fullPath)) {
            return response()->download($fullPath);
        }
        
        return back()->with('error', 'File tidak ditemukan: ' . $safeName);
    }
    
    public function delete($fileName)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        
        // Prevent Path Traversal
        $safeName = basename((string) $fileName);
        if ($safeName !== $fileName || !preg_match('/^backup_[A-Za-z0-9._-]+\.zip$/', $safeName)) {
            abort(400, 'Nama file backup tidak valid.');
        }

        $backupsDir = realpath(storage_path('app/backups'));
        $fullPath = $backupsDir ? realpath($backupsDir . DIRECTORY_SEPARATOR . $safeName) : false;
        
        if ($fullPath && $backupsDir && str_starts_with($fullPath, $backupsDir) && File::exists($fullPath)) {
            File::delete($fullPath);

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'sistem backup dihapus',
                'details' => ['file' => $safeName],
            ]);

            return back()->with('success', 'Backup berhasil dihapus.');
        }
        
        return back()->with('error', 'File tidak ditemukan: ' . $safeName);
    }
    
    public function restore(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        
        $request->validate([
            'backup_file' => 'required|file|mimes:zip|max:51200'
        ]);

        $zipFile = $request->file('backup_file');
        $tempDir = storage_path('app/temp_restore_' . time() . '_' . bin2hex(random_bytes(4)));
        File::makeDirectory($tempDir, 0755, true);

        $zip = new ZipArchive;
        if ($zip->open($zipFile->getPathname()) !== TRUE) {
            File::deleteDirectory($tempDir);
            return back()->with('error', 'Gagal membuka file ZIP.');
        }

        // SECURITY CHECK 1: Prevent Zip Slip (Path Traversal) & Arbitrary File Extraction (Webshell/PHP/Env Hijacking)
        $allowedZipFiles = array_map(fn ($t) => $t . '.json', self::ALLOWED_TABLES);
        $allowedZipFiles[] = 'metadata.json';

        $maxTotalUncompressed = 100 * 1024 * 1024; // 100 MB max uncompressed limit (Anti Zip-Bomb)
        $totalUncompressed = 0;

        if ($zip->numFiles > 30) {
            $zip->close();
            File::deleteDirectory($tempDir);
            return back()->with('error', 'File ZIP ditolak: jumlah file di dalam arsip melebihi batas wajar.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            $stat = $zip->statIndex($i);
            $totalUncompressed += (int) ($stat['size'] ?? 0);

            if (
                $entryName === false ||
                str_contains($entryName, '..') ||
                str_contains($entryName, '/') ||
                str_contains($entryName, '\\') ||
                !in_array($entryName, $allowedZipFiles, true)
            ) {
                $zip->close();
                File::deleteDirectory($tempDir);
                return back()->with('error', 'Keamanan: Arsip ZIP ditolak karena mengandung file asing atau upaya manipulasi path (' . htmlspecialchars((string) $entryName) . ').');
            }

            if ($totalUncompressed > $maxTotalUncompressed) {
                $zip->close();
                File::deleteDirectory($tempDir);
                return back()->with('error', 'Keamanan: Ukuran data di dalam ZIP melebihi batas aman (100 MB).');
            }
        }

        $zip->extractTo($tempDir);
        $zip->close();

        if (!File::exists($tempDir . DIRECTORY_SEPARATOR . 'metadata.json')) {
            File::deleteDirectory($tempDir);
            return back()->with('error', 'File metadata.json tidak ditemukan. File backup tidak valid.');
        }

        $metadata = json_decode(File::get($tempDir . DIRECTORY_SEPARATOR . 'metadata.json'), true);
        if (!is_array($metadata) || empty($metadata['tables']) || !is_array($metadata['tables'])) {
            File::deleteDirectory($tempDir);
            return back()->with('error', 'Struktur metadata.json rusak atau tidak valid.');
        }

        // SECURITY CHECK 2: Verify table hashes if present in backup metadata
        if (!empty($metadata['table_hashes']) && is_array($metadata['table_hashes'])) {
            foreach ($metadata['table_hashes'] as $tName => $expectedHash) {
                $tFile = $tempDir . DIRECTORY_SEPARATOR . basename((string) $tName) . '.json';
                if (File::exists($tFile)) {
                    $actualHash = hash('sha256', (string) File::get($tFile));
                    if (!hash_equals((string) $expectedHash, $actualHash)) {
                        File::deleteDirectory($tempDir);
                        return back()->with('error', "Keamanan: Integritas file {$tName}.json tidak cocok (file terdeteksi telah dimodifikasi di luar sistem).");
                    }
                }
            }
        }

        // SECURITY CHECK 3: Filter & order tables strictly against ALLOWED_TABLES whitelist
        $requestedTables = array_values(array_intersect(self::ALLOWED_TABLES, $metadata['tables']));
        if (empty($requestedTables)) {
            File::deleteDirectory($tempDir);
            return back()->with('error', 'Tidak ada tabel valid yang dapat di-restore dari file backup ini.');
        }

        $currentBatch = DB::table('migrations')->max('batch') ?? 0;
        
        try {
            DB::beginTransaction();
            
            // Disable foreign key checks for restore (cross-DB compatible for Linux/MySQL/SQLite)
            Schema::disableForeignKeyConstraints();

            // Delete in reverse dependency order first, then insert in forward dependency order
            foreach (array_reverse($requestedTables) as $table) {
                if (File::exists($tempDir . DIRECTORY_SEPARATOR . $table . '.json') && Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }

            foreach ($requestedTables as $table) {
                $jsonPath = $tempDir . DIRECTORY_SEPARATOR . $table . '.json';
                if (File::exists($jsonPath) && Schema::hasTable($table)) {
                    $jsonContent = File::get($jsonPath);
                    $data = json_decode($jsonContent, true);

                    if (!is_array($data) || empty($data)) {
                        continue;
                    }

                    $columns = Schema::getColumnListing($table);
                    $mappedData = [];
                    
                    foreach ($data as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $newRow = [];
                        foreach ($row as $key => $value) {
                            // Mapping: Hanya ambil kolom yang memang ada di database saat ini & pastikan tipe skalar/null
                            if (in_array($key, $columns, true) && (is_scalar($value) || is_null($value))) {
                                $newRow[$key] = $value;
                            }
                        }
                        if (!empty($newRow)) {
                            $mappedData[] = $newRow;
                        }
                    }

                    // Insert in chunks to avoid memory/packet limits
                    foreach (array_chunk($mappedData, 500) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            }

            Schema::enableForeignKeyConstraints();
            DB::commit();

            File::deleteDirectory($tempDir);

            // Log action
            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'sistem restore',
                'details' => [
                    'version' => $metadata['app_version'] ?? '-',
                    'tables' => $requestedTables,
                ]
            ]);

            // Clear cache
            cache()->flush();

            $msg = 'Restore selesai dengan sukses (' . count($requestedTables) . ' tabel dipulihkan).';
            if (($metadata['migration_batch'] ?? 0) < $currentBatch) {
                $msg = 'Restore berhasil. Data versi lama telah diselaraskan ke struktur terbaru.';
            }

            return back()->with('success', $msg);

        } catch (\Exception $e) {
            // Hanya rollback jika transaksi masih aktif (mencegah error "no active transaction")
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Schema::enableForeignKeyConstraints();
            File::deleteDirectory($tempDir);
            return back()->with('error', 'Gagal melakukan restore: ' . $e->getMessage());
        }
    }
}
