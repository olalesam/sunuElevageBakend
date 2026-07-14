<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Veterinaire;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VeterinaireController extends Controller
{
    /**
     * GET /api/veterinaires
     * Filtres : localisation, specialite, disponible
     */
    public function index(Request $request): JsonResponse
    {
        $query = Veterinaire::query();

        if ($loc = $request->query('localisation')) {
            $query->where('localisation', 'like', "%{$loc}%");
        }
        if ($spec = $request->query('specialite')) {
            $query->where('specialite', 'like', "%{$spec}%");
        }
        if ($request->query('disponible') !== null) {
            $query->where('disponible', (bool) $request->query('disponible'));
        }

        $vets = $query->orderBy('nom')->get();

        return response()->json(['data' => $vets]);
    }

    /**
     * GET /api/veterinaires/{id}
     */
    public function show(int $id): JsonResponse
    {
        $vet = Veterinaire::findOrFail($id);

        return response()->json(['data' => $vet]);
    }

    /**
     * POST /api/veterinaires  (admin)
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom'                => 'required|string|max:120',
            'initiales'          => 'nullable|string|max:4',
            'specialite'         => 'required|string|max:200',
            'localisation'       => 'required|string|max:100',
            'telephone_whatsapp' => 'nullable|string|max:20',
            'couleur_bg'         => 'nullable|string|max:20',
            'couleur_fg'         => 'nullable|string|max:20',
            'user_id'            => 'nullable|exists:users,id',
        ]);

        $vet = Veterinaire::create($data);

        return response()->json(['message' => 'Vétérinaire ajouté.', 'data' => $vet], 201);
    }

    /**
     * PUT /api/veterinaires/{id}  (admin)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $vet  = Veterinaire::findOrFail($id);
        $data = $request->validate([
            'nom'                => 'sometimes|string|max:120',
            'specialite'         => 'sometimes|string|max:200',
            'localisation'       => 'sometimes|string|max:100',
            'telephone_whatsapp' => 'nullable|string|max:20',
            'disponible'         => 'nullable|boolean',
        ]);

        $vet->update($data);

        return response()->json(['message' => 'Vétérinaire mis à jour.', 'data' => $vet]);
    }

    /**
     * DELETE /api/veterinaires/{id}  (admin)
     */
    public function destroy(int $id): JsonResponse
    {
        Veterinaire::findOrFail($id)->delete();

        return response()->json(['message' => 'Vétérinaire supprimé.']);
    }
}
