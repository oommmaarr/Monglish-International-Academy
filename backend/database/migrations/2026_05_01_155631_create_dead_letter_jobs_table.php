<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dead_letter_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_class');
            $table->string('queue')->default('default');
            $table->longText('payload');
            $table->text('error');
            $table->unsignedTinyInteger('attempts')->default(1);
            $table->enum('status', ['failed', 'retrying', 'resolved'])->default('failed');
            $table->timestamp('failed_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('dead_letter_jobs'); }
};
