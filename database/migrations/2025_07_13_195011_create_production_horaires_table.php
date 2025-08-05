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
        Schema::create('production_horaires', function (Blueprint $table) {
            $table->id();
            $table->string('unite_prod'); // ex. SAFI_TR1
            $table->date('date_prod'); // ex. 2023-02-24
            $table->string('heure_prod'); // ex. 15H
            $table->decimal('prod_value', 10, 2); // valeur numérique
            $table->timestamps();
            
            // Index pour optimiser les requêtes
            $table->index(['unite_prod', 'date_prod', 'heure_prod']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_horaires');
    }
};
