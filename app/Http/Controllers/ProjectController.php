<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Models\Board;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Carbon\Carbon;
use App\Services\MailService;
use App\Http\Resources\ProjectResource;
use App\Models\ActivityLog;

class ProjectController extends Controller
{
    // 1. LIST PROJECTS
    public function index(Request $request)
    {
        $user = $request->user();

        $projects = Project::where('owner_id', $user->id)
            ->orWhereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                      ->where('project_user.status', 'active'); // Only show active projects
            })
            ->with(['owner', 'members', 'boards'])
            ->get();

        return ProjectResource::collection($projects);
    }

    // 2. CREATE PROJECT
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:200',
        ]);

        $project = DB::transaction(function () use ($request) {
            $user = $request->user();

            // Create Project
            $project = Project::create([
                'title' => $request->title,
                'description' => $request->description,
                'owner_id' => $user->id,
            ]);

            // --- UPDATE DITO: Ginawa nating 'owner' ang role ---
            $project->members()->attach($user->id, ['role' => 'owner', 'status' => 'active']);
            // --- NEW: RECORD LOG ---
            ActivityLog::record($user->id, 'Created Project', "Created a new project named '{$project->title}'");

            // Create Default Boards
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
            'message' => 'Project created successfully',
            'data' => new ProjectResource($project->load('boards'))
        ], 201);
    }

    // 3. SHOW PROJECT
    public function show(Request $request, $id)
    {
        $user = $request->user();
        
        $project = Project::with(['owner', 'members', 'boards.tasks' => function($query) {
            $query->orderBy('position', 'asc');
        }])->find($id);

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        // Authorization
        $member = $project->members()->where('user_id', $user->id)->first();
        $isMember = $member && $member->pivot->status === 'active';
        
        if ($project->owner_id !== $user->id && !$isMember) {
            return response()->json(['message' => 'Unauthorized access to project'], 403);
        }

        return new ProjectResource($project);
    }

    // 4. UPDATE PROJECT
    public function update(Request $request, $id)
    {
        $project = Project::find($id);

        if (!$project) return response()->json(['message' => 'Project not found'], 404);
        if ($project->owner_id !== $request->user()->id) return response()->json(['message' => 'Unauthorized'], 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:200',
        ]);

        // Kunin ang lumang title para sa history (Optional)
        $oldTitle = $project->title;

        $project->update($validated);

        // --- LOG ACTIVITY ---
        ActivityLog::record(
            $request->user()->id, 
            'Updated Project', 
            "Updated project details for '{$oldTitle}' (Now: {$project->title})"
        );

        return response()->json(['message' => 'Project updated', 'data' => new ProjectResource($project)]);
    }

    // 5. DELETE PROJECT
    public function destroy(Request $request, $id)
    {
        $project = Project::find($id);

        if (!$project) return response()->json(['message' => 'Project not found'], 404);
        if ($project->owner_id !== $request->user()->id) return response()->json(['message' => 'Unauthorized'], 403);
        
        $title = $project->title;
        $project->delete();

        // --- NEW: RECORD LOG ---
        ActivityLog::record($request->user()->id, 'Deleted Project', "Deleted the project '{$title}'");

        return response()->json(['message' => 'Project deleted successfully']);
    }

    // 6. INVITE MEMBER (With Pending Status & Email)
    public function invite(Request $request, $id)
    {
        $request->validate(['email' => 'required|email']);
        $project = Project::find($id);

        if (!$project) return response()->json(['message' => 'Project not found'], 404);
        if ($project->owner_id !== $request->user()->id) return response()->json(['message' => 'Only owner can invite'], 403);

        $userToInvite = User::where('email', $request->email)->first();
        if (!$userToInvite) return response()->json(['message' => 'User email not found'], 404);

        // Check Membership
        $existingMember = $project->members()->where('user_id', $userToInvite->id)->first();
        
        if ($existingMember) {
            if ($existingMember->pivot->status === 'active') {
                return response()->json(['message' => 'User is already an active member'], 409);
            }
        } else {
            // Attach as Pending
            $project->members()->attach($userToInvite->id, ['role' => 'member', 'status' => 'pending']);
        }

        // Generate Signed URL
        $joinLink = URL::temporarySignedRoute(
            'project.join',
            Carbon::now()->addDays(3),
            ['project_id' => $project->id, 'user_id' => $userToInvite->id]
        );

        // Send Email
        $mailService = new MailService();
        $emailBody = "
            <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                <h2 style='color: #FF6D1F;'>Invitation to Join '{$project->title}'</h2>
                <p>You have been invited to collaborate on this project.</p>
                <br>
                <a href='{$joinLink}' style='background-color: #FF6D1F; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold;'>Accept Invitation</a>
                <br><br>
                <p style='color: gray; font-size: 12px;'>This link expires in 3 days.</p>
            </div>
        ";

        $mailService->send($userToInvite->email, "Join Project: {$project->title}", $emailBody);

        return response()->json(['message' => 'Invitation sent! User must accept via email.']);
    }

    // 7. JOIN PROJECT (Accept Invite)
    public function join(Request $request, $project_id, $user_id)
    {
        if (!$request->hasValidSignature()) {
            return response()->json(['message' => 'Invalid or expired link'], 401);
        }

        $project = Project::find($project_id);
        
        // Set status to active
        $project->members()->updateExistingPivot($user_id, ['status' => 'active']);

        $frontendUrl = env('APP_FRONTEND_URL', 'http://localhost:5173');
        return redirect("{$frontendUrl}/projects/{$project_id}?joined=1");
    }

    // 8. REMOVE MEMBER
    public function removeMember(Request $request, $projectId, $userId)
    {
        $project = Project::find($projectId);

        if ($project->owner_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($project->owner_id == $userId) {
            return response()->json(['message' => 'Cannot remove the owner'], 400);
        }

        $project->members()->detach($userId);

        return response()->json(['message' => 'Member removed successfully']);
    }

    // 9. LEAVE PROJECT (Self-removal)
    public function leave(Request $request, $projectId)
    {
        $project = Project::find($projectId);

        if (!$project) {
            return response()->json(['message' => 'Project not found'], 404);
        }

        // Bawal umalis ang Owner (Dapat ilipat muna ownership o i-delete ang project)
        if ($project->owner_id === $request->user()->id) {
            return response()->json(['message' => 'Owner cannot leave the project. Delete it instead.'], 400);
        }

        // Detach the current user
        $project->members()->detach($request->user()->id);

        return response()->json(['message' => 'You have left the project.']);
    }
}