<?php

namespace App\Events;

use App\Models\PositionTrajet;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PositionTrajetMiseAJour implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public PositionTrajet $position) {}

    public function broadcastOn(): Channel
    {
        return new Channel("trajet.{$this->position->trajet_id}");
    }

    public function broadcastAs(): string
    {
        return 'position.mise-a-jour';
    }

    public function broadcastWith(): array
    {
        return [
            'trajet_id' => $this->position->trajet_id,
            'latitude' => (string) $this->position->latitude,
            'longitude' => (string) $this->position->longitude,
            'created_at' => $this->position->created_at?->toIso8601String(),
        ];
    }
}
