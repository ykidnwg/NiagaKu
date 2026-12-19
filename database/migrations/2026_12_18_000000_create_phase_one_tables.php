<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('whatsapp_number', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('channels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name', 50);
            $table->boolean('is_active')->default(true);
            $table->unique(['store_id', 'code']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('category', 80)->nullable();
            $table->integer('price');
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(5);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['store_id', 'deleted_at']);
            $table->index(['store_id', 'name']);
        });

        Schema::create('imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignUuid('channel_id')->constrained('channels')->cascadeOnDelete();
            $table->string('file_name', 255);
            $table->integer('total_rows');
            $table->integer('success_rows')->default(0);
            $table->integer('duplicate_rows')->default(0);
            $table->integer('failed_rows')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignUuid('channel_id')->constrained('channels')->cascadeOnDelete();
            $table->foreignUuid('import_id')->nullable()->constrained('imports')->nullOnDelete();
            $table->date('transaction_date');
            $table->string('external_order_id', 100)->nullable();
            $table->string('dedupe_key', 64)->nullable();
            $table->integer('total_amount');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'channel_id', 'external_order_id']);
            $table->unique(['store_id', 'dedupe_key']);
            $table->index(['store_id', 'transaction_date']);
            $table->index(['store_id', 'channel_id', 'transaction_date']);
        });

        Schema::create('transaction_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products');
            $table->integer('quantity');
            $table->integer('unit_price');
            $table->integer('subtotal');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('imports');
        Schema::dropIfExists('products');
        Schema::dropIfExists('channels');
        Schema::dropIfExists('stores');
    }
};
