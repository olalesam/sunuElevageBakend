<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Annonce extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'categorie_id', 'titre', 'description',
        'prix', 'race', 'age', 'sexe', 'poids', 'couleur_animal',
        'localisation', 'telephone_whatsapp', 'statut', 'livre',
    ];

    protected $casts = [
        'prix'   => 'integer',
        'vues'   => 'integer',
        'livre'  => 'boolean',
    ];

    // ── Relations ─────────────────────────────────────────────────────────
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function categorie()
    {
        return $this->belongsTo(Categorie::class);
    }

    public function photos()
    {
        return $this->hasMany(AnnoncePhoto::class);
    }

    public function photoPrincipale()
    {
        return $this->hasOne(AnnoncePhoto::class)->where('principale', true);
    }

    public function santes()
    {
        return $this->hasMany(AnnonceSante::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────
    public function scopeActif($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeParCategorie($query, $categorieId)
    {
        return $query->where('categorie_id', $categorieId);
    }

    public function scopeRecherche($query, string $terme)
    {
        return $query->where(function ($q) use ($terme) {
            $q->where('titre', 'like', "%{$terme}%")
              ->orWhere('localisation', 'like', "%{$terme}%")
              ->orWhere('race', 'like', "%{$terme}%")
              ->orWhere('description', 'like', "%{$terme}%");
        });
    }

    // ── Accesseurs ────────────────────────────────────────────────────────
    public function getPrixFormatteAttribute(): string
    {
        return number_format($this->prix, 0, ',', ' ') . ' FCFA';
    }
}
