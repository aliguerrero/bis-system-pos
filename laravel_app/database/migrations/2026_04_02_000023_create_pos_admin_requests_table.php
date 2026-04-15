<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_admin_requests')) {
            return;
        }

        Schema::create('pos_admin_requests', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('action_key', 80);
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('requester_user_id')->nullable();
            $table->unsignedBigInteger('requester_equipo_id')->nullable();
            $table->unsignedBigInteger('requester_sucursal_id')->nullable();
            $table->string('target_type', 80)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('context_key', 160)->nullable();
            $table->string('title', 150);
            $table->string('summary', 255)->nullable();
            $table->string('payload_hash', 64);
            $table->longText('payload_json')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->unsignedBigInteger('rejected_by_user_id')->nullable();
            $table->string('decision_note', 255)->nullable();
            $table->dateTime('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at'], 'idx_pos_admin_requests_status_exp');
            $table->index(['action_key', 'requester_user_id'], 'idx_pos_admin_requests_action_user');
            $table->index(['action_key', 'requester_equipo_id'], 'idx_pos_admin_requests_action_equipo');
            $table->index(['payload_hash'], 'idx_pos_admin_requests_payload_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_admin_requests');
    }
};
