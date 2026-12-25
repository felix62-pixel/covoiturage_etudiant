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
        Schema::create('trajets', function (Blueprint $table) {
    $table->id();
    $table->foreignId('conducteur_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('vehicule_id')->constrained('vehicules')->restrictOnDelete();
    $table->string('depart_label');
    $table->decimal('depart_lat', 10, 7);
    $table->decimal('depart_lng', 10, 7);
    $table->string('arrivee_label');
    $table->decimal('arrivee_lat', 10, 7);
    $table->decimal('arrivee_lng', 10, 7);
    $table->dateTime('date_depart');
    $table->unsignedTinyInteger('places_totales');
    $table->unsignedTinyInteger('places_disponibles');
    $table->decimal('prix_place', 10, 2);
    $table->string('statut', 20)->default('planifie');
    $table->timestamps();

    $table->index(['statut', 'date_depart']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trajets');
    }
};
