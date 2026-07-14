<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('prenom');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('telephone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('localisation', 100)->nullable();
            $table->string('avatar')->nullable();
            $table->enum('role', ['eleveur', 'acheteur', 'veterinaire', 'admin'])->default('eleveur');
            $table->boolean('verifie')->default(false);
            $table->decimal('note', 2, 1)->default(0);
            $table->integer('nb_ventes')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
