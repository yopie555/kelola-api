<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 16)->index();
            $table->string('source', 32)->default('mobile')->index();
            $table->string('status', 32)->default('success')->index();
            $table->unsignedInteger('records_count')->default(0);
            $table->unsignedInteger('conflicts_count')->default(0);
            $table->string('summary')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('synced_at')->index();
            $table->timestamps();

            $table->index(['user_id', 'synced_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
    }
};
