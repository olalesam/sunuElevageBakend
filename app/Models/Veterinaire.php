<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Veterinaire extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'nom', 'initiales', 'specialite',
        'localisation', 'telephone_whatsapp',
        'couleur_bg', 'couleur_fg', 'disponible',
    ];

    protected $casts = ['disponible' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
