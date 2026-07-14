<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('annonces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('categorie_id')->constrained('categories');
            $table->string('titre');
            $table->text('description')->nullable();
            $table->decimal('prix', 10, 0);
            $table->string('race', 80)->nullable();
            $table->string('age', 40)->nullable();
            $table->enum('sexe', ['male', 'femelle', 'mixte'])->default('male');
            $table->string('poids', 40)->nullable();
            $table->string('couleur_animal', 60)->nullable();
            $table->string('localisation', 100);
            $table->string('telephone_whatsapp', 20)->nullable();
            $table->enum('statut', ['actif', 'vendu', 'suspendu'])->default('actif');
            $table->integer('vues')->default(0);
            $table->boolean('livre')->default(false); // livraison possible
            $table->timestamps();

            $table->index(['categorie_id', 'statut']);
            $table->index(['localisation', 'statut']);
        });

        // Photos d'une annonce (relation 1-n)
        Schema::create('annonce_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annonce_id')->constrained()->onDelete('cascade');
            $table->string('chemin');      // chemin stockage
            $table->boolean('principale')->default(false);
            $table->timestamps();
        });

        // Santé / vaccinations d'une annonce
        Schema::create('annonce_santes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annonce_id')->constrained()->onDelete('cascade');
            $table->string('label');       // ex: Pasteurellose
            $table->string('statut');      // ex: Vacciné (mars 2026)
            $table->boolean('ok')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annonce_santes');
        Schema::dropIfExists('annonce_photos');
        Schema::dropIfExists('annonces');
    }
};
