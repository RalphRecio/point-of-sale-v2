<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tablets that sell offline: each has its own receipt prefix and a key for syncing.
return new class extends Migration {
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('prefix', 10)->nullable()->unique();
            $table->string('key_hash', 64);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('pending_sales')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('pin_salt', 32)->nullable();
            $table->string('pin_hash', 64)->nullable();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn(['uuid', 'device_id', 'review_note', 'synced_at']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['pin_salt', 'pin_hash']));
        Schema::dropIfExists('devices');
    }
};
