<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Vehicule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehiculeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $vehicules = $request->user()
            ->vehicules()
            ->latest()
            ->get();

        return response()->json([
            'data' => $vehicules,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'marque' => ['required', 'string', 'max:80'],
            'modele' => ['required', 'string', 'max:80'],
            'couleur' => ['required', 'string', 'max:40'],
            'immatriculation' => ['required', 'string', 'max:30', 'unique:vehicules,immatriculation'],
            'nb_places_max' => ['required', 'integer', 'min:1', 'max:9'],
        ]);

        $user = $request->user();

        $vehicule = $user->vehicules()->create($validated);

        if ($user->role === 'etudiant') {
            $user->update(['role' => 'conducteur']);
        }

        return response()->json([
            'message' => 'Véhicule enregistré.',
            'data' => $vehicule,
        ], 201);
    }

    public function destroy(Request $request, Vehicule $vehicule): JsonResponse
    {
        if ($vehicule->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Action non autorisée.',
            ], 403);
        }

        if ($vehicule->trajets()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un véhicule associé à un trajet.',
            ], 409);
        }

        $vehicule->delete();

        return response()->json([
            'message' => 'Véhicule supprimé.',
        ]);
    }
}
