<?php

namespace App\Services;

use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Ai\Agents\TaskExtractionAgent;

class TaskExtractionService
{
    protected TaggingService $taggingService;

    public function __construct(TaggingService $taggingService)
    {
        $this->taggingService = $taggingService;
    }

    /**
     * Extract intent and process task action.
     */
    public function extractAndProcess(User $user, Message $userMessage, ?string $openTasksJson = null)
    {
        $context = "User message: \"{$userMessage->content}\"\n\n";
        if ($openTasksJson) {
            $context .= "Open tasks JSON: {$openTasksJson}\n";
        }

        $response = (new TaskExtractionAgent)->prompt($context);

        $data = $response->toArray();
        if ($data['action'] === 'none') {
            return null;
        }

        return DB::transaction(function () use ($data, $user, $userMessage) {
            $task = null;
            $previousStatus = 'pending';

            if ($data['action'] === 'create') {
                $project = null;
                if (!empty($data['project'])) {
                    $project = $this->taggingService->resolveProject($user, $data['project']);
                }

                $task = Task::create([
                    'user_id' => $user->id,
                    'project_id' => $project?->id,
                    'title' => $data['task_title'] ?? 'Untitled Task',
                    'description' => clone_string_or_null($data['task_note'] ?? null),
                    'status' => $data['status'] ?? 'pending',
                    'source_message_id' => $userMessage->id,
                ]);
                
                if (!empty($data['tags'])) {
                    $this->taggingService->syncTags($user, $task, $data['tags']);
                }

                $previousStatus = 'pending';

            } elseif (in_array($data['action'], ['update', 'complete'])) {
                if (!empty($data['matched_task_id'])) {
                    $task = Task::where('user_id', $user->id)->find($data['matched_task_id']);
                } else if (!empty($data['task_title'])) {
                    // Fallback fuzzy match
                    $task = Task::where('user_id', $user->id)
                                ->where('title', 'like', '%' . $data['task_title'] . '%')
                                ->orderBy('updated_at', 'desc')
                                ->first();
                }

                if ($task) {
                    $previousStatus = $task->status;
                    $newStatus = $data['action'] === 'complete' ? 'done' : ($data['status'] ?? $task->status);
                    
                    $task->status = $newStatus;
                    if ($newStatus === 'done' && !$task->completed_at) {
                        $task->completed_at = now();
                    }
                    if (!empty($data['task_note'])) {
                        // Append note
                        $task->description = trim($task->description . "\n" . $data['task_note']);
                    }
                    $task->save();
                    
                    if (!empty($data['tags'])) {
                        $this->taggingService->syncTags($user, $task, $data['tags']);
                    }
                }
            }

            if ($task) {
                // Record update history
                $task->updates()->create([
                    'message_id' => $userMessage->id,
                    'previous_status' => $previousStatus,
                    'new_status' => $task->status,
                    'note' => $data['task_note'] ?? null,
                ]);
                
                // Embed task for vector store search if updated
                $this->syncTaskToVectorStore($task);
            }

            return $task;
        });
    }
    
    protected function syncTaskToVectorStore(Task $task)
    {
        $task->refresh();
        $textToEmbed = "Task ID: {$task->id}\nTitle: {$task->title}\nDescription: {$task->description}\nStatus: {$task->status}";
        
        try {
            $embeddings = Str::of($textToEmbed)->toEmbeddings();
            $task->updateQuietly([
                'embedding' => $embeddings
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to generate embedding for task {$task->id}: " . $e->getMessage());
        }
    }
}

function clone_string_or_null($str) {
    return $str ? (string) $str : null;
}
