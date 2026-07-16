<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('categories')->nullOnDelete();
            $table->string('code', 50)->nullable()->after('parent_id');
        });

        DB::table('categories')->whereNull('code')->orderBy('id')->get()->each(function ($category, int $index) {
            DB::table('categories')
                ->where('id', $category->id)
                ->update(['code' => '1.'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('code');
        });
    }
};
