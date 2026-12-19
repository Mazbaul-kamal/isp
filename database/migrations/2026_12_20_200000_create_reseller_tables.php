<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resellers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone', 11)->nullable();
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->decimal('balance', 12, 2)->default(0);
            $table->decimal('credit_limit', 12, 2)->default(0);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->boolean('auto_renew')->default(true);
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reseller_package_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->decimal('wholesale_price', 12, 2);
            $table->decimal('retail_price', 12, 2)->nullable();
            $table->timestamps();
            $table->unique(['reseller_id', 'package_id']);
        });

        Schema::create('reseller_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->index();
            $table->decimal('amount', 12, 2);
            $table->decimal('commission', 12, 2)->default(0);
            $table->decimal('balance_after', 12, 2);
            $table->string('method', 20)->nullable();
            $table->string('reference', 60)->nullable();
            $table->string('description');
            $table->foreignId('subscriber_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('reseller_id')->nullable()->after('status')->constrained()->nullOnDelete();
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->foreign('reseller_id')->references('id')->on('resellers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscribers', fn (Blueprint $table) => $table->dropForeign(['reseller_id']));
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('reseller_id'));
        Schema::dropIfExists('reseller_transactions');
        Schema::dropIfExists('reseller_package_prices');
        Schema::dropIfExists('resellers');
    }
};
