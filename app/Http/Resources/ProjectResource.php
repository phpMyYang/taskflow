<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'owner' => new UserResource($this->whenLoaded('owner')), // Single User
            'members' => UserResource::collection($this->whenLoaded('members')), // Many Users
            'boards' => BoardResource::collection($this->whenLoaded('boards')), // Nested Boards -> Tasks
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}