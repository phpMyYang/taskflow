<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'position' => $this->position,
            'board_id' => $this->board_id,
            'due_date' => $this->due_date,
            'completed_at' => $this->completed_at, 
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}