<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('booking_package_items')) {
            Schema::create('booking_package_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('booking_package_id')->constrained('booking_packages')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->integer('quantity')->default(1);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bookings', 'final_payment_method')) {
                    $table->string('final_payment_method')->nullable()->after('payment_method');
                }
            });
        }

        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('transactions', 'final_payment_method')) {
                    $table->string('final_payment_method')->nullable()->after('payment_method');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_package_items');
    }
};
