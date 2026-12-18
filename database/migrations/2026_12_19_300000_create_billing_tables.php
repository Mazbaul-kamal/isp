<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->nullable()->unique();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->date('billing_month')->index();
            $table->date('period_from');
            $table->date('period_to');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('paid', 12, 2)->default(0);
            $table->decimal('due', 12, 2)->default(0);
            $table->string('status', 20)->default('unpaid')->index();
            $table->date('due_date')->index();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['subscriber_id', 'billing_month']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->nullableMorphs('source');
            $table->timestamps();
        });

        Schema::create('subscriber_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 30)->nullable()->unique();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 20)->default('cash');
            $table->string('trx_id', 60)->nullable()->index();
            $table->string('sender_number', 11)->nullable();
            $table->string('status', 20)->default('verified')->index();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('collected_at')->nullable()->index();
            $table->timestamp('verified_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('subscriber_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('description');
            $table->nullableMorphs('source');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::table('connection_requests', function (Blueprint $table) {
            $table->timestamp('charge_billed_at')->nullable()->after('charge_paid');
        });

        Schema::create('billing_runs', function (Blueprint $table) {
            $table->id();
            $table->date('run_date');
            $table->unsignedInteger('invoices_created')->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->unsignedInteger('disconnected')->default(0);
            $table->unsignedInteger('reminders_sent')->default(0);
            $table->string('trigger', 20)->default('schedule');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_runs');
        Schema::table('connection_requests', fn (Blueprint $table) => $table->dropColumn('charge_billed_at'));
        Schema::dropIfExists('subscriber_ledger');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriber_charges');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
