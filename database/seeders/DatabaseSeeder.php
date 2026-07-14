<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Categorie;
use App\Models\User;
use App\Models\Veterinaire;
use App\Models\Annonce;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Catégories ────────────────────────────────────────────────────
        $categories = [
            ['nom' => 'Moutons',   'emoji' => '🐏', 'couleur' => 'green'],
            ['nom' => 'Bovins',    'emoji' => '🐄', 'couleur' => 'amber'],
            ['nom' => 'Volailles', 'emoji' => '🐔', 'couleur' => 'blue'],
            ['nom' => 'Caprins',   'emoji' => '🐐', 'couleur' => 'pink'],
            ['nom' => 'Camelins',  'emoji' => '🐪', 'couleur' => 'purple'],
        ];
        foreach ($categories as $cat) {
            Categorie::firstOrCreate(['nom' => $cat['nom']], $cat);
        }

        // ── Utilisateur admin ─────────────────────────────────────────────
        $admin = User::firstOrCreate(['email' => 'admin@sunuelevage.sn'], [
            'nom'      => 'Admin',
            'prenom'   => 'SunuElevage',
            'password' => Hash::make('Admin@1234'),
            'role'     => 'admin',
            'verifie'  => true,
        ]);

        // ── Éleveur de démonstration ──────────────────────────────────────
        $eleveur = User::firstOrCreate(['email' => 'abdou@sunuelevage.sn'], [
            'nom'          => 'Mbaye',
            'prenom'       => 'Abdou',
            'password'     => Hash::make('Eleveur@123'),
            'telephone'    => '221770000001',
            'whatsapp'     => '221770000001',
            'localisation' => 'Dakar, Médina',
            'role'         => 'eleveur',
            'verifie'      => true,
            'note'         => 4.8,
            'nb_ventes'    => 12,
        ]);

        // ── Vétérinaires ──────────────────────────────────────────────────
        $vets = [
            ['nom' => 'Dr. Diallo Thierno',  'initiales' => 'DT', 'specialite' => 'Bovins · Ovins · Urgences',     'localisation' => 'Dakar, Médina',  'couleur_bg' => '#EAF3DE', 'couleur_fg' => '#15803D', 'telephone_whatsapp' => '221770001001'],
            ['nom' => 'Dr. Fall Sokhna',     'initiales' => 'FS', 'specialite' => 'Volailles · Petits ruminants',  'localisation' => 'Thiès',          'couleur_bg' => '#FAEEDA', 'couleur_fg' => '#92400E', 'telephone_whatsapp' => '221770001002'],
            ['nom' => 'Dr. Mbaye Ndèye',     'initiales' => 'MN', 'specialite' => 'Bovins · Camelins',             'localisation' => 'Saint-Louis',    'couleur_bg' => '#EDE9FE', 'couleur_fg' => '#5B21B6', 'telephone_whatsapp' => '221770001003'],
            ['nom' => 'Dr. Sow Binta',       'initiales' => 'SB', 'specialite' => 'Ovins · Caprins',               'localisation' => 'Ziguinchor',     'couleur_bg' => '#FBEAF0', 'couleur_fg' => '#9D174D', 'telephone_whatsapp' => '221770001004'],
            ['nom' => 'Dr. Ako Thiagane',    'initiales' => 'AT', 'specialite' => 'Bovins · Équidés',              'localisation' => 'Kaolack',        'couleur_bg' => '#E6F1FB', 'couleur_fg' => '#1D4ED8', 'telephone_whatsapp' => '221770001005'],
            ['nom' => 'Dr. Niang Daouda',    'initiales' => 'ND', 'specialite' => 'Volailles · Porcins',           'localisation' => 'Rufisque',       'couleur_bg' => '#EAF3DE', 'couleur_fg' => '#15803D', 'telephone_whatsapp' => '221770001006'],
        ];
        foreach ($vets as $vet) {
            Veterinaire::firstOrCreate(['nom' => $vet['nom']], $vet);
        }

        // ── Annonces de démonstration ─────────────────────────────────────
        $mouton = Categorie::where('nom', 'Moutons')->first();
        $bovin  = Categorie::where('nom', 'Bovins')->first();

        if ($mouton && !Annonce::where('titre', 'Mouton Ladoum Tabaski')->exists()) {
            Annonce::create([
                'user_id'            => $eleveur->id,
                'categorie_id'       => $mouton->id,
                'titre'              => 'Mouton Ladoum Tabaski',
                'description'        => 'Beau mouton Ladoum de race pure, élevé en plein air. Excellent état de santé, alimentation équilibrée. Idéal pour la Tabaski ou la reproduction. Animal calme et docile. Livraison possible sur Dakar.',
                'prix'               => 150000,
                'race'               => 'Ladoum',
                'age'                => '2 ans',
                'sexe'               => 'male',
                'poids'              => '~65 kg',
                'couleur_animal'     => 'Blanc / Roux',
                'localisation'       => 'Dakar',
                'telephone_whatsapp' => '221770000001',
                'statut'             => 'actif',
                'vues'               => 128,
                'livre'              => true,
            ]);
        }

        if ($bovin && !Annonce::where('titre', 'Vache Zébu laitière')->exists()) {
            Annonce::create([
                'user_id'            => $eleveur->id,
                'categorie_id'       => $bovin->id,
                'titre'              => 'Vache Zébu laitière',
                'description'        => 'Vache laitière en excellente santé, production de 8 à 10L de lait par jour. Toutes les vaccinations à jour. Très docile, facile à traire.',
                'prix'               => 320000,
                'race'               => 'Zébu',
                'age'                => '4 ans',
                'sexe'               => 'femelle',
                'poids'              => '~280 kg',
                'couleur_animal'     => 'Brun clair',
                'localisation'       => 'Thiès',
                'telephone_whatsapp' => '221770000001',
                'statut'             => 'actif',
                'vues'               => 95,
                'livre'              => false,
            ]);
        }

        // ── Article de blog ───────────────────────────────────────────────
        if (!Article::where('slug', 'bien-choisir-son-mouton-pour-la-tabaski')->exists()) {
            Article::create([
                'auteur_id'  => $admin->id,
                'titre'      => 'Comment bien choisir son mouton pour la Tabaski',
                'slug'       => 'bien-choisir-son-mouton-pour-la-tabaski',
                'extrait'    => 'Nos conseils pratiques pour choisir un animal sain et au meilleur prix.',
                'contenu'    => "Choisir un bon mouton pour la Tabaski est une décision importante...\n\n(Contenu complet à rédiger)",
                'categorie'  => 'Conseils',
                'statut'     => 'publie',
                'en_vedette' => true,
            ]);
        }

        $this->command->info('✅ Seed SunuElevage terminé avec succès.');
    }
}
