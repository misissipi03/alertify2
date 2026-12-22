<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReportsTable extends Migration
{
    public function up()
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('location'); // User-input location
            $table->string('state'); // State name
            $table->text('description'); // Disaster description
            $table->decimal('latitude', 10, 7); // Latitude from Geocoding API
            $table->decimal('longitude', 10, 7); // Longitude from Geocoding API
            $table->string('disaster_type'); // Type of disaster
            $table->date('date'); // Date of the disaster
            $table->time('time'); // Time of the disaster
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('reports');
    }
}
