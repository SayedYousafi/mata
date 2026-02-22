<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('distributions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('donation_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('recipient_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedBigInteger('amount');

            $table->text('note')->nullable();

            $table->timestamp('distributed_at');

            $table->timestamps();

            $table->index('distributed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distributions');
    }
};
