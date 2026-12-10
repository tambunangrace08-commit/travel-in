<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dateTime('open_at')->nullable()->after('departure_date');
        });

        DB::table('trips')
            ->select(['id', 'departure_date', 'departure_time'])
            ->orderBy('id')
            ->chunkById(500, function ($trips): void {
                foreach ($trips as $trip) {
                    DB::table('trips')
                        ->where('id', $trip->id)
                        ->update([
                            'open_at' => Carbon::parse(
                                $trip->departure_date.' '.$trip->departure_time,
                                config('app.timezone'),
                            )->toDateTimeString(),
                        ]);
                }
            });

        Schema::table('trips', function (Blueprint $table) {
            $table->index(['status', 'open_at'], 'trips_status_open_at_index');
            $table->dropColumn('departure_time');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('pickup_lat', 10, 7)->nullable()->after('pickup_note');
            $table->decimal('pickup_lng', 10, 7)->nullable()->after('pickup_lat');
            $table->string('pickup_address', 255)->nullable()->after('pickup_lng');
        });
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->time('departure_time')->nullable()->after('departure_date');
        });

        DB::table('trips')
            ->select(['id', 'open_at'])
            ->orderBy('id')
            ->chunkById(500, function ($trips): void {
                foreach ($trips as $trip) {
                    DB::table('trips')
                        ->where('id', $trip->id)
                        ->update([
                            'departure_time' => Carbon::parse($trip->open_at, config('app.timezone'))->format('H:i:s'),
                        ]);
                }
            });

        Schema::table('trips', function (Blueprint $table) {
            $table->dropIndex('trips_status_open_at_index');
            $table->dropColumn('open_at');
            $table->time('departure_time')->nullable(false)->change();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['pickup_lat', 'pickup_lng', 'pickup_address']);
        });
    }
};
