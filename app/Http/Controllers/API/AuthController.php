<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom'        => 'required|string|max:80',
            'prenom'     => 'required|string|max:80',
            'email'      => 'required|email|unique:users,email',
            'password'   => 'required|string|min:8|confirmed',
            'telephone'  => 'nullable|string|max:20',
            'whatsapp'   => 'nullable|string|max:20',
            'localisation' => 'nullable|string|max:100',
            'role'       => 'nullable|in:eleveur,acheteur,veterinaire',
        ]);

        $user = User::create([
            'nom'          => $data['nom'],
            'prenom'       => $data['prenom'],
            'email'        => $data['email'],
            'password'     => Hash::make($data['password']),
            'telephone'    => $data['telephone']   ?? null,
            'whatsapp'     => $data['whatsapp']    ?? null,
            'localisation' => $data['localisation'] ?? null,
            'role'         => $data['role']         ?? 'eleveur',
        ]);

        $token = $user->createToken('sunuelevage')->plainTextToken;

        return response()->json([
            'message' => 'Compte créé avec succès.',
            'user'    => $this->formatUser($user),
            'token'   => $token,
        ], 201);
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email ou mot de passe incorrect.'],
            ]);
        }

        // Révoque les anciens tokens pour n'avoir qu'un token actif
        $user->tokens()->delete();
        $token = $user->createToken('sunuelevage')->plainTextToken;

        return response()->json([
            'message' => 'Connexion réussie.',
            'user'    => $this->formatUser($user),
            'token'   => $token,
        ]);
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    /**
     * GET /api/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->formatUser($request->user())]);
    }

    // ── Helper ────────────────────────────────────────────────────────────
    private function formatUser(User $user): array
    {
        return [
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
        ];
    }
}
