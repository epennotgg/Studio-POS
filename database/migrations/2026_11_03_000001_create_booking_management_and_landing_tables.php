<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. booking_packages table
        if (!Schema::hasTable('booking_packages')) {
            Schema::create('booking_packages', function (Blueprint $table) {
                $table->id();
                $table->string('category_key'); // family_graduation, prewedding_indoor, studio_outdoor, sewa_event
                $table->string('landing_key')->nullable(); // family, prewed, outdoor, event
                $table->string('name'); // Internal POS name e.g. "Paket 1"
                $table->string('landing_name')->nullable(); // Landing page name e.g. "Family 1"
                $table->string('legacy_label')->nullable(); // Legacy label e.g. "Paket 1 250k (max 5 orang)"
                $table->decimal('price', 15, 2)->default(0);
                $table->integer('max_people')->nullable();
                $table->boolean('has_extra_person_charge')->default(false);
                $table->text('features_json')->nullable(); // JSON for bg, pose, members, costume, print, softfile
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 1b. booking_package_items table (stock deduction items per package)
        if (!Schema::hasTable('booking_package_items')) {
            Schema::create('booking_package_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('booking_package_id')->constrained('booking_packages')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->integer('quantity')->default(1);
                $table->timestamps();
            });
        }

        // 2. booking_addons table
        if (!Schema::hasTable('booking_addons')) {
            Schema::create('booking_addons', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // e.g. "Tambah Orang", "Tambah Pose"
                $table->string('slug')->nullable()->index(); // e.g. "tambah_orang", "tambah_pose"
                $table->string('unit')->default('item'); // e.g. "orang", "pose"
                $table->decimal('price', 15, 2)->default(50000);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 3. booking_addon_details table
        if (!Schema::hasTable('booking_addon_details')) {
            Schema::create('booking_addon_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('booking_id')->constrained('bookings')->onDelete('cascade');
                $table->unsignedBigInteger('addon_id')->nullable();
                $table->string('name');
                $table->decimal('price', 15, 2)->default(0);
                $table->integer('quantity')->default(1);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        // 4. settings table (for Landing Page Editor & FTP config)
        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->longText('value')->nullable();
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        // 5. Update bookings table
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bookings', 'final_payment_method')) {
                    $table->string('final_payment_method')->nullable()->after('payment_method');
                }
                if (!Schema::hasColumn('bookings', 'package_id')) {
                    $table->unsignedBigInteger('package_id')->nullable()->after('studio_category');
                }
            });
        }

        // 6. Update transactions table
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('transactions', 'final_payment_method')) {
                    $table->string('final_payment_method')->nullable()->after('payment_method');
                }
            });
        }

        // 7. Update transaction_items table (make product_id nullable & add product_name for booking auto-transactions)
        if (Schema::hasTable('transaction_items')) {
            Schema::table('transaction_items', function (Blueprint $table) {
                if (!Schema::hasColumn('transaction_items', 'product_name')) {
                    $table->string('product_name')->nullable()->after('product_id');
                }
            });

            try {
                Schema::table('transaction_items', function (Blueprint $table) {
                    $table->unsignedBigInteger('product_id')->nullable()->change();
                });
            } catch (\Throwable $e) {
                // Fallback raw SQL if doctrine/dbal is not used or SQLite
                $driver = DB::getDriverName();
                if ($driver === 'mysql' || $driver === 'mariadb') {
                    DB::statement('ALTER TABLE `transaction_items` MODIFY `product_id` BIGINT UNSIGNED NULL');
                }
            }
        }

        // Seed default packages if empty
        if (DB::table('booking_packages')->count() === 0) {
            $now = now();
            $defaultPackages = [
                // Family / Graduation
                [
                    'category_key' => 'family_graduation',
                    'landing_key' => 'family',
                    'name' => 'Paket 1',
                    'landing_name' => 'Family 1',
                    'legacy_label' => 'Paket 1 250k (max 5 orang)',
                    'price' => 250000,
                    'max_people' => 5,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '1 Background',
                        'pose' => '3 Pose',
                        'members' => 'Maks. 5 Orang',
                        'costume' => '1 Kostum Pribadi',
                        'print' => '3 Foto 8RS',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'category_key' => 'family_graduation',
                    'landing_key' => 'family',
                    'name' => 'Paket 2',
                    'landing_name' => 'Family 2',
                    'legacy_label' => 'Paket 2 450k (max 10 orang)',
                    'price' => 450000,
                    'max_people' => 10,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '2 Background',
                        'pose' => '5 Pose',
                        'members' => 'Maks. 10 Orang',
                        'costume' => '2 Kostum Pribadi',
                        'print' => '5 Foto 8RS + 1 Bingkai',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'category_key' => 'family_graduation',
                    'landing_key' => 'family',
                    'name' => 'Paket 3',
                    'landing_name' => 'Family 3',
                    'legacy_label' => 'Paket 3 750k (max 15 orang)',
                    'price' => 750000,
                    'max_people' => 15,
                    'has_extra_person_charge' => true,
                    'features_json' => json_encode([
                        'bg' => '3 Background',
                        'pose' => '10 Pose',
                        'members' => 'Maks. 15 Orang',
                        'costume' => '3 Kostum Pribadi',
                        'print' => '10 Foto 8RS & 1 Foto 12RS + Bingkai',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                // Prewedding Indoor
                [
                    'category_key' => 'prewedding_indoor',
                    'landing_key' => 'prewed',
                    'name' => 'Paket 1',
                    'landing_name' => 'Prewed 1',
                    'legacy_label' => 'Paket 1 350k',
                    'price' => 350000,
                    'max_people' => 2,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '1 Background',
                        'pose' => '5 Pose',
                        'members' => '2 Orang',
                        'costume' => '2 Kostum Pribadi',
                        'print' => '5 Foto 6RS',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 4,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'category_key' => 'prewedding_indoor',
                    'landing_key' => 'prewed',
                    'name' => 'Paket 2',
                    'landing_name' => 'Prewed 2',
                    'legacy_label' => 'Paket 2 500k',
                    'price' => 500000,
                    'max_people' => 2,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '2 Background',
                        'pose' => '10 Pose',
                        'members' => '2 Orang',
                        'costume' => '3 Kostum Pribadi',
                        'print' => '10 Foto 6RS',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 5,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'category_key' => 'prewedding_indoor',
                    'landing_key' => 'prewed',
                    'name' => 'Paket 3',
                    'landing_name' => 'Prewed 3',
                    'legacy_label' => 'Paket 3 850k',
                    'price' => 850000,
                    'max_people' => 2,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '3 Background',
                        'pose' => '15 Pose',
                        'members' => '2 Orang',
                        'costume' => '4 Kostum Pribadi',
                        'print' => '15 Foto 6RS & 1 Foto 12RS + Bingkai',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 6,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                // Studio Outdoor
                [
                    'category_key' => 'studio_outdoor',
                    'landing_key' => 'outdoor',
                    'name' => 'Paket Lite',
                    'landing_name' => 'Outdoor Lite',
                    'legacy_label' => 'Paket Lite (1.250k)',
                    'price' => 1250000,
                    'max_people' => null,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '1 Fotografer',
                        'pose' => 'Unlimited shoot',
                        'members' => 'Unlimited member',
                        'costume' => 'Tidak Ada',
                        'print' => '10 File Edit',
                        'softfile' => 'USB Flashdisk',
                    ]),
                    'sort_order' => 7,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'category_key' => 'studio_outdoor',
                    'landing_key' => 'outdoor',
                    'name' => 'Paket Pro',
                    'landing_name' => 'Outdoor Pro',
                    'legacy_label' => 'Paket Pro (1.750k)',
                    'price' => 1750000,
                    'max_people' => null,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '2 Fotografer',
                        'pose' => 'Unlimited shoot',
                        'members' => 'Unlimited member',
                        'costume' => '1 Album 10 Sheet & 1 Foto 16RS + Bingkai',
                        'print' => '20 File Edit',
                        'softfile' => 'USB Flashdisk',
                    ]),
                    'sort_order' => 8,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                // Sewa Event
                [
                    'category_key' => 'sewa_event',
                    'landing_key' => 'event',
                    'name' => 'Bronze',
                    'landing_name' => 'Event Bronze',
                    'legacy_label' => 'Bronze (1.750k)',
                    'price' => 1750000,
                    'max_people' => null,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '1 Hari',
                        'pose' => 'Journalistic, unlimited shoot',
                        'members' => '8 Jam rumahan / 4 Jam gedung/hotel',
                        'costume' => '80 File Edit & Cetak 4R',
                        'print' => 'Album & 1 Foto 8RS + Bingkai',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 9,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'category_key' => 'sewa_event',
                    'landing_key' => 'event',
                    'name' => 'Silver',
                    'landing_name' => 'Event Silver',
                    'legacy_label' => 'Silver (2.750k)',
                    'price' => 2750000,
                    'max_people' => null,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '2 Hari (max)',
                        'pose' => 'Journalistic, unlimited shoot',
                        'members' => '8 Jam rumahan / 4 Jam gedung/hotel',
                        'costume' => '120 File Edit & Cetak 4R',
                        'print' => 'Album & 1 Foto 12RS + Bingkai',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 10,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'category_key' => 'sewa_event',
                    'landing_key' => 'event',
                    'name' => 'Gold',
                    'landing_name' => 'Event Gold',
                    'legacy_label' => 'Gold (4.250k)',
                    'price' => 4250000,
                    'max_people' => null,
                    'has_extra_person_charge' => false,
                    'features_json' => json_encode([
                        'bg' => '2 Hari (max)',
                        'pose' => 'Journalistic, unlimited shoot',
                        'members' => '8 Jam rumahan / 4 Jam gedung/hotel',
                        'costume' => '160 File Edit & Cetak 4R',
                        'print' => 'Album, 1 Foto 16RS + Bingkai & Wedding Book',
                        'softfile' => 'G-Drive Link',
                    ]),
                    'sort_order' => 11,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ];

            DB::table('booking_packages')->insert($defaultPackages);
        }

        // Seed default addons (Tambah Orang & Tambah Pose) if empty
        if (DB::table('booking_addons')->count() === 0) {
            $now = now();
            DB::table('booking_addons')->insert([
                [
                    'name' => 'Tambah Orang',
                    'slug' => 'tambah_orang',
                    'unit' => 'orang',
                    'price' => 50000,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Tambah Pose',
                    'slug' => 'tambah_pose',
                    'unit' => 'pose',
                    'price' => 50000,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        // Seed default settings for Landing Page Editor
        if (DB::table('settings')->count() === 0) {
            $now = now();
            $defaultGallery = [
                'asset/Galeri1.jpg',
                'asset/Galeri2.jpg',
                'asset/Galeri3.jpg',
                'asset/Galeri4.jpg',
                'asset/Galeri5.jpg',
                'asset/Galeri7.jpg',
                'asset/Galeri6.jpg',
            ];
            $defaultTop3 = [
                ['image' => 'asset/Galeri1.jpg', 'title' => 'Foto Wisuda'],
                ['image' => 'asset/Galeri4.jpg', 'title' => 'Foto Pre-Wedding'],
                ['image' => 'asset/Galeri5.jpg', 'title' => 'Foto Keluarga'],
            ];

            DB::table('settings')->insert([
                ['key' => 'landing_local_path', 'value' => dirname(base_path()) . DIRECTORY_SEPARATOR . 'landing-page-dthree', 'description' => 'Local path to landing page repository', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'landing_gallery_json', 'value' => json_encode($defaultGallery), 'description' => 'Gallery images list for script.js', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'landing_top3_json', 'value' => json_encode($defaultTop3), 'description' => 'Top 3 Gallery cards for index.html', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ftp_enabled', 'value' => '0', 'description' => 'Enable automatic FTP sync to remote Apache hosting', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ftp_host', 'value' => '', 'description' => 'FTP Server Host', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ftp_port', 'value' => '21', 'description' => 'FTP Server Port', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ftp_username', 'value' => '', 'description' => 'FTP Username', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ftp_password', 'value' => '', 'description' => 'FTP Password', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ftp_root', 'value' => '/public_html', 'description' => 'FTP Remote Directory Path', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ftp_ssl', 'value' => '0', 'description' => 'Use FTPS (Explicit SSL)', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ftp_passive', 'value' => '1', 'description' => 'Use FTP Passive Mode', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'landing_sync_status', 'value' => 'idle', 'description' => 'Last sync status', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'landing_last_synced_at', 'value' => null, 'description' => 'Last successful sync timestamp', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'landing_last_sync_message', 'value' => 'Belum pernah disinkronisasi', 'description' => 'Last sync detail message', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_package_items');
        Schema::dropIfExists('booking_addon_details');
        Schema::dropIfExists('booking_addons');
        Schema::dropIfExists('booking_packages');
        Schema::dropIfExists('settings');
    }
};
