<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProfilController extends Controller
{
    /**
     * GET /api/profil
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'id'           => $user->id,
                'nom'          => $user->nom,
                'prenom'       => $user->prenom,
                'nom_complet'  => $user->nom_complet,
                'email'        => $user->email,
                'telephone'    => $user->telephone,
                'whatsapp'     => $user->whatsapp,
                'localisation' => $user->localisation,
                'avatar_url'   => $user->avatar_url,
                'role'         => $user->role,
                'verifie'      => $user->verifie,
                'note'         => $user->note,
                'nb_ventes'    => $user->nb_ventes,
                'created_at'   => $user->created_at->toDateString(),
            ],
        ]);
    }

    /**
     * PUT /api/profil
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nom'          => 'sometimes|string|max:80',
            'prenom'       => 'sometimes|string|max:80',
            'telephone'    => 'nullable|string|max:20',
            'whatsapp'     => 'nullable|string|max:20',
            'localisation' => 'nullable|string|max:100',
        ]);

        $user->update($data);

        return response()->json([
            'message' => 'Profil mis à jour.',
            'data'    => $user->fresh(),
        ]);
    }

    /**
     * POST /api/profil/avatar
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user = $request->user();

        // Supprimer l'ancien avatar
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $chemin = $request->file('avatar')->store("avatars", 'public');
        $user->update(['avatar' => $chemin]);

        return response()->json([
            'message'    => 'Avatar mis à jour.',
            'avatar_url' => $user->avatar_url,
        ]);
    }

    /**
     * GET /api/profil/annonces
     */
    public function mesAnnonces(Request $request): JsonResponse
    {
        $annonces = $request->user()
            ->annonces()
            ->with(['categorie', 'photoPrincipale'])
            ->latest()
            ->paginate(10);

        return response()->json(['data' => $annonces]);
    }

    /**
     * GET /api/profil/stats
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        $stats = [
            'total_annonces' => $user->annonces()->count(),
            'actives'        => $user->annonces()->where('statut', 'actif')->count(),
            'vendues'        => $user->annonces()->where('statut', 'vendu')->count(),
            'total_vues'     => $user->annonces()->sum('vues'),
            'nb_ventes'      => $user->nb_ventes,
            'note'           => $user->note,
        ];

        return response()->json(['data' => $stats]);
    }

    /**
     * PUT /api/profil/password
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ancien_password'        => 'required|string',
            'password'               => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($data['ancien_password'], $user->password)) {
            throw ValidationException::withMessages([
                'ancien_password' => ['Mot de passe actuel incorrect.'],
            ]);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        $user->tokens()->delete(); // Déconnecter toutes les sessions

        return response()->json(['message' => 'Mot de passe modifié. Veuillez vous reconnecter.']);
    }
}
