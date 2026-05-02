<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('request_step_instances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->string('step_id');                       // e.g. "s1", "s2"
            $table->string('name');
            $table->string('role');                          // role slug (snapshot at creation)
            $table->json('snapshot_members');                // user IDs at time of request creation
            $table->enum('type', ['sequential', 'parallel'])->default('sequential');
            $table->enum('approval_mode', ['any', 'all'])->default('any');
            $table->string('group')->nullable();             // parallel group key e.g. "g1"
            $table->unsignedTinyInteger('order')->default(1);
            $table->unsignedTinyInteger('sla_hours')->default(24);
            $table->enum('status', ['waiting', 'pending', 'approved', 'rejected', 'skipped'])->default('waiting');
            $table->unsignedSmallInteger('approved_count')->default(0); // for ALL mode tracking
            $table->unsignedInteger('version')->default(0);  // optimistic locking
            $table->timestamps();

            $table->unique(['request_id', 'step_id']); // one instance per step per request
        });
    }

    public function down(): void { Schema::dropIfExists('request_step_instances'); }
};
