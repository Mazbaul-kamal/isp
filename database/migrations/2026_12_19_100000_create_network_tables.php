<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('upazila_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('routers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('driver', 20)->default('mikrotik');
            $table->string('host');
            $table->unsignedInteger('api_port')->default(8728);
            $table->boolean('api_ssl')->default(false);
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->text('radius_secret')->nullable();
            $table->string('expired_profile')->nullable();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('unknown')->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('identity')->nullable();
            $table->string('version')->nullable();
            $table->string('board')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('network_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('network_nodes')->nullOnDelete();
            $table->string('name');
            $table->string('code', 30)->nullable()->unique();
            $table->unsignedSmallInteger('total_ports')->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('connection_type', 20)->default('pppoe')->index();
            $table->decimal('download_mbps', 8, 2);
            $table->decimal('upload_mbps', 8, 2);
            $table->decimal('price', 12, 2);
            $table->unsignedSmallInteger('validity_days')->default(30);
            $table->string('router_profile')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('show_in_portal')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ip_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('dynamic');
            $table->string('range_start', 45);
            $table->string('range_end', 45);
            $table->string('gateway', 45)->nullable();
            $table->decimal('static_ip_charge', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['router_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_pools');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('network_nodes');
        Schema::dropIfExists('routers');
        Schema::dropIfExists('zones');
    }
};
