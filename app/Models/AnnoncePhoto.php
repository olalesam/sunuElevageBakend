<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnnoncePhoto extends Model
{
    protected $fillable = ['annonce_id', 'chemin', 'principale'];

    protected $casts = ['principale' => 'boolean'];

    public function annonce()
    {
        return $this->belongsTo(Annonce::class);
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->chemin);
    }
}
