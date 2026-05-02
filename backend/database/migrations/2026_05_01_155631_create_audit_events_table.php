<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->string('action');              // e.g. 'request.created', 'step.approved'
            $table->string('actor');               // user name or 'System'
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resource');            // human-readable description
            $table->string('resource_type')->nullable(); // e.g. 'request', 'step_instance'
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->json('meta')->nullable();      // extra context
            $table->timestamp('created_at')->useCurrent();

            $table->index(['resource_type', 'resource_id']);
            $table->index('actor_id');
        });
    }

    public function down(): void { Schema::dropIfExists('audit_events'); }
};
