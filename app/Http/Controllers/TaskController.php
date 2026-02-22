<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        return response()->json(
            Task::where('user_id', $request->user()->id)
                ->with(['project', 'tags'])
                ->orderBy('created_at', 'desc')
                ->get()
        );
    }

    public function store(Request $request)
    {
        // Tasks are created via chat for MVP.
        abort(403);
    }

    public function show(Task $task)
    {
        $this->authorize('view', $task);
        return response()->json($task->load(['project', 'tags', 'updates']));
    }

    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        
        $validated = $request->validate([
            'title' => 'sometimes|string',
            'description' => 'nullable|string',
            'status' => 'sometimes|in:pending,in_progress,done'
        ]);
        
        $previousStatus = $task->status;
        $task->update($validated);
        
        if (isset($validated['status']) && $validated['status'] !== $previousStatus) {
            $task->updates()->create([
                'message_id' => null,
                'previous_status' => $previousStatus,
                'new_status' => $validated['status'],
                'note' => 'Manual status update via UI',
            ]);
            
            if ($validated['status'] === 'done' && !$task->completed_at) {
                $task->update(['completed_at' => now()]);
            } else if ($validated['status'] !== 'done' && $task->completed_at) {
                $task->update(['completed_at' => null]);
            }
        }
        
        return response()->json($task->fresh(['project', 'tags', 'updates']));
    }

    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);
        $task->delete();
        return response()->json(null, 204);
    }
}
