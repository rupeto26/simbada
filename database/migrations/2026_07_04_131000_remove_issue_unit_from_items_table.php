<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('items', 'issue_unit')) {
            Schema::table('items', function (Blueprint $table) {
                $table->dropColumn('issue_unit');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('items', 'issue_unit')) {
            Schema::table('items', function (Blueprint $table) {
                $table->string('issue_unit')->default('pcs')->after('purchase_unit_conversion');
            });
        }
    }
};
