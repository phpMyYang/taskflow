<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Project;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Add this logic for Project Channel
Broadcast::channel('project.{projectId}', function ($user, $projectId) {
    // Check kung ang user ay member ng project
    $project = Project::find($projectId);
    
    if (!$project) return false;

    return $project->owner_id === $user->id || 
           $project->members()->where('user_id', $user->id)->exists();
});