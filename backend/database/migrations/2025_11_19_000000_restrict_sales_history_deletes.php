<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Deleting a product or user must not delete sales history.
return new class extends Migration {
    public function up(): void
    {
        $this->swap('restrictOnDelete');
    }

    public function down(): void
    {
        $this->swap('cascadeOnDelete');
    }

    private function swap(string $rule): void
    {
        // SQLite (tests) cannot drop foreign keys; the create migrations already use restrict.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('sale_items', function (Blueprint $table) use ($rule) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->$rule();
        });

        Schema::table('sales', function (Blueprint $table) use ($rule) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->$rule();
        });
    }
};
