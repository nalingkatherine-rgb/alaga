<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bhs_stations', function (Blueprint $table) {
            $table->string('facility_type', 20)->default('bhs')->after('name');
        });

        DB::table('bhs_stations')->where('name', 'RHU Boac Center')->update([
            'facility_type' => 'rhu',
            'barangay' => null,
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('bhs_personnel')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'rhu_supervisor')->update([
            'role' => 'bhs_personnel',
            'bhs_station_id' => null,
            'is_active' => false,
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['administrator', 'bhs_personnel'])->default('bhs_personnel')->change();
        });

        Schema::table('bhs_stations', function (Blueprint $table) {
            $table->dropColumn('facility_type');
        });
    }
};
