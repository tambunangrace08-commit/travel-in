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
        Schema::create('driver_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('vehicle_type');
            $table->string('vehicle_model');
            $table->unsignedSmallInteger('vehicle_year');
            $table->string('vehicle_color');
            $table->string('license_plate')->unique();
            $table->unsignedTinyInteger('passenger_seats');
            $table->json('car_photos');
            $table->string('driver_photo');
            $table->string('license_number');
            $table->string('license_photo');
            $table->string('national_id')->nullable();
            $table->string('emergency_contact_name');
            $table->string('emergency_contact_phone');
            $table->string('status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->boolean('auto_accept')->default(false);
            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_profiles');
    }
};
