<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('queue_state')) {
            Schema::create('queue_state', function (Blueprint $table): void {
                $table->unsignedTinyInteger('id')->primary();
                $table->string('current_queue', 32)->default('-');
                $table->unsignedInteger('next_number')->default(1);
                $table->unsignedInteger('total_queue')->default(0);
                $table->unsignedInteger('processed_queue')->default(0);
                $table->unsignedInteger('remaining_queue')->default(0);
                $table->text('queue_note');
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('tickets')) {
            Schema::create('tickets', function (Blueprint $table): void {
                $table->id();
                $table->string('ticket_number', 32);
                $table->enum('status', ['waiting', 'called'])->default('waiting');
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('called_at')->nullable();
                $table->index(['status', 'id'], 'idx_tickets_status_id');
            });
        }

        if (! Schema::hasTable('call_events')) {
            Schema::create('call_events', function (Blueprint $table): void {
                $table->id();
                $table->string('queue_number', 32);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table): void {
                $table->string('setting_key', 80)->primary();
                $table->longText('setting_value');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('call_events');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('queue_state');
        Schema::dropIfExists('app_settings');
    }
};
