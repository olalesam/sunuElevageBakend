<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\AnnonceController;
use App\Http\Controllers\API\VeterinaireController;
use App\Http\Controllers\API\MessageController;
use App\Http\Controllers\API\BlogController;
use App\Http\Controllers\API\ProfilController;
use App\Http\Controllers\API\CategorieController;

/*
|--------------------------------------------------------------------------
| API Routes — SunuElevage
|--------------------------------------------------------------------------
|
| Prefix : /api
| Auth   : Laravel Sanctum (Bearer token)
|
*/

// ── Authentification (public) ─────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);
    Route::post('logout',   [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('me',        [AuthController::class, 'me'])->middleware('auth:sanctum');
});

// ── Catégories (public) ───────────────────────────────────────────────────
Route::get('categories', [CategorieController::class, 'index']);

// ── Annonces (lecture publique) ───────────────────────────────────────────
Route::prefix('annonces')->group(function () {
    Route::get('/',           [AnnonceController::class, 'index']);    // GET  /api/annonces
    Route::get('{id}',        [AnnonceController::class, 'show']);     // GET  /api/annonces/{id}
    Route::get('{id}/similar',[AnnonceController::class, 'similar']); // GET  /api/annonces/{id}/similar
});

// ── Vétérinaires (lecture publique) ───────────────────────────────────────
Route::prefix('veterinaires')->group(function () {
    Route::get('/',    [VeterinaireController::class, 'index']); // GET  /api/veterinaires
    Route::get('{id}',[VeterinaireController::class, 'show']);   // GET  /api/veterinaires/{id}
});

// ── Blog (lecture publique) ───────────────────────────────────────────────
Route::prefix('blog')->group(function () {
    Route::get('/',    [BlogController::class, 'index']); // GET  /api/blog
    Route::get('{id}',[BlogController::class, 'show']);   // GET  /api/blog/{id}
});

// ── Routes protégées (Sanctum) ────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Annonces — écriture
    Route::post  ('annonces',        [AnnonceController::class, 'store']);   // POST   /api/annonces
    Route::post  ('annonces/{id}',   [AnnonceController::class, 'update']);  // POST   /api/annonces/{id}  (multipart)
    Route::delete('annonces/{id}',   [AnnonceController::class, 'destroy']); // DELETE /api/annonces/{id}
    Route::patch ('annonces/{id}/statut', [AnnonceController::class, 'updateStatut']); // PATCH /api/annonces/{id}/statut

    // Messagerie
    Route::prefix('messages')->group(function () {
        Route::get ('/',                  [MessageController::class, 'index']);       // GET  /api/messages
        Route::get ('conversations',      [MessageController::class, 'conversations']); // GET  /api/messages/conversations
        Route::get ('conversation/{userId}', [MessageController::class, 'conversation']); // GET  /api/messages/conversation/{userId}
        Route::post('/',                  [MessageController::class, 'store']);       // POST /api/messages
        Route::put ('{id}/lu',            [MessageController::class, 'marquerLu']);  // PUT  /api/messages/{id}/lu
    });

    // Profil utilisateur
    Route::prefix('profil')->group(function () {
        Route::get ('/',           [ProfilController::class, 'show']);           // GET  /api/profil
        Route::put ('/',           [ProfilController::class, 'update']);         // PUT  /api/profil
        Route::post('avatar',      [ProfilController::class, 'uploadAvatar']);   // POST /api/profil/avatar
        Route::get ('annonces',    [ProfilController::class, 'mesAnnonces']);    // GET  /api/profil/annonces
        Route::get ('stats',       [ProfilController::class, 'stats']);          // GET  /api/profil/stats
        Route::put ('password',    [ProfilController::class, 'updatePassword']); // PUT  /api/profil/password
    });

    // Vétérinaires — écriture (admin)
    Route::post  ('veterinaires',        [VeterinaireController::class, 'store'])->middleware('role:admin');
    Route::put   ('veterinaires/{id}',   [VeterinaireController::class, 'update'])->middleware('role:admin');
    Route::delete('veterinaires/{id}',   [VeterinaireController::class, 'destroy'])->middleware('role:admin');

    // Blog — écriture (admin)
    Route::post  ('blog',        [BlogController::class, 'store'])->middleware('role:admin');
    Route::put   ('blog/{id}',   [BlogController::class, 'update'])->middleware('role:admin');
    Route::delete('blog/{id}',   [BlogController::class, 'destroy'])->middleware('role:admin');
});
