<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Areas a collector or technician works in. No rows = all areas.
        Schema::create('user_zone', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'zone_id']);
        });

        Schema::create('collector_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->nullable()->unique();
            $table->foreignId('collector_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('payments_count');
            $table->string('status', 20)->default('pending')->index();
            $table->string('note')->nullable();
            $table->decimal('received_amount', 12, 2)->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->string('receive_note')->nullable();
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('source', 20)->default('counter')->after('status');
            $table->string('gateway', 30)->default('manual')->after('source');
            $table->foreignId('submission_id')->nullable()->after('gateway')->constrained('collector_submissions')->nullOnDelete();
            $table->string('reject_reason')->nullable()->after('void_reason');
            $table->index(['collected_by', 'method', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['collected_by', 'method', 'status']);
            $table->dropConstrainedForeignId('submission_id');
            $table->dropColumn(['source', 'gateway', 'reject_reason']);
        });
        Schema::dropIfExists('collector_submissions');
        Schema::dropIfExists('user_zone');
    }
};
