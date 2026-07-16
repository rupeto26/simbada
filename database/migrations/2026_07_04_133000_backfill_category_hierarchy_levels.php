<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categories = DB::table('categories')
            ->whereNotNull('code')
            ->orderBy('code')
            ->get();

        foreach ($categories as $category) {
            $parts = explode('.', $category->code);
            if (count($parts) < 2) {
                continue;
            }

            $parentId = null;
            $prefix = '';

            foreach ($parts as $index => $part) {
                $prefix = $prefix === '' ? $part : $prefix.'.'.$part;
                $isLeaf = $index === count($parts) - 1;

                if ($isLeaf) {
                    DB::table('categories')
                        ->where('id', $category->id)
                        ->update(['parent_id' => $parentId]);
                    break;
                }

                $existing = DB::table('categories')->where('code', $prefix)->first();
                if (! $existing) {
                    $parentId = DB::table('categories')->insertGetId([
                        'parent_id' => $parentId,
                        'code' => $prefix,
                        'name' => 'Kelompok '.$prefix,
                        'description' => 'Data dummy struktur kode',
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    continue;
                }

                if ((int) ($existing->parent_id ?? 0) !== (int) ($parentId ?? 0)) {
                    DB::table('categories')
                        ->where('id', $existing->id)
                        ->update(['parent_id' => $parentId]);
                }

                $parentId = $existing->id;
            }
        }
    }

    public function down(): void
    {
        DB::table('categories')
            ->where('description', 'Data dummy struktur kode')
            ->delete();
    }
};
