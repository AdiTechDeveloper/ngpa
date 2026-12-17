<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ngpa_registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('ngpa_registrations', 'pincode')) {
                $table->string('pincode', 6)->nullable()->after('city');
            }
            if (!Schema::hasColumn('ngpa_registrations', 'area_name')) {
                $table->string('area_name', 150)->nullable()->after('pincode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ngpa_registrations', function (Blueprint $table) {
            $table->dropColumn(['pincode', 'area_name']);
        });
    }
};