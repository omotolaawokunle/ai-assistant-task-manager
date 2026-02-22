<?php

namespace App\Services;

use App\Ai\Agents\TaskExtractionAgent;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use App\Support\MessageSanitizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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
        $sanitizedContent = MessageSanitizer::sanitize($userMessage->content);
        $context = "--- USER MESSAGE ---\n".$sanitizedContent."\n--- END USER MESSAGE ---\n\n";
        if ($openTasksJson !== null && $openTasksJson !== '') {
            $context .= "--- OPEN TASKS ---\n".$openTasksJson."\n--- END OPEN TASKS ---\n";
        }

        $response = (new TaskExtractionAgent)->prompt($context);

        $data = $this->extractResponseData($response);
        $items = $data['tasks'] ?? [];

        if (empty($items) && ! empty($data['action']) && ($data['action'] ?? '') !== 'none') {
            $items = [$data];
        }
        if (empty($items)) {
            return null;
        }

        $lastTask = null;
        foreach ($items as $data) {
            $data = $this->normalizeExtractionItem($data);
            if (($data['action'] ?? '') === 'none') {
                continue;
            }

            $processed = DB::transaction(function () use ($data, $user, $userMessage) {
                return $this->processOneExtraction($data, $user, $userMessage);
            });
            if ($processed !== null) {
                $lastTask = $processed;
            }
        }

        return $lastTask;
    }

    /**
     * Get extraction data from agent response (structured or plain JSON text).
     *
     * @return array{tasks?: array<int, mixed>, action?: string}
     */
    protected function extractResponseData(mixed $response): array
    {
        if (method_exists($response, 'toArray')) {
            $data = $response->toArray();
            if (isset($data['tasks']) || isset($data['action'])) {
                return $data;
            }
        }

        $text = method_exists($response, 'text') ? $response->text : (string) $response;
        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        return [];
    }

    /**
     * Normalize a single extraction item (ensure arrays, strings, and allowed status).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeExtractionItem(array $data): array
    {
        $tags = $data['tags'] ?? [];
        if (! is_array($tags)) {
            $tags = $tags !== null && $tags !== '' ? [(string) $tags] : [];
        }
        $status = $this->normalizeStatus($data['status'] ?? null);

        return array_merge($data, ['tags' => $tags, 'status' => $status]);
    }

    /**
     * Map AI-returned status to allowed DB values: pending, in_progress, done.
     */
    protected function normalizeStatus(mixed $status): string
    {
        $allowed = ['pending', 'in_progress', 'done'];
        $s = $status !== null && $status !== '' ? strtolower((string) $status) : 'pending';
        if (in_array($s, $allowed, true)) {
            return $s;
        }
        $map = [
            'todo' => 'pending',
            'not started' => 'pending',
            'not_started' => 'pending',
            'open' => 'pending',
            'in progress' => 'in_progress',
            'completed' => 'done',
            'finished' => 'done',
            'closed' => 'done',
        ];

        return $map[$s] ?? 'pending';
    }

    /**
     * Process a single task extraction (create, update, or complete).
     *
     * @param  array<string, mixed>  $data
     */
    protected function processOneExtraction(array $data, User $user, Message $userMessage): ?Task
    {
        $task = null;
        $previousStatus = 'pending';

        if (($data['action'] ?? '') === 'create') {
            $project = null;
            if (! empty($data['project'])) {
                $project = $this->taggingService->resolveProject($user, (string) $data['project']);
            }

            $parentTaskId = null;
            if (! empty($data['parent_task_id'])) {
                $parent = Task::where('user_id', $user->id)->find((int) $data['parent_task_id']);
                if ($parent !== null) {
                    $parentTaskId = $parent->id;
                }
            }

            $startsAt = $this->parseStartsAt($data['start_date'] ?? null);

            $task = Task::create([
                'user_id' => $user->id,
                'project_id' => $project?->id,
                'parent_task_id' => $parentTaskId,
                'title' => ! empty($data['task_title']) ? (string) $data['task_title'] : 'Untitled Task',
                'description' => clone_string_or_null($data['task_note'] ?? null),
                'status' => $data['status'] ?? 'pending',
                'starts_at' => $startsAt,
                'source_message_id' => $userMessage->id,
            ]);

            if (! empty($data['tags'])) {
                $this->taggingService->syncTags($user, $task, $data['tags']);
            }

            $previousStatus = 'pending';

        } elseif (in_array($data['action'] ?? '', ['update', 'complete'], true)) {
            if (! empty($data['matched_task_id'])) {
                $task = Task::where('user_id', $user->id)->find((int) $data['matched_task_id']);
            } elseif (! empty($data['task_title'])) {
                $task = Task::where('user_id', $user->id)
                    ->where('title', 'like', '%'.(string) $data['task_title'].'%')
                    ->orderBy('updated_at', 'desc')
                    ->first();
            }

            if ($task) {
                $previousStatus = $task->status;
                $newStatus = $data['action'] === 'complete' ? 'done' : ($data['status'] ?? $task->status);

                $task->status = $newStatus;
                if ($newStatus === 'done' && ! $task->completed_at) {
                    $task->completed_at = now();
                }
                if (! empty($data['task_note'])) {
                    $task->description = trim($task->description."\n".(string) $data['task_note']);
                }
                if (! empty($data['start_date'])) {
                    $task->starts_at = $this->parseStartsAt($data['start_date']);
                }
                $task->save();

                if (! empty($data['tags'])) {
                    $this->taggingService->syncTags($user, $task, $data['tags']);
                }
            }
        }

        if ($task) {
            $task->updates()->create([
                'message_id' => $userMessage->id,
                'previous_status' => $previousStatus,
                'new_status' => $task->status,
                'note' => isset($data['task_note']) ? clone_string_or_null($data['task_note']) : null,
                'root_cause' => isset($data['root_cause']) ? clone_string_or_null($data['root_cause']) : null,
                'resolution_summary' => isset($data['resolution_summary']) ? clone_string_or_null($data['resolution_summary']) : null,
            ]);

            $this->syncTaskToVectorStore($task);
        }

        return $task;
    }

    /**
     * Parse start_date from extraction (YYYY-MM-DD) or return today.
     */
    protected function parseStartsAt(mixed $startDate): Carbon
    {
        if ($startDate === null || $startDate === '') {
            return Carbon::today();
        }
        $date = Carbon::createFromFormat('Y-m-d', (string) $startDate);
        if ($date === false) {
            return Carbon::today();
        }

        return $date->copy()->startOfDay();
    }

    protected function syncTaskToVectorStore(Task $task)
    {
        $task->refresh();
        $textToEmbed = "Task ID: {$task->id}\nTitle: {$task->title}\nDescription: {$task->description}\nStatus: {$task->status}";

        try {
            $embeddings = Str::of($textToEmbed)->toEmbeddings();
            $task->updateQuietly([
                'embedding' => $embeddings,
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to generate embedding for task {$task->id}: ".$e->getMessage());
        }
    }
}

function clone_string_or_null($str)
{
    return $str ? (string) $str : null;
}
