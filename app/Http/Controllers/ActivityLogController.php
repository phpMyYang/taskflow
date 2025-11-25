<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActivityLog;
use App\Http\Resources\UserResource;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        // 1. Kunin ang current logged-in user
        $user = $request->user();

        // 2. Kunin lang ang logs na pag-aari ng user na ito
        $logs = ActivityLog::where('user_id', $user->id) // <--- ITO ANG FILTER
            ->with('user') // Isama pa rin ang user info (optional kung display purpose)
            ->latest()     // Pinakabago sa taas
            ->take(100)    // Limitahan sa 100 para hindi bumigat (optional)
            ->get();

        return response()->json([
            'data' => $logs->map(function ($log) {
                return [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'created_at' => $log->created_at->format('M d, Y h:i A'),
                    'user' => new UserResource($log->user),
                ];
            })
        ]);
    }
}