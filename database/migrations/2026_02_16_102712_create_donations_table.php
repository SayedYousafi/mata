<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('donor_id')
                ->constrained()
                ->cascadeOnDelete();

            // User who recorded the donation
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->cascadeOnDelete();

            // Money stored in cents
            $table->unsignedBigInteger('amount');

            $table->text('note')->nullable();

            $table->timestamp('donated_at');

            $table->timestamps();

            $table->index('donated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
