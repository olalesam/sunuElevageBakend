<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'auteur_id', 'titre', 'slug', 'extrait',
        'contenu', 'image', 'categorie', 'statut', 'en_vedette',
    ];

    protected $casts = ['en_vedette' => 'boolean'];

    // Génère le slug automatiquement
    protected static function booted(): void
    {
        static::creating(function ($article) {
            if (empty($article->slug)) {
                $article->slug = Str::slug($article->titre);
            }
        });
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    public function scopePublie($query)
    {
        return $query->where('statut', 'publie');
    }
}
