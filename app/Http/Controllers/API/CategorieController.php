<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use Illuminate\Http\JsonResponse;

class CategorieController extends Controller
{
    /**
     * GET /api/categories
     * Retourne toutes les catégories avec le nombre d'annonces actives
     */
    public function index(): JsonResponse
    {
        $categories = Categorie::withCount([
            'annonces as nb_annonces' => fn ($q) => $q->where('statut', 'actif'),
        ])->orderBy('nom')->get();

        return response()->json(['data' => $categories]);
    }
}
