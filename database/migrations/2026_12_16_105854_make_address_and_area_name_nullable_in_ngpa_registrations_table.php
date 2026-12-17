
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ngpa_registrations', function (Blueprint $table) {
            $table->text('address')->nullable()->change();
            $table->string('area_name', 150)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('ngpa_registrations', function (Blueprint $table) {
            $table->text('address')->nullable(false)->change();
            $table->string('area_name', 150)->nullable(false)->change();
        });
    }
};
