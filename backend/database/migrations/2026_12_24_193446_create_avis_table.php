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
        Schema::create('avis', function (Blueprint $table) {
    $table->id();
    $table->foreignId('trajet_id')->constrained('trajets')->cascadeOnDelete();
    $table->foreignId('auteur_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('cible_id')->constrained('users')->cascadeOnDelete();
    $table->unsignedTinyInteger('note');
    $table->text('commentaire')->nullable();
    $table->timestamps();

    $table->unique(['trajet_id', 'auteur_id']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('avis');
    }
};
