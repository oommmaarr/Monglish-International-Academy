<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('steps');           // Full pipeline definition snapshot
            $table->enum('status', ['active', 'draft'])->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('workflows'); }
};
