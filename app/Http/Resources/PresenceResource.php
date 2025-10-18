<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PresenceResource extends JsonResource
{

    public function __construct($resource, private ?string $label = null)
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'date'        => optional($this->date)->toDateString() ?? (string) $this->date,
            'status'      => $this->status_code,
            'label'       => $this->label, // Check-in/Check-out (opsional)
            'check_in_at' => optional($this->check_in_at)->toDateTimeString(),
            'check_out_at' => optional($this->check_out_at)->toDateTimeString(),

            'in_location' => $this->whenLoaded('inLocation', fn() => [
                'id' => $this->inLocation->id,
                'name' => $this->inLocation->name,
            ]),
            'out_location' => $this->whenLoaded('outLocation', fn() => [
                'id' => $this->outLocation->id,
                'name' => $this->outLocation->name,
            ]),

            'photos' => [
                'in'  => $this->check_in_photo
                    ? asset('storage/' . ltrim($this->check_in_photo, '/'))
                    : null,
                'out' => $this->check_out_photo
                    ? asset('storage/' . ltrim($this->check_out_photo, '/'))
                    : null,
            ],
        ];
    }
}
