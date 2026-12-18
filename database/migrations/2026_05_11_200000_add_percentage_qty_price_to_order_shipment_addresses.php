<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('order_shipment_addresses')) {
            return;
        }

        Schema::table('order_shipment_addresses', function (Blueprint $table) {
            if (!Schema::hasColumn('order_shipment_addresses', 'percentage')) {
                $table->decimal('percentage', 8, 2)->nullable()->after('shipment_id');
            }
            if (!Schema::hasColumn('order_shipment_addresses', 'qty')) {
                $table->decimal('qty', 14, 4)->nullable()->after('percentage');
            }
            if (!Schema::hasColumn('order_shipment_addresses', 'price')) {
                $table->decimal('price', 14, 4)->nullable()->after('qty');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('order_shipment_addresses')) {
            return;
        }

        Schema::table('order_shipment_addresses', function (Blueprint $table) {
            foreach (['percentage', 'qty', 'price'] as $column) {
                if (Schema::hasColumn('order_shipment_addresses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
