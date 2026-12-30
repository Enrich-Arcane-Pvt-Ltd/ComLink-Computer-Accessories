<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('courier_services')) {
            Schema::create('courier_services', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('phone', 50)->nullable();
                $table->string('tracking_url')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (DB::table('courier_services')->count() === 0) {
            DB::table('courier_services')->insert([
                ['name' => 'Pronto Courier Service', 'phone' => '+94 11 255 5555', 'tracking_url' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Domex', 'phone' => '+94 11 775 9759', 'tracking_url' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Koombiyo Delivery', 'phone' => '+94 11 788 6886', 'tracking_url' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'PickMe Flash', 'phone' => '+94 11 743 3433', 'tracking_url' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (! Schema::hasTable('shipping_fees')) {
            Schema::create('shipping_fees', function (Blueprint $table) {
                $table->id();
                $table->string('province', 120)->nullable();
                $table->string('city', 120)->unique();
                $table->decimal('fee', 10, 2)->default(0.00);
                $table->boolean('is_free')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('system_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('system_settings', 'shipping_fee_mode')) {
                $table->string('shipping_fee_mode', 20)->default('free');
            }
            if (! Schema::hasColumn('system_settings', 'shipping_fixed_fee')) {
                $table->decimal('shipping_fixed_fee', 10, 2)->default(0.00);
            }
            if (! Schema::hasColumn('system_settings', 'cod_max_order_amount')) {
                $table->decimal('cod_max_order_amount', 12, 2)->default(0.00);
            }
            if (! Schema::hasColumn('system_settings', 'cod_fee')) {
                $table->decimal('cod_fee', 10, 2)->default(0.00);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'courier_service_id')) {
                $table->foreignId('courier_service_id')->nullable()->after('courier_name')->constrained('courier_services')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'cod_status')) {
                $table->string('cod_status', 30)->nullable()->after('payment_status');
            }
            if (! Schema::hasColumn('orders', 'cod_collected_amount')) {
                $table->decimal('cod_collected_amount', 12, 2)->nullable()->after('cod_status');
            }
            if (! Schema::hasColumn('orders', 'cod_confirmed_at')) {
                $table->timestamp('cod_confirmed_at')->nullable()->after('cod_collected_amount');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('Processing','Packaging','Shipping','Delivered','Cancelled') NOT NULL DEFAULT 'Processing'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('Processing','Packaging','Shipping','Delivered') NOT NULL DEFAULT 'Processing'");
        }

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'courier_service_id')) {
                $table->dropConstrainedForeignId('courier_service_id');
            }
            $table->dropColumn(['cod_status', 'cod_collected_amount', 'cod_confirmed_at']);
        });

        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn(['shipping_fee_mode', 'shipping_fixed_fee', 'cod_max_order_amount', 'cod_fee']);
        });

        Schema::dropIfExists('shipping_fees');
        Schema::dropIfExists('courier_services');
    }
};
