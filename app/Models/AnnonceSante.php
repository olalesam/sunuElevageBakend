<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnnonceSante extends Model
{
    protected $table    = 'annonce_santes';
    protected $fillable = ['annonce_id', 'label', 'statut', 'ok'];
    protected $casts    = ['ok' => 'boolean'];

    public function annonce()
    {
        return $this->belongsTo(Annonce::class);
    }
}
