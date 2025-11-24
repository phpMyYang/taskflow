<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Board;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Events\TaskMoved;

class TaskController extends Controller
{
    // 1. CREATE TASK (Gagawa ng card sa loob ng board)
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'board_id' => 'required|exists:boards,id', // Siguraduhing valid ang board UUID
        ]);

        // Automatic Position: Ilagay sa dulo ng listahan (Max Position + 1)
        // Kinukuha natin ang pinakamataas na position number sa board na ito
        $maxPosition = Task::where('board_id', $request->board_id)->max('position');
        $newPosition = $maxPosition ? $maxPosition + 1 : 0;

        $task = Task::create([
            'title' => $request->title,
            'description' => $request->description,
            'board_id' => $request->board_id,
            'position' => $newPosition, // Auto-calculated position
        ]);

        return response()->json([
            'message' => 'Task created successfully',
            'data' => $task
        ], 201);
    }

    // 2. MOVE TASK (Drag-and-Drop Logic)
    // Ito ang tatawagin kapag binitawan (drop) ng user ang card sa bagong pwesto
    public function move(Request $request, $id)
    {
        $request->validate([
            'board_id' => 'required|exists:boards,id',
            'position' => 'required|numeric',
        ]);

        $task = Task::find($id);

        if (!$task) {
            return response()->json(['message' => 'Task not found'], 404);
        }

        // Transaction logic (same as Phase 4)
        DB::transaction(function () use ($request, $task) {
            Task::where('board_id', $request->board_id)
                ->where('position', '>=', $request->position)
                ->where('id', '!=', $task->id)
                ->increment('position');

            $task->update([
                'board_id' => $request->board_id,
                'position' => $request->position,
            ]);
        });

        // FIRE THE EVENT! (Ito ang bago)
        // Isisigaw nito sa 'log' na may gumalaw na task
        TaskMoved::dispatch($task);

        return response()->json(['message' => 'Task moved successfully']);
    }

    // 3. DELETE TASK (Soft Delete)
    public function destroy($id)
    {
        $task = Task::find($id);
        if (!$task) {
            return response()->json(['message' => 'Task not found'], 404);
        }
        
        $task->delete(); // Soft delete dahil sa setup natin sa Phase 1
        
        return response()->json(['message' => 'Task deleted successfully']);
    }
}