<?php

use App\Models\Item;
use App\Models\Location;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
            $table->unique(['item_id', 'location_id']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('location_id')->nullable()->after('item_id')->constrained()->nullOnDelete();
        });

        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->foreignId('location_id')->nullable()->after('item_id')->constrained()->nullOnDelete();
        });

        $fallbackLocation = Location::query()->first();

        if ($fallbackLocation) {
            Item::withTrashed()->get()->each(function (Item $item) use ($fallbackLocation) {
                $locationId = $item->location_id ?: $fallbackLocation->id;
                if ($locationId) {
                    $item->locationStocks()->updateOrCreate(
                        ['location_id' => $locationId],
                        ['stock' => $item->stock]
                    );
                }
            });

            Item::withTrashed()->get()->each(function (Item $item) use ($fallbackLocation) {
                $locationId = $item->location_id ?: $fallbackLocation->id;
                $item->stockMovements()->whereNull('location_id')->update(['location_id' => $locationId]);
                $item->stockOpnames()->whereNull('location_id')->update(['location_id' => $locationId]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
        });

        Schema::dropIfExists('item_stocks');
    }
};
