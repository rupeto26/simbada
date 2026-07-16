<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('purchase_unit')->default('pcs')->after('unit');
            $table->unsignedInteger('purchase_unit_conversion')->default(1)->after('purchase_unit');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedInteger('input_quantity')->nullable()->after('quantity');
            $table->string('input_unit')->nullable()->after('input_quantity');
            $table->unsignedInteger('unit_conversion')->default(1)->after('input_unit');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn(['input_quantity', 'input_unit', 'unit_conversion']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['purchase_unit', 'purchase_unit_conversion']);
        });
    }
};
