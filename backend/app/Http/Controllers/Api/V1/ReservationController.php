<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Trajet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $reservations = Reservation::query()
            ->with([
                'trajet.conducteur:id,name,telephone,avatar',
                'trajet.vehicule:id,marque,modele,couleur,immatriculation',
                'passager:id,name,telephone,avatar',
            ])
            ->where(function ($q) use ($user) {
                $q->where('passager_id', $user->id)
                    ->orWhereHas('trajet', fn ($t) => $t->where('conducteur_id', $user->id));
            })
            ->latest()
            ->paginate(15);

        return response()->json($reservations);
    }

    public function store(Request $request, Trajet $trajet): JsonResponse
    {
        $validated = $request->validate([
            'nb_places' => ['required', 'integer', 'min:1', 'max:6'],
        ]);

        $passager = $request->user();

        if ($trajet->conducteur_id === $passager->id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas réserver votre propre trajet.',
            ], 422);
        }

        try {
            $reservation = DB::transaction(function () use ($trajet, $passager, $validated) {
                $trajetVerrouille = Trajet::query()
                    ->whereKey($trajet->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($trajetVerrouille->statut !== 'planifie') {
                    return ['error' => ['message' => 'Ce trajet n’accepte plus de réservations.', 'status' => 422]];
                }

                $dejaReserve = Reservation::query()
                    ->where('trajet_id', $trajetVerrouille->id)
                    ->where('passager_id', $passager->id)
                    ->where('statut', '!=', 'annulee')
                    ->exists();

                if ($dejaReserve) {
                    return ['error' => ['message' => 'Vous avez déjà une réservation active sur ce trajet.', 'status' => 409]];
                }

                if ($trajetVerrouille->places_disponibles < $validated['nb_places']) {
                    return ['error' => ['message' => 'Places disponibles insuffisantes.', 'status' => 422]];
                }

                $reservation = Reservation::create([
                    'trajet_id' => $trajetVerrouille->id,
                    'passager_id' => $passager->id,
                    'nb_places' => $validated['nb_places'],
                    'statut' => 'en_attente',
                ]);

                $trajetVerrouille->decrement('places_disponibles', $validated['nb_places']);

                return ['reservation' => $reservation];
            });
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Impossible de finaliser la réservation.',
            ], 500);
        }

        if (isset($reservation['error'])) {
            return response()->json([
                'message' => $reservation['error']['message'],
            ], $reservation['error']['status']);
        }

        $model = $reservation['reservation']->load([
            'trajet:id,depart_label,arrivee_label,date_depart,places_disponibles,statut',
            'passager:id,name,telephone',
        ]);

        return response()->json([
            'message' => 'Réservation enregistrée.',
            'data' => $model,
        ], 201);
    }

    public function updateStatut(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'statut' => ['required', 'in:confirmee,refusee,annulee'],
        ]);

        $user = $request->user();
        $nouveauStatut = $validated['statut'];

        $result = DB::transaction(function () use ($reservation, $user, $nouveauStatut) {
            $resa = Reservation::query()
                ->with('trajet')
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $trajet = Trajet::query()
                ->whereKey($resa->trajet_id)
                ->lockForUpdate()
                ->firstOrFail();

            $estConducteur = $trajet->conducteur_id === $user->id;
            $estPassager = $resa->passager_id === $user->id;

            if ($nouveauStatut === 'annulee' && ! $estPassager && ! $estConducteur) {
                return ['error' => ['message' => 'Action non autorisée.', 'status' => 403]];
            }

            if (in_array($nouveauStatut, ['confirmee', 'refusee'], true) && ! $estConducteur) {
                return ['error' => ['message' => 'Seul le conducteur peut valider ou refuser.', 'status' => 403]];
            }

            if (in_array($resa->statut, ['annulee', 'refusee'], true)) {
                return ['error' => ['message' => 'Cette réservation est déjà clôturée.', 'status' => 422]];
            }

            if (in_array($nouveauStatut, ['annulee', 'refusee'], true)) {
                $trajet->increment('places_disponibles', $resa->nb_places);
            }

            $resa->update(['statut' => $nouveauStatut]);

            return ['reservation' => $resa->fresh()];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error']['message'],
            ], $result['error']['status']);
        }

        return response()->json([
            'message' => 'Statut de réservation mis à jour.',
            'data' => $result['reservation'],
        ]);
    }
}
