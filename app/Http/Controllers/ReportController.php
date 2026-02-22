<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        return response()->json(
            Report::where('user_id', $request->user()->id)->orderBy('created_at', 'desc')->get()
        );
    }

    public function show(Report $report)
    {
        $this->authorize('view', $report);

        return response()->json($report);
    }

    public function store(Request $request, ReportService $reportService)
    {
        $validated = $request->validate([
            'type' => 'required|in:weekly,monthly,task',
            'task_id' => 'nullable|exists:tasks,id',
        ]);

        $user = $request->user();
        if (! empty($validated['task_id'])) {
            $task = \App\Models\Task::where('user_id', $user->id)->find($validated['task_id']);
            if ($task === null) {
                abort(403, 'Task does not belong to you.');
            }
        }

        if ($validated['type'] === 'weekly') {
            $start = now()->startOfWeek();
            $end = now()->endOfWeek();
        } elseif ($validated['type'] === 'monthly') {
            $start = now()->startOfMonth();
            $end = now()->endOfMonth();
        } else {
            // Task specific
            $start = now()->subYears(10); // arbitrary large window
            $end = now();
        }

        $report = $reportService->requestReport(
            $user,
            $validated['type'],
            $start,
            $end,
            $validated['task_id'] ?? null
        );

        return response()->json($report, 201);
    }
}
