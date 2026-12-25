<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Avis;
use App\Models\Reservation;
use App\Models\Trajet;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvisController extends Controller
{
    public function index(User $user): JsonResponse
    {
        $avis = Avis::query()
            ->with([
                'auteur:id,name,avatar',
                'trajet:id,depart_label,arrivee_label,date_depart',
            ])
            ->where('cible_id', $user->id)
            ->latest()
            ->paginate(15);

        $moyenne = Avis::query()
            ->where('cible_id', $user->id)
            ->avg('note');

        return response()->json([
            'note_moyenne' => $moyenne ? round((float) $moyenne, 2) : null,
            'avis' => $avis,
        ]);
    }

    public function store(Request $request, Trajet $trajet): JsonResponse
    {
        if ($trajet->statut !== 'termine') {
            return response()->json([
                'message' => 'Vous ne pouvez noter qu’un trajet terminé.',
            ], 422);
        }

        $validated = $request->validate([
            'cible_id' => ['required', 'integer', 'exists:users,id'],
            'note' => ['required', 'integer', 'min:1', 'max:5'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        $auteur = $request->user();

        if ($auteur->id === (int) $validated['cible_id']) {
            return response()->json([
                'message' => 'Vous ne pouvez pas vous noter vous-même.',
            ], 422);
        }

        $estConducteur = $trajet->conducteur_id === $auteur->id;
        $estPassager = Reservation::query()
            ->where('trajet_id', $trajet->id)
            ->where('passager_id', $auteur->id)
            ->where('statut', 'confirmee')
            ->exists();

        if (! $estConducteur && ! $estPassager) {
            return response()->json([
                'message' => 'Seuls les participants du trajet peuvent laisser un avis.',
            ], 403);
        }

        $dejaNote = Avis::query()
            ->where('trajet_id', $trajet->id)
            ->where('auteur_id', $auteur->id)
            ->exists();

        if ($dejaNote) {
            return response()->json([
                'message' => 'Vous avez déjà laissé un avis pour ce trajet.',
            ], 409);
        }

        $avis = Avis::create([
            'trajet_id' => $trajet->id,
            'auteur_id' => $auteur->id,
            'cible_id' => $validated['cible_id'],
            'note' => $validated['note'],
            'commentaire' => $validated['commentaire'] ?? null,
        ]);

        return response()->json([
            'message' => 'Avis enregistré.',
            'data' => $avis->load('auteur:id,name,avatar'),
        ], 201);
    }
}
