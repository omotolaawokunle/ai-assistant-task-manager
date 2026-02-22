<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $period = $request->input('period', 'week'); // week, month, all
        
        $query = Task::where('user_id', $user->id);
        
        if ($period === 'week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($period === 'month') {
            $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        }
        
        $tasks = $query->with(['project', 'tags'])->orderBy('created_at', 'desc')->get();
        
        $stats = [
            'total' => $tasks->count(),
            'completed' => $tasks->where('status', 'done')->count(),
            'pending' => $tasks->whereIn('status', ['pending', 'in_progress'])->count(),
        ];

        return Inertia::render('Dashboard', [
            'tasks' => $tasks,
            'stats' => $stats,
            'period' => $period
        ]);
    }
}
