<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('customer')->nullable();
            $table->string('invoice_number')->nullable();
            $table->decimal('total_amount', 10, 2);
            $table->enum('payment_method', ['cash', 'gcash', 'maya']);
            $table->timestamp('sale_date')->useCurrent();
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('sales');
    }
};

