<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('symbol', 20)->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $defaults = [
            'buah' => 'Buah', 'pcs' => 'Pieces', 'unit' => 'Unit', 'kotak' => 'Kotak',
            'box' => 'Box', 'dus' => 'Dus', 'pack' => 'Pack', 'rim' => 'Rim',
            'lembar' => 'Lembar', 'liter' => 'Liter', 'pasang' => 'Pasang',
            'lusin' => 'Lusin', 'botol' => 'Botol', 'set' => 'Set', 'roll' => 'Roll',
            'meter' => 'Meter', 'kg' => 'Kilogram', 'gram' => 'Gram',
        ];

        $existing = DB::table('items')
            ->select('unit', 'purchase_unit')
            ->get()
            ->flatMap(fn ($item) => [$item->unit, $item->purchase_unit])
            ->filter()
            ->map(fn ($symbol) => mb_strtolower(trim((string) $symbol)))
            ->unique();

        foreach ($existing as $symbol) {
            $defaults[$symbol] ??= mb_convert_case($symbol, MB_CASE_TITLE);
        }

        foreach ($defaults as $symbol => $name) {
            DB::table('units')->insert([
                'name' => $name,
                'symbol' => $symbol,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('items', function (Blueprint $table) {
            $table->foreignId('stock_unit_id')->nullable()->after('unit')->constrained('units')->restrictOnDelete();
            $table->foreignId('purchase_unit_id')->nullable()->after('purchase_unit')->constrained('units')->restrictOnDelete();
        });

        $unitIds = DB::table('units')->pluck('id', 'symbol');
        DB::table('items')->orderBy('id')->chunkById(200, function ($items) use ($unitIds): void {
            foreach ($items as $item) {
                $stockSymbol = mb_strtolower(trim((string) $item->unit));
                $purchaseSymbol = mb_strtolower(trim((string) ($item->purchase_unit ?: $item->unit)));
                DB::table('items')->where('id', $item->id)->update([
                    'unit' => $stockSymbol,
                    'stock_unit_id' => $unitIds[$stockSymbol] ?? null,
                    'purchase_unit' => $purchaseSymbol,
                    'purchase_unit_id' => $unitIds[$purchaseSymbol] ?? ($unitIds[$stockSymbol] ?? null),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_unit_id');
            $table->dropConstrainedForeignId('stock_unit_id');
        });
        Schema::dropIfExists('units');
    }
};
