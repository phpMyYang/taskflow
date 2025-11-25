<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            // I-check kung may pivot data at isama ito
            'pivot' => $this->when($this->pivot, function () {
                return [
                    'role' => $this->pivot->role,
                    'status' => $this->pivot->status,
                ];
            }),
        ];
    }
}