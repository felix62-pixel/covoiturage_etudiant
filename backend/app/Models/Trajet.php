<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trajet extends Model
{
    use HasFactory;

    protected $fillable = [
        'conducteur_id',
        'vehicule_id',
        'depart_label',
        'depart_lat',
        'depart_lng',
        'arrivee_label',
        'arrivee_lat',
        'arrivee_lng',
        'date_depart',
        'places_totales',
        'places_disponibles',
        'prix_place',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'depart_lat' => 'decimal:7',
            'depart_lng' => 'decimal:7',
            'arrivee_lat' => 'decimal:7',
            'arrivee_lng' => 'decimal:7',
            'date_depart' => 'datetime',
            'places_totales' => 'integer',
            'places_disponibles' => 'integer',
            'prix_place' => 'decimal:2',
        ];
    }

    public function conducteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conducteur_id');
    }

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(PositionTrajet::class);
    }

    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class);
    }
}
