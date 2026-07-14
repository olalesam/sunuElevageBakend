<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    /**
     * GET /api/messages
     * Tous les messages de l'utilisateur connecté (reçus + envoyés)
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $messages = Message::with(['expediteur', 'destinataire', 'annonce'])
            ->where('expediteur_id', $userId)
            ->orWhere('destinataire_id', $userId)
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $messages]);
    }

    /**
     * GET /api/messages/conversations
     * Liste des conversations (une ligne par interlocuteur unique)
     */
    public function conversations(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        // Sous-requête : dernier message de chaque conversation
        $conversations = Message::with(['expediteur', 'destinataire'])
            ->where(function ($q) use ($userId) {
                $q->where('expediteur_id', $userId)
                  ->orWhere('destinataire_id', $userId);
            })
            ->orderByDesc('created_at')
            ->get()
            ->groupBy(function ($msg) use ($userId) {
                // Clé unique = id de l'interlocuteur
                return $msg->expediteur_id === $userId
                    ? $msg->destinataire_id
                    : $msg->expediteur_id;
            })
            ->map(fn ($msgs) => $msgs->first()) // garder seulement le dernier
            ->values();

        return response()->json(['data' => $conversations]);
    }

    /**
     * GET /api/messages/conversation/{userId}
     * Historique complet avec un interlocuteur
     */
    public function conversation(Request $request, int $userId): JsonResponse
    {
        $meId = $request->user()->id;

        $messages = Message::with(['expediteur'])
            ->where(function ($q) use ($meId, $userId) {
                $q->where('expediteur_id', $meId)->where('destinataire_id', $userId);
            })
            ->orWhere(function ($q) use ($meId, $userId) {
                $q->where('expediteur_id', $userId)->where('destinataire_id', $meId);
            })
            ->orderBy('created_at')
            ->get();

        // Marquer les messages reçus comme lus
        Message::where('expediteur_id', $userId)
               ->where('destinataire_id', $meId)
               ->where('lu', false)
               ->update(['lu' => true]);

        return response()->json(['data' => $messages]);
    }

    /**
     * POST /api/messages
     * Envoyer un message
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'destinataire_id'   => 'required|exists:users,id',
            'contenu'           => 'required|string|max:2000',
            'annonce_id'        => 'nullable|exists:annonces,id',
            'type_conversation' => 'nullable|in:vendeur,veterinaire,groupe',
        ]);

        // Empêcher de s'envoyer un message à soi-même
        if ((int) $data['destinataire_id'] === $request->user()->id) {
            return response()->json(['message' => 'Action non autorisée.'], 422);
        }

        $message = Message::create(array_merge($data, [
            'expediteur_id'     => $request->user()->id,
            'type_conversation' => $data['type_conversation'] ?? 'vendeur',
        ]));

        $message->load(['expediteur', 'destinataire', 'annonce']);

        return response()->json(['message' => 'Message envoyé.', 'data' => $message], 201);
    }

    /**
     * PUT /api/messages/{id}/lu
     * Marquer un message comme lu
     */
    public function marquerLu(Request $request, int $id): JsonResponse
    {
        $message = Message::findOrFail($id);

        if ($message->destinataire_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $message->update(['lu' => true]);

        return response()->json(['message' => 'Message marqué comme lu.']);
    }
}
