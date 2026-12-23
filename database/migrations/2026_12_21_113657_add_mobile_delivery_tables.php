<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_push_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->unique()->constrained('personal_access_tokens')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->text('registration');
            $table->string('locale', 2);
        });
        Schema::create('mobile_write_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->constrained('personal_access_tokens')->cascadeOnDelete();
            $table->uuid('request_id');
            $table->char('fingerprint', 64);
            $table->text('response');
            $table->unsignedSmallInteger('status');
            $table->unique(['session_id', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_write_receipts');
        Schema::dropIfExists('mobile_push_devices');
    }
};
