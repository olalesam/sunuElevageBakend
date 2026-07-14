<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    /**
     * GET /api/blog
     */
    public function index(Request $request): JsonResponse
    {
        $query = Article::with('auteur')->publie();

        if ($cat = $request->query('categorie')) {
            $query->where('categorie', $cat);
        }
        if ($request->query('en_vedette')) {
            $query->where('en_vedette', true);
        }

        $articles = $query->latest()->paginate(9);

        return response()->json(['data' => $articles]);
    }

    /**
     * GET /api/blog/{id}
     */
    public function show(int $id): JsonResponse
    {
        $article = Article::with('auteur')->findOrFail($id);

        return response()->json(['data' => $article]);
    }

    /**
     * POST /api/blog  (admin)
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titre'      => 'required|string|max:200',
            'extrait'    => 'nullable|string|max:500',
            'contenu'    => 'required|string',
            'categorie'  => 'nullable|string|max:60',
            'statut'     => 'nullable|in:brouillon,publie',
            'en_vedette' => 'nullable|boolean',
            'image'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('blog', 'public');
        }

        $article = Article::create(array_merge($data, [
            'auteur_id' => $request->user()->id,
            'slug'      => Str::slug($data['titre']),
        ]));

        return response()->json(['message' => 'Article créé.', 'data' => $article], 201);
    }

    /**
     * PUT /api/blog/{id}  (admin)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $article = Article::findOrFail($id);
        $data    = $request->validate([
            'titre'      => 'sometimes|string|max:200',
            'extrait'    => 'nullable|string|max:500',
            'contenu'    => 'sometimes|string',
            'categorie'  => 'nullable|string|max:60',
            'statut'     => 'nullable|in:brouillon,publie',
            'en_vedette' => 'nullable|boolean',
            'image'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        if ($request->hasFile('image')) {
            if ($article->image) Storage::disk('public')->delete($article->image);
            $data['image'] = $request->file('image')->store('blog', 'public');
        }
        if (isset($data['titre'])) {
            $data['slug'] = Str::slug($data['titre']);
        }

        $article->update($data);

        return response()->json(['message' => 'Article mis à jour.', 'data' => $article]);
    }

    /**
     * DELETE /api/blog/{id}  (admin)
     */
    public function destroy(int $id): JsonResponse
    {
        $article = Article::findOrFail($id);
        if ($article->image) Storage::disk('public')->delete($article->image);
        $article->delete();

        return response()->json(['message' => 'Article supprimé.']);
    }
}
