<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Semua harga disimpan dalam rupiah utuh, dan semua datetime dalam UTC.
     */
    public function up(): void
    {
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->string('airline', 100);
            $table->string('flight_number', 20);
            $table->string('origin', 100);
            $table->string('destination', 100);
            $table->dateTime('departs_at')->index();
            $table->dateTime('arrives_at');
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('seats_total');
            $table->unsignedInteger('seats_booked')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hotels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('city', 100)->index();
            $table->text('address');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained('hotels')->restrictOnDelete();
            $table->string('name', 100);
            $table->unsignedSmallInteger('capacity');
            $table->unsignedInteger('rooms_total');
            $table->unsignedBigInteger('price_per_night');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('room_nights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained('room_types')->cascadeOnDelete();
            $table->date('night');
            $table->unsignedInteger('rooms_booked')->default(0);
            $table->unique(['room_type_id', 'night']);
        });

        Schema::create('tour_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('destination', 100)->index();
            $table->unsignedSmallInteger('duration_days');
            $table->text('description');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tour_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_package_id')->constrained('tour_packages')->restrictOnDelete();
            $table->date('departs_on')->index();
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('quota');
            $table->unsignedInteger('quota_booked')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_departures');
        Schema::dropIfExists('tour_packages');
        Schema::dropIfExists('room_nights');
        Schema::dropIfExists('room_types');
        Schema::dropIfExists('hotels');
        Schema::dropIfExists('flights');
    }
};
