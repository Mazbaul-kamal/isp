<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('type', 12);
            $table->string('method', 20)->nullable()->unique();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->timestamps();
        });
        foreach (['cash' => 'Cash', 'bank' => 'Bank', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'] as $method => $name) {
            DB::table('accounts')->insert(['method' => $method, 'type' => in_array($method, ['bank', 'cash'], true) ? $method : 'wallet', 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
        });
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained();
            $table->string('type', 16);
            $table->string('category', 100);
            $table->decimal('amount', 12, 2);
            $table->foreignId('zone_id')->nullable()->constrained();
            $table->date('date')->index();
            $table->string('reference')->nullable();
            $table->nullableMorphs('source');
            $table->unique(['source_type', 'source_id', 'category']);
            $table->uuid('request_key')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->foreignId('zone_id')->nullable()->constrained();
            $table->string('designation', 100);
            $table->decimal('salary', 12, 2);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->date('join_date');
            $table->timestamps();
        });
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->char('month', 7);
            $table->unique(['employee_id', 'month']);
            $table->foreignId('account_id')->constrained();
            $table->decimal('basic', 12, 2);
            $table->decimal('commission', 12, 2);
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('eligible_collections', 12, 2);
            $table->decimal('deductions', 12, 2);
            $table->decimal('net', 12, 2);
            $table->timestamp('paid_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('accounts');
    }
};
