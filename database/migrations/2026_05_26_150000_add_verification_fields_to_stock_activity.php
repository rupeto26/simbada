<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('verification_token')->nullable()->unique()->after('notes');
            $table->foreignId('verified_by')->nullable()->after('verification_token')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });

        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->string('verification_token')->nullable()->unique()->after('notes');
            $table->foreignId('verified_by')->nullable()->after('verification_token')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropUnique('stock_movements_verification_token_unique');
            $table->dropColumn(['verification_token', 'verified_at']);
        });

        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropUnique('stock_opnames_verification_token_unique');
            $table->dropColumn(['verification_token', 'verified_at']);
        });
    }
};
