<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BoardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // Nested Data: Ipakita lang ang tasks kapag available
            'tasks' => TaskResource::collection($this->whenLoaded('tasks')),
        ];
    }
}