<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Board;
use App\Models\ActivityLog;
use App\Events\TaskMoved; // Siguraduhing naka-import ito kung gamit mo sa move

class TaskController extends Controller
{
    // 1. CREATE TASK (Added description & due_date)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
            'board_id' => 'required|exists:boards,id',
        ]);

        // Auto-position to bottom
        $maxPosition = Task::where('board_id', $request->board_id)->max('position');
        $newPosition = $maxPosition !== null ? $maxPosition + 1 : 0;

        $task = Task::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'board_id' => $validated['board_id'],
            'position' => $newPosition,
        ]);

        return response()->json(['message' => 'Task created successfully', 'data' => $task], 201);
    }

    // 2. UPDATE TASK (Edit Feature)
    public function update(Request $request, $id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['message' => 'Task not found'], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
        ]);

        $task->update($validated);

        // --- LOG ACTIVITY ---
        ActivityLog::record(
            $request->user()->id, 
            'Updated Task', 
            "Updated details for task '{$task->title}'"
        );

        return response()->json(['message' => 'Task updated successfully', 'data' => $task]);
    }

    // 3. DELETE TASK (Delete Feature)
    public function destroy($id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['message' => 'Task not found'], 404);
        }

        $task->delete(); // Soft delete (kung naka-setup) or permanent delete

        return response()->json(['message' => 'Task deleted successfully']);
    }

// 4. MOVE TASK (With Completed_At Logic)
    public function move(Request $request, $id)
    {
        $request->validate([
            'board_id' => 'required|exists:boards,id',
            'position' => 'required|numeric',
        ]);

        $task = Task::find($id);
        if (!$task) return response()->json(['message' => 'Task not found'], 404);

        // Kunin ang details ng Board na pupuntahan para malaman kung "Done" ba ito
        $destinationBoard = Board::find($request->board_id);
        
        // Check kung ang pangalan ng board ay may salitang "Done" (Case insensitive)
        // Halimbawa: "Done", "done", "Tasks Done"
        $isDoneColumn = str_contains(strtolower($destinationBoard->name), 'done');

        DB::transaction(function () use ($request, $task, $isDoneColumn) {
            // A. I-adjust ang position ng ibang tasks sa pupuntahang board
            Task::where('board_id', $request->board_id)
                ->where('position', '>=', $request->position)
                ->where('id', '!=', $task->id)
                ->increment('position');

            // B. I-update ang Task (Location, Position, at Completed Date)
            $task->update([
                'board_id' => $request->board_id,
                'position' => $request->position,
                // Logic: Kung Done column, lagyan ng 'now()', kung hindi, gawing null
                'completed_at' => $isDoneColumn ? now() : null, 
            ]);
        });

        // --- LOG ACTIVITY ---
        ActivityLog::record(
            $request->user()->id, 
            'Moved Task', 
            "Moved task '{$task->title}' to '{$destinationBoard->name}' column"
        );

        return response()->json(['message' => 'Task moved successfully']);
    }
}