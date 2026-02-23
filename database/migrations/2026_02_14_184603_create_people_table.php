<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('first_name');
            $table->string('father_name'); // patronymic/father's name
            $table->string('grand_name')->nullable(); // grandfather's name
            $table->string('family_name')->nullable(); // surname/last name
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->date('dob')->nullable(); // date of birth
            $table->date('dod')->nullable(); // date of death
            $table->foreignId('father_id')->nullable()->constrained('people')->onDelete('set null');
            $table->foreignId('mother_id')->nullable()->constrained('people')->onDelete('set null');
            $table->foreignId('spouse_id')->nullable()->constrained('people')->onDelete('set null');
            $table->string('photo')->nullable();
            $table->string('location')->nullable(); // current location
            $table->string('place')->nullable(); // birthplace
            $table->foreignId('country_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('city_id')->nullable()->constrained()->onDelete('set null');
            $table->text('address')->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'father_name']);
            $table->index(['user_id', 'family_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};