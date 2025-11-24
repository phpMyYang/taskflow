<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Models\Board;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ProjectResource;

class ProjectController extends Controller
{
    // 1. LIST PROJECTS (Updated with Resource)
    public function index(Request $request)
    {
        $user = $request->user();

        $projects = Project::where('owner_id', $user->id)
            ->orWhereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with(['owner', 'members']) 
            ->get();

        // Wrap the result in ProjectResource collection
        return ProjectResource::collection($projects);
    }

    // 2. CREATE PROJECT (Gagawa ng Project + Default Boards)
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        // Gamit tayo ng DB Transaction para siguradong sabay ma-save lahat
        $project = DB::transaction(function () use ($request) {
            $user = $request->user();

            // A. Create the Project
            $project = Project::create([
                'title' => $request->title,
                'description' => $request->description,
                'owner_id' => $user->id, // Set Owner 
            ]);

            // B. Attach Owner to Pivot Table as 'Admin'
            $project->members()->attach($user->id, ['role' => 'admin']);

            // C. Create Default Boards (Automatic setup)
            $defaultBoards = ['To Do', 'In Progress', 'Done'];
            foreach ($defaultBoards as $boardName) {
                Board::create([
                    'name' => $boardName,
                    'project_id' => $project->id,
                ]);
            }

            return $project;
        });

        return response()->json([
            'message' => 'Project created successfully with default boards',
            'data' => $project->load('boards')
        ], 201);
    }

// 3. SHOW PROJECT (Updated with Resource)
    public function show(Request $request, $id)
    {
        $user = $request->user();
        
        // Load standard relationships + Tasks sorted by position
        $project = Project::with(['owner', 'members', 'boards.tasks' => function($query) {
            $query->orderBy('position', 'asc'); // Siguraduhing sunod-sunod ang tasks
        }])->find($id);

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        $isMember = $project->members()->where('user_id', $user->id)->exists();
        
        if ($project->owner_id !== $user->id && !$isMember) {
            return response()->json(['message' => 'Unauthorized access to project'], 403);
        }

        // Wrap single result in ProjectResource
        return new ProjectResource($project);
    }

    // 4. INVITE MEMBER (Team Invitation System)
    public function invite(Request $request, $id)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $project = Project::find($id);

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        // Only Owner can invite (simplification)
        if ($project->owner_id !== $request->user()->id) {
            return response()->json(['message' => 'Only the owner can invite members'], 403);
        }

        // Find User by Email 
        $userToInvite = User::where('email', $request->email)->first();

        if (!$userToInvite) {
            return response()->json(['message' => 'User email not found'], 404);
        }

        // Check if already a member
        if ($project->members()->where('user_id', $userToInvite->id)->exists()) {
            return response()->json(['message' => 'User is already a member'], 409);
        }

        // Attach to Pivot Table 
        $project->members()->attach($userToInvite->id, ['role' => 'member']);

        return response()->json(['message' => 'Member invited successfully']);
    }
}