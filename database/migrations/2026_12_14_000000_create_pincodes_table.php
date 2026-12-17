<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pincodes', function (Blueprint $table) {
            $table->id();
            $table->string('pincode', 6)->index();
            $table->string('office_name', 150);
            $table->string('district', 100)->nullable();
            $table->string('state', 100);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pincodes');
    }
};