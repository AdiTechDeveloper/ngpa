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
        Schema::create('ngpa_registrations', function (Blueprint $table) {
            $table->id('registration_idp');
            $table->unsignedInteger('event_idf')->default(14);   // Event id (14 by default)
            $table->string('registration_code', 20)->unique();   // e.g. NGPA0001
            $table->string('qr_code', 255)->nullable();          // Path of the generated QR image

            $table->string('full_name', 150);                    // Name as required on the certificate
            $table->unsignedTinyInteger('age');
            $table->string('hospital_name', 200);
            $table->text('address');
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('mci_gmc_number', 50)->unique();
            $table->string('email', 150);
            $table->string('whatsapp_number', 15);

            $table->unsignedInteger('amount')->default(2000);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ngpa_registrations');
    }
};
