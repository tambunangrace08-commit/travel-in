<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('journey_status')->default('menunggu_driver');
            $table->timestamp('driver_menuju_lokasi_at')->nullable();
            $table->timestamp('dijemput_at')->nullable();
            $table->timestamp('diantar_at')->nullable();
            $table->index(['trip_id', 'journey_status']);
        });

        DB::table('bookings')
            ->where('status', 'completed')
            ->update(['journey_status' => 'sudah_diantar']);

        DB::table('bookings')
            ->where('status', 'accepted')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('trips')
                    ->whereColumn('trips.id', 'bookings.trip_id')
                    ->where('trips.status', 'ongoing');
            })
            ->update(['journey_status' => 'driver_menuju_lokasi']);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['trip_id', 'journey_status']);
            $table->dropColumn([
                'journey_status',
                'driver_menuju_lokasi_at',
                'dijemput_at',
                'diantar_at',
            ]);
        });
    }
};
