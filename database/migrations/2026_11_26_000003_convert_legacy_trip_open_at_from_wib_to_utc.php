<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $affected = DB::table('trips')->whereNotNull('open_at')->count();
        printf("Baris trips.open_at yang akan dikoreksi dari WIB ke UTC: %d\n", $affected);

        DB::table('trips')
            ->whereNotNull('open_at')
            ->orderBy('id')
            ->chunkById(500, function ($trips): void {
                foreach ($trips as $trip) {
                    DB::table('trips')
                        ->where('id', $trip->id)
                        ->update([
                            'open_at' => Carbon::parse($trip->open_at, config('app.display_timezone'))
                                ->utc()
                                ->format('Y-m-d H:i:s'),
                        ]);
                }
            });
    }

    public function down(): void
    {
        $affected = DB::table('trips')->whereNotNull('open_at')->count();
        printf("Baris trips.open_at yang akan dikembalikan ke waktu WIB: %d\n", $affected);

        DB::table('trips')
            ->whereNotNull('open_at')
            ->orderBy('id')
            ->chunkById(500, function ($trips): void {
                foreach ($trips as $trip) {
                    DB::table('trips')
                        ->where('id', $trip->id)
                        ->update([
                            'open_at' => Carbon::parse($trip->open_at, 'UTC')
                                ->timezone(config('app.display_timezone'))
                                ->format('Y-m-d H:i:s'),
                        ]);
                }
            });
    }
};
