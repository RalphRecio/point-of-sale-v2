<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

// Each expiry batch of a product is its own row with the same barcode, so the barcode cannot be unique.
// The live database never had the unique index (it was imported), hence the existence check.
return new class extends Migration
{
    public function up(): void
    {
        $unique = Schema::hasIndex('products', 'products_barcode_unique');

        Schema::table('products', function (Blueprint $table) use ($unique) {
            if ($unique) {
                $table->dropUnique('products_barcode_unique');
            }
            $table->index('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['barcode']);
            $table->unique('barcode');
        });
    }
};
