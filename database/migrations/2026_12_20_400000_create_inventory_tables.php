<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('name_bn', 120)->nullable();
            $table->string('sku', 40)->nullable()->unique();
            $table->string('category', 20)->index();
            $table->string('unit', 10)->default('pcs');
            $table->boolean('track_serial')->default(false);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->unsignedInteger('low_stock_level')->default(0);
            $table->unsignedInteger('stock_qty')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('inventory_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('serial', 80);
            $table->string('mac', 17)->nullable()->index();
            $table->string('status', 20)->default('in_stock')->index();
            $table->foreignId('holder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->timestamps();
            $table->unique(['item_id', 'serial']);
            $table->index('serial');
        });

        Schema::create('inventory_holdings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty')->default(0);
            $table->timestamps();
            $table->unique(['item_id', 'user_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('type', 20)->index();
            $table->string('reason', 20)->nullable();
            $table->unsignedInteger('qty');
            $table->foreignId('serial_id')->nullable()->constrained('inventory_serials')->nullOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->unsignedInteger('store_after');
            $table->string('reference', 60)->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_holdings');
        Schema::dropIfExists('inventory_serials');
        Schema::dropIfExists('inventory_items');
    }
};
