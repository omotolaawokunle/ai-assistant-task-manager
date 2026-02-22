<?php

namespace App\Services;

use App\Ai\Agents\ReportAgent;
use App\Jobs\GenerateReportJob;
use App\Models\Report;
use App\Models\Task;
use App\Models\User;

class ReportService
{
    /**
     * Request a report generation (dispatches job).
     */
    public function requestReport(User $user, string $type, \Carbon\Carbon $startDate, \Carbon\Carbon $endDate, ?int $taskId = null): Report
    {
        $report = Report::create([
            'user_id' => $user->id,
            'type' => $type,
            'period_start' => $startDate,
            'period_end' => $endDate,
            'task_id' => $taskId,
            'content' => null, // Pending
        ]);

        GenerateReportJob::dispatch($report);

        return $report;
    }

    /**
     * Generates the report synchronously (called by Job or command).
     */
    public function generateReport(Report $report): void
    {
        $tasksQuery = Task::with(['project', 'tags', 'updates'])
            ->where('user_id', $report->user_id)
            ->where(function ($q) use ($report) {
                // Find tasks created or completed in period, or with updates in period
                $q->whereBetween('created_at', [$report->period_start, $report->period_end])
                    ->orWhereBetween('completed_at', [$report->period_start, $report->period_end])
                    ->orWhereHas('updates', function ($qu) use ($report) {
                        $qu->whereBetween('created_at', [$report->period_start, $report->period_end]);
                    });
            });

        if ($report->task_id) {
            $tasksQuery->where('id', $report->task_id);
        }

        $tasks = $tasksQuery->get();

        if ($tasks->isEmpty()) {
            $report->update([
                'content' => 'No tasks or activity found for this period.',
                'generated_at' => now(),
            ]);

            return;
        }

        $payload = "Period: {$report->period_start->toDateString()} to {$report->period_end->toDateString()}\n\n";

        foreach ($tasks as $task) {
            $projectName = $task->project ? $task->project->name : 'No Project';
            $tagNameString = $task->tags->pluck('name')->implode(', ');
            $tagsInfo = $tagNameString ? " [Tags: {$tagNameString}]" : '';

            $payload .= "- **{$task->title}** (Status: {$task->status}) - Project: {$projectName}{$tagsInfo}\n";
            if ($task->description) {
                $payload .= "  Description: {$task->description}\n";
            }
            $payload .= "  Updates (chronological):\n";
            foreach ($task->updates->sortBy('created_at') as $update) {
                $payload .= "    - {$update->created_at->toIso8601String()}: {$update->previous_status} → {$update->new_status}";
                if ($update->note) {
                    $payload .= " | Note: {$update->note}";
                }
                if ($update->root_cause) {
                    $payload .= " | Root cause: {$update->root_cause}";
                }
                if ($update->resolution_summary) {
                    $payload .= " | Resolution: {$update->resolution_summary}";
                }
                $payload .= "\n";
            }
        }

        $agent = new ReportAgent($report->type);
        $response = $agent->prompt("Generate a report using this data:\n".$payload);

        $report->update([
            'content' => $response->text(),
            'generated_at' => now(),
        ]);
    }
}
