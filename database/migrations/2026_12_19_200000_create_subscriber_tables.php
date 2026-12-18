<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->nullable()->unique();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('phone', 11)->nullable()->index();
            $table->string('alt_phone', 11)->nullable();
            $table->string('email')->nullable();
            $table->string('nid', 20)->nullable()->index();
            $table->date('dob')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('guardian_name')->nullable();
            $table->text('address')->nullable();
            $table->foreignId('upazila_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('network_node_id')->nullable()->constrained()->nullOnDelete();
            $table->string('port', 20)->nullable();
            $table->string('onu_mac', 17)->nullable();
            $table->string('onu_serial', 40)->nullable();
            $table->foreignId('router_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('connection_type', 20)->default('pppoe');
            $table->string('pppoe_username', 64)->nullable();
            $table->text('pppoe_password')->nullable();
            $table->string('static_ip', 45)->nullable();
            $table->date('connection_date')->nullable();
            $table->unsignedTinyInteger('billing_day')->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->string('status', 20)->default('pending')->index();
            $table->date('suspended_until')->nullable();
            $table->decimal('balance', 12, 2)->default(0);
            $table->decimal('monthly_discount', 12, 2)->default(0);
            $table->unsignedBigInteger('reseller_id')->nullable()->index();
            $table->string('sync_status', 20)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['router_id', 'pppoe_username']);
        });

        Schema::create('connection_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->nullable()->unique();
            $table->foreignId('subscriber_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 11);
            $table->text('address')->nullable();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('stage', 20)->default('request')->index();
            $table->string('source', 20)->default('office');
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('survey_note')->nullable();
            $table->boolean('feasible')->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->text('installation_note')->nullable();
            $table->decimal('connection_charge', 12, 2)->default(0);
            $table->decimal('charge_paid', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('subscriber_package_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->foreignId('to_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->decimal('from_price', 12, 2)->default(0);
            $table->decimal('to_price', 12, 2)->default(0);
            $table->unsignedSmallInteger('days_remaining')->default(0);
            $table->decimal('prorata_amount', 12, 2)->default(0);
            $table->timestamp('billed_at')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('subscriber_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->text('from_address')->nullable();
            $table->text('to_address')->nullable();
            $table->foreignId('from_zone_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->foreignId('to_zone_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->decimal('charge', 12, 2)->default(0);
            $table->timestamp('billed_at')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('subscriber_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('network_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20);
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_sync_logs');
        Schema::dropIfExists('subscriber_status_logs');
        Schema::dropIfExists('subscriber_shifts');
        Schema::dropIfExists('subscriber_package_changes');
        Schema::dropIfExists('connection_requests');
        Schema::dropIfExists('subscribers');
    }
};
