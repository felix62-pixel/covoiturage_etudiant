<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\PositionTrajetMiseAJour;
use App\Http\Controllers\Controller;
use App\Models\PositionTrajet;
use App\Models\Trajet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function store(Request $request, Trajet $trajet): JsonResponse
    {
        if ($trajet->conducteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Seul le conducteur peut publier sa position.'], 403);
        }

        if ($trajet->statut !== 'en_cours') {
            return response()->json([
                'message' => 'Le suivi GPS n’est actif que lorsque le trajet est en_cours.',
            ], 422);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $position = PositionTrajet::create([
            'trajet_id' => $trajet->id,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'created_at' => now(),
        ]);

        broadcast(new PositionTrajetMiseAJour($position));

        return response()->json([
            'message' => 'Position diffusée.',
            'data' => $position,
        ], 201);
    }

    public function index(Trajet $trajet): JsonResponse
    {
        $positions = $trajet->positions()
            ->orderBy('created_at')
            ->limit(100)
            ->get();

        return response()->json(['data' => $positions]);
    }
}
