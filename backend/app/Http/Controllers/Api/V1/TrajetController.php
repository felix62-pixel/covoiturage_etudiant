<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Trajet;
use App\Models\Vehicule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrajetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Trajet::query()
            ->with([
                'conducteur:id,name,telephone,role,avatar',
                'vehicule:id,user_id,marque,modele,couleur,immatriculation,nb_places_max',
            ]);

        if ($request->filled('depart')) {
            $depart = $request->string('depart')->trim();
            $query->where('depart_label', 'like', "%{$depart}%");
        }

        if ($request->filled('arrivee')) {
            $arrivee = $request->string('arrivee')->trim();
            $query->where('arrivee_label', 'like', "%{$arrivee}%");
        }

        if ($request->filled('date')) {
            $query->whereDate('date_depart', $request->date('date')->toDateString());
        }

        if ($request->filled('places_min')) {
            $query->where('places_disponibles', '>=', (int) $request->input('places_min'));
        }

        $statut = $request->string('statut')->toString();
        $query->where('statut', $statut !== '' ? $statut : 'planifie');

        $trajets = $query->orderBy('date_depart')->paginate(15);

        return response()->json($trajets);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicule_id' => ['required', 'integer', 'exists:vehicules,id'],
            'depart_label' => ['required', 'string', 'max:255'],
            'depart_lat' => ['required', 'numeric', 'between:-90,90'],
            'depart_lng' => ['required', 'numeric', 'between:-180,180'],
            'arrivee_label' => ['required', 'string', 'max:255'],
            'arrivee_lat' => ['required', 'numeric', 'between:-90,90'],
            'arrivee_lng' => ['required', 'numeric', 'between:-180,180'],
            'date_depart' => ['required', 'date', 'after:now'],
            'places_totales' => ['required', 'integer', 'min:1', 'max:8'],
            'prix_place' => ['required', 'numeric', 'min:0'],
        ]);

        $user = $request->user();
        $vehicule = Vehicule::findOrFail($validated['vehicule_id']);

        if ($vehicule->user_id !== $user->id) {
            return response()->json([
                'message' => 'Ce véhicule ne vous appartient pas.',
            ], 403);
        }

        if ($validated['places_totales'] > $vehicule->nb_places_max) {
            return response()->json([
                'message' => 'Le nombre de places dépasse la capacité du véhicule.',
            ], 422);
        }

        $trajet = Trajet::create([
            'conducteur_id' => $user->id,
            'vehicule_id' => $vehicule->id,
            'depart_label' => $validated['depart_label'],
            'depart_lat' => $validated['depart_lat'],
            'depart_lng' => $validated['depart_lng'],
            'arrivee_label' => $validated['arrivee_label'],
            'arrivee_lat' => $validated['arrivee_lat'],
            'arrivee_lng' => $validated['arrivee_lng'],
            'date_depart' => $validated['date_depart'],
            'places_totales' => $validated['places_totales'],
            'places_disponibles' => $validated['places_totales'],
            'prix_place' => $validated['prix_place'],
            'statut' => 'planifie',
        ]);

        $trajet->load(['conducteur:id,name,telephone,role,avatar', 'vehicule']);

        return response()->json([
            'message' => 'Trajet publié.',
            'data' => $trajet,
        ], 201);
    }

    public function show(Trajet $trajet): JsonResponse
    {
        $trajet->load([
            'conducteur:id,name,telephone,role,avatar',
            'vehicule',
            'positions' => fn ($q) => $q->latest('created_at')->limit(1),
        ]);

        return response()->json([
            'data' => $trajet,
        ]);
    }

    public function update(Request $request, Trajet $trajet): JsonResponse
    {
        if ($trajet->conducteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        if ($trajet->statut !== 'planifie') {
            return response()->json([
                'message' => 'Seul un trajet planifié peut être modifié.',
            ], 422);
        }

        $validated = $request->validate([
            'depart_label' => ['sometimes', 'string', 'max:255'],
            'depart_lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'depart_lng' => ['sometimes', 'numeric', 'between:-180,180'],
            'arrivee_label' => ['sometimes', 'string', 'max:255'],
            'arrivee_lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'arrivee_lng' => ['sometimes', 'numeric', 'between:-180,180'],
            'date_depart' => ['sometimes', 'date', 'after:now'],
            'prix_place' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $trajet->update($validated);

        return response()->json([
            'message' => 'Trajet mis à jour.',
            'data' => $trajet->fresh(),
        ]);
    }

    public function updateStatut(Request $request, Trajet $trajet): JsonResponse
    {
        if ($trajet->conducteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $validated = $request->validate([
            'statut' => ['required', 'in:planifie,en_cours,termine,annule'],
        ]);

        $transitions = [
            'planifie' => ['en_cours', 'annule'],
            'en_cours' => ['termine', 'annule'],
            'termine' => [],
            'annule' => [],
        ];

        $cible = $validated['statut'];
        if ($cible !== $trajet->statut && ! in_array($cible, $transitions[$trajet->statut] ?? [], true)) {
            return response()->json([
                'message' => "Transition impossible de {$trajet->statut} vers {$cible}.",
            ], 422);
        }

        $trajet->update(['statut' => $cible]);

        return response()->json([
            'message' => 'Statut du trajet mis à jour.',
            'data' => $trajet->fresh(),
        ]);
    }

    public function destroy(Request $request, Trajet $trajet): JsonResponse
    {
        if ($trajet->conducteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $trajet->update(['statut' => 'annule']);

        return response()->json([
            'message' => 'Trajet annulé.',
        ]);
    }
}
