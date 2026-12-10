<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const VALID_STATUSES = [
        'menunggu_driver',
        'driver_menuju_lokasi',
        'sudah_dijemput',
        'sudah_diantar',
    ];

    public function up(): void
    {
        DB::table('bookings')
            ->where(fn ($query) => $this->whereInvalidStatus($query))
            ->where(function ($query) {
                $query->whereIn('journey_status', ['completed', 'complete', 'delivered', 'finished'])
                    ->orWhereIn('status', ['completed', 'complete', 'delivered', 'finished']);
            })
            ->update(['journey_status' => 'sudah_diantar']);

        DB::table('bookings')
            ->where(fn ($query) => $this->whereInvalidStatus($query))
            ->where(function ($query) {
                $query->whereIn('journey_status', ['picked_up', 'picked-up', 'sudah_dijemput'])
                    ->orWhereIn('status', ['picked_up', 'picked-up', 'sudah_dijemput']);
            })
            ->update(['journey_status' => 'sudah_dijemput']);

        DB::table('bookings')
            ->where(fn ($query) => $this->whereInvalidStatus($query))
            ->where(function ($query) {
                $query->whereIn('journey_status', ['accepted', 'confirmed', 'paid'])
                    ->orWhereIn('status', ['accepted', 'confirmed', 'paid']);
            })
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('trips')
                    ->whereColumn('trips.id', 'bookings.trip_id')
                    ->where('trips.status', 'ongoing');
            })
            ->update(['journey_status' => 'driver_menuju_lokasi']);

        DB::table('bookings')
            ->where(fn ($query) => $this->whereInvalidStatus($query))
            ->update(['journey_status' => 'menunggu_driver']);

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('journey_status')
                ->default('menunggu_driver')
                ->nullable(false)
                ->change();
        });
    }

    public function down(): void
    {
        // Normalized legacy values cannot be restored to their original null or invalid values.
    }

    private function whereInvalidStatus($query): void
    {
        $query->whereNull('journey_status')
            ->orWhereNotIn('journey_status', self::VALID_STATUSES);
    }
};
