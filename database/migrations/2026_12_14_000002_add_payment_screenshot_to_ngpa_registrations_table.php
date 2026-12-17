<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ngpa_registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('ngpa_registrations', 'payment_screenshot')) {
                $table->string('payment_screenshot', 255)->nullable()->after('amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ngpa_registrations', function (Blueprint $table) {
            $table->dropColumn('payment_screenshot');
        });
    }
};