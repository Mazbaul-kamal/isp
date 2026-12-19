<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->rememberToken();
            $table->timestamp('portal_login_at')->nullable();
        });

        Schema::create('portal_otps', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 11)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('package_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->foreignId('to_package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('note', 255)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('reject_reason', 255)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_requests');
        Schema::dropIfExists('portal_otps');
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn(['remember_token', 'portal_login_at']);
        });
    }
};
