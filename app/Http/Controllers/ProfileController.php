<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Models\ActivityLog;

class ProfileController extends Controller
{
    // 1. UPDATE PROFILE (Name, Email, Avatar)
    public function update(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        // Handle Avatar Upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $data['avatar'] = $path;
        }

        $user->update($data);

        // --- LOG ACTIVITY ---
        ActivityLog::record(
            $user->id, 
            'Updated Profile', 
            "User updated their profile information"
        );

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user->fresh(), // Use fresh() to reload the model with new avatar_url
        ]);
    }

    // 2. CHANGE PASSWORD
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password does not match'], 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        // --- LOG ACTIVITY ---
        ActivityLog::record(
            $user->id, 
            'Security Update', 
            "User changed their password"
        );

        return response()->json(['message' => 'Password changed successfully']);
    }

    // 3. GET ANALYTICS (Fixed: Include Member Projects & Ensure Data)
    public function stats(Request $request)
    {
        $user = $request->user();
        $year = $request->input('year', date('Y')); 

        // 1. GET ALL PROJECT IDs (Owner OR Member)
        // Kunin muna natin lahat ng ID ng project na kasali ka
        $projectIds = Project::where('owner_id', $user->id)
            ->orWhereHas('members', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->pluck('id'); // Kukunin lang natin ay listahan ng IDs: [1, 2, 5...]

        // A. PROJECT ACTIVITY (Bar Chart)
        // Binibilang ang projects na ginawa (created_at) base sa taon
        $projectStats = collect(range(1, 12))->map(function ($month) use ($projectIds, $year) {
            $count = Project::whereIn('id', $projectIds) // Gamitin ang listahan kanina
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->count();
                
            return [
                'name' => date("M", mktime(0, 0, 0, $month, 1)), // Jan, Feb...
                'Projects' => $count
            ];
        });

        // B. TASK DISTRIBUTION (Pie Chart)
        // Binibilang ang tasks sa LOOB ng mga projects na kasali ka
        $taskStats = Task::whereIn('board_id', function($query) use ($projectIds) {
                $query->select('id')
                      ->from('boards')
                      ->whereIn('project_id', $projectIds);
            })
            ->join('boards', 'tasks.board_id', '=', 'boards.id')
            ->selectRaw('boards.name as name, count(*) as value') // Format na gusto ng Recharts
            ->groupBy('boards.name')
            ->get();

        // Debugging: Kung empty, maglagay ng dummy data (Optional, tanggalin sa production)
        // if ($taskStats->isEmpty()) {
        //    $taskStats = [
        //        ['name' => 'To Do', 'value' => 0],
        //        ['name' => 'In Progress', 'value' => 0],
        //        ['name' => 'Done', 'value' => 0]
        //    ];
        // }

        return response()->json([
            'project_activity' => $projectStats,
            'task_distribution' => $taskStats
        ]);
    }

    // 4. DELETE ACCOUNT
    public function destroy(Request $request)
    {
        $user = $request->user();
        
        // Validate Password confirmation for security
        $request->validate(['password' => 'required']);
        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Incorrect password'], 422);
        }

        // Delete Logic (Laravel Cascade will handle related data if migrations are set correctly)
        $user->delete();

        return response()->json(['message' => 'Account deleted successfully']);
    }
}