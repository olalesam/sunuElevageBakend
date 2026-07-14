<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ── Vétérinaires ────────────────────────────────────────────────────
        Schema::create('veterinaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('nom');
            $table->string('initiales', 4)->nullable();
            $table->string('specialite');
            $table->string('localisation', 100);
            $table->string('telephone_whatsapp', 20)->nullable();
            $table->string('couleur_bg', 20)->default('#EAF3DE');
            $table->string('couleur_fg', 20)->default('#15803D');
            $table->boolean('disponible')->default(true);
            $table->timestamps();
        });

        // ── Messagerie ──────────────────────────────────────────────────────
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expediteur_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('destinataire_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('annonce_id')->nullable()->constrained('annonces')->onDelete('set null');
            $table->text('contenu');
            $table->enum('type_conversation', ['vendeur', 'veterinaire', 'groupe'])->default('vendeur');
            $table->boolean('lu')->default(false);
            $table->timestamps();

            $table->index(['expediteur_id', 'destinataire_id']);
        });

        // ── Blog ─────────────────────────────────────────────────────────────
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auteur_id')->constrained('users')->onDelete('cascade');
            $table->string('titre');
            $table->string('slug')->unique();
            $table->text('extrait')->nullable();
            $table->longText('contenu');
            $table->string('image')->nullable();
            $table->string('categorie', 60)->nullable(); // Santé, Alimentation…
            $table->enum('statut', ['brouillon', 'publie'])->default('brouillon');
            $table->boolean('en_vedette')->default(false);
            $table->timestamps();

            $table->index(['statut', 'en_vedette']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('veterinaires');
    }
};
