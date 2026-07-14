<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\AnnoncePhoto;
use App\Models\AnnonceSante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AnnonceController extends Controller
{
    /**
     * GET /api/annonces
     * Paramètres : search, categorie_id, localisation, prix_min, prix_max,
     *              statut, sexe, sort (recent|prix_asc|prix_desc|vues), per_page
     */
    public function index(Request $request): JsonResponse
    {
        $query = Annonce::with(['user', 'categorie', 'photoPrincipale'])
                        ->actif();

        // Recherche full-text
        if ($search = $request->query('search')) {
            $query->recherche($search);
        }

        // Filtres
        if ($cat = $request->query('categorie_id')) {
            $query->parCategorie((int) $cat);
        }
        if ($loc = $request->query('localisation')) {
            $query->where('localisation', 'like', "%{$loc}%");
        }
        if ($min = $request->query('prix_min')) {
            $query->where('prix', '>=', (int) $min);
        }
        if ($max = $request->query('prix_max')) {
            $query->where('prix', '<=', (int) $max);
        }
        if ($sexe = $request->query('sexe')) {
            $query->where('sexe', $sexe);
        }

        // Tri
        match ($request->query('sort', 'recent')) {
            'prix_asc'  => $query->orderBy('prix'),
            'prix_desc' => $query->orderByDesc('prix'),
            'vues'      => $query->orderByDesc('vues'),
            default     => $query->latest(),
        };

        $perPage  = min((int) ($request->query('per_page', 12)), 50);
        $annonces = $query->paginate($perPage);

        return response()->json([
            'data'       => $annonces->items(),
            'pagination' => [
                'total'        => $annonces->total(),
                'per_page'     => $annonces->perPage(),
                'current_page' => $annonces->currentPage(),
                'last_page'    => $annonces->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/annonces/{id}
     */
    public function show(int $id): JsonResponse
    {
        $annonce = Annonce::with(['user', 'categorie', 'photos', 'santes'])->findOrFail($id);

        // Incrémenter les vues
        $annonce->increment('vues');

        return response()->json(['data' => $annonce]);
    }

    /**
     * GET /api/annonces/{id}/similar
     */
    public function similar(int $id): JsonResponse
    {
        $annonce = Annonce::findOrFail($id);

        $similaires = Annonce::with(['categorie', 'photoPrincipale'])
            ->actif()
            ->where('id', '!=', $id)
            ->where(function ($q) use ($annonce) {
                $q->where('categorie_id', $annonce->categorie_id)
                  ->orWhere('localisation', $annonce->localisation);
            })
            ->latest()
            ->limit(4)
            ->get();

        return response()->json(['data' => $similaires]);
    }

    /**
     * POST /api/annonces
     * Crée une annonce avec photos (multipart/form-data)
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'categorie_id'        => 'required|exists:categories,id',
            'titre'               => 'required|string|max:120',
            'description'         => 'nullable|string|max:2000',
            'prix'                => 'required|integer|min:0',
            'race'                => 'nullable|string|max:80',
            'age'                 => 'nullable|string|max:40',
            'sexe'                => 'nullable|in:male,femelle,mixte',
            'poids'               => 'nullable|string|max:40',
            'couleur_animal'      => 'nullable|string|max:60',
            'localisation'        => 'required|string|max:100',
            'telephone_whatsapp'  => 'nullable|string|max:20',
            'livre'               => 'nullable|boolean',
            'photos'              => 'nullable|array|max:5',
            'photos.*'            => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'santes'              => 'nullable|array',
            'santes.*.label'      => 'required|string',
            'santes.*.statut'     => 'required|string',
            'santes.*.ok'         => 'nullable|boolean',
        ]);

        $annonce = Annonce::create(array_merge(
            $data,
            ['user_id' => $request->user()->id]
        ));

        // Enregistrement des photos
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $i => $photo) {
                $chemin = $photo->store("annonces/{$annonce->id}", 'public');
                AnnoncePhoto::create([
                    'annonce_id' => $annonce->id,
                    'chemin'     => $chemin,
                    'principale' => $i === 0,
                ]);
            }
        }

        // Enregistrement des données santé
        if (! empty($data['santes'])) {
            foreach ($data['santes'] as $sante) {
                AnnonceSante::create(array_merge($sante, ['annonce_id' => $annonce->id]));
            }
        }

        $annonce->load(['categorie', 'photos', 'santes']);

        return response()->json([
            'message' => 'Annonce publiée avec succès.',
            'data'    => $annonce,
        ], 201);
    }

    /**
     * POST /api/annonces/{id}  (multipart, méthode spoofée avec _method=PUT)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $annonce = Annonce::findOrFail($id);
        $this->authorize('update', $annonce);

        $data = $request->validate([
            'categorie_id'       => 'sometimes|exists:categories,id',
            'titre'              => 'sometimes|string|max:120',
            'description'        => 'nullable|string|max:2000',
            'prix'               => 'sometimes|integer|min:0',
            'race'               => 'nullable|string|max:80',
            'age'                => 'nullable|string|max:40',
            'sexe'               => 'nullable|in:male,femelle,mixte',
            'poids'              => 'nullable|string|max:40',
            'couleur_animal'     => 'nullable|string|max:60',
            'localisation'       => 'sometimes|string|max:100',
            'telephone_whatsapp' => 'nullable|string|max:20',
            'livre'              => 'nullable|boolean',
            'nouvelles_photos'   => 'nullable|array|max:5',
            'nouvelles_photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $annonce->update($data);

        if ($request->hasFile('nouvelles_photos')) {
            foreach ($request->file('nouvelles_photos') as $i => $photo) {
                $chemin = $photo->store("annonces/{$annonce->id}", 'public');
                AnnoncePhoto::create([
                    'annonce_id' => $annonce->id,
                    'chemin'     => $chemin,
                    'principale' => false,
                ]);
            }
        }

        $annonce->load(['categorie', 'photos', 'santes']);

        return response()->json([
            'message' => 'Annonce mise à jour.',
            'data'    => $annonce,
        ]);
    }

    /**
     * DELETE /api/annonces/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $annonce = Annonce::findOrFail($id);
        $this->authorize('delete', $annonce);

        // Supprimer les photos du disque
        foreach ($annonce->photos as $photo) {
            Storage::disk('public')->delete($photo->chemin);
        }

        $annonce->delete();

        return response()->json(['message' => 'Annonce supprimée.']);
    }

    /**
     * PATCH /api/annonces/{id}/statut
     */
    public function updateStatut(Request $request, int $id): JsonResponse
    {
        $annonce = Annonce::findOrFail($id);
        $this->authorize('update', $annonce);

        $data = $request->validate([
            'statut' => 'required|in:actif,vendu,suspendu',
        ]);

        $annonce->update($data);

        // Si vendu, incrémenter le compteur de l'éleveur
        if ($data['statut'] === 'vendu') {
            $annonce->user->increment('nb_ventes');
        }

        return response()->json([
            'message' => 'Statut mis à jour.',
            'data'    => $annonce,
        ]);
    }
}
