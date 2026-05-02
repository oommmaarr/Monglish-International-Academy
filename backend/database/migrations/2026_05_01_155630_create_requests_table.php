<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained('workflows');
            $table->foreignId('employee_id')->constrained('users');
            $table->string('title');
            $table->json('payload');                         // Dynamic request data
            $table->enum('status', ['in_progress', 'approved', 'rejected'])->default('in_progress');
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->unsignedTinyInteger('total_steps')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('requests'); }
};
