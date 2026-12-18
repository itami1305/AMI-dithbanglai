<?php

namespace App\Http\Resources\App;

use App\Models\SessionBooking;
use App\Models\TrainingSession;
use App\Models\TrainingVehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TrainingSession */
class SessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'has_distance' => $this->type->hasDistance(),
            'content' => $this->content,
            'location' => $this->location,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'hours' => $this->hours(),
            'state' => $this->state(),
            'capacity' => $this->capacity,
            'cancel_hours' => $this->cancel_hours,
            'seats_left' => $this->whenCounted('holdingBookings', fn (int $count): int => max(0, $this->capacity - $count)),
            'teacher' => $this->whenLoaded('teacher', fn (): array => [
                'id' => $this->teacher->id,
                'name' => $this->teacher->name,
                'phone' => $this->teacher->phone,
                'vehicle_plate' => $this->vehicle?->plate ?? $this->teacher->vehicle_plate,
                'vehicle_type' => $this->vehicle ? TrainingVehicle::TRANSMISSIONS[$this->vehicle->transmission] : $this->teacher->vehicle_type,
                'rating' => $this->teacher->getAttribute('rating'),
            ]),
            'bookings' => $this->whenLoaded('bookings', fn () => $this->bookings->map(
                fn (SessionBooking $booking): TeacherBookingResource => new TeacherBookingResource($booking, $this->starts_at->isPast()),
            )),
        ];
    }
}
