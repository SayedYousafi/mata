<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
Schema::create('countries', function (Blueprint $table) {
    $table->id(); // BIGINT UNSIGNED (correct)
    $table->string('iso2');
    $table->string('name');
    $table->integer('status')->default(1);
    $table->string('phone_code');
    $table->string('iso3');
    $table->string('region');
    $table->string('subregion');
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
