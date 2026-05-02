<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('step_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('step_instance_id')->constrained('request_step_instances')->cascadeOnDelete();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->foreignId('approver_id')->constrained('users');
            $table->enum('decision', ['approved', 'rejected']);
            $table->text('comment')->nullable();
            $table->string('idempotency_key')->unique(); // approval:{request_id}:{step_id}:{user_id}
            $table->timestamps();

            $table->index(['step_instance_id', 'approver_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('step_approvals'); }
};
