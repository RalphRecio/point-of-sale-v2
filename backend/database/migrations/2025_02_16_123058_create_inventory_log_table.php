<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('inventory_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('change_type', ['restock', 'sale', 'return']);
            $table->integer('quantity_changed');
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('inventory_log');
    }
};

