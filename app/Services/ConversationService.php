<?php

namespace App\Services;

use App\Ai\Agents\TaskAssistantAgent;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use App\Support\MessageSanitizer;
use Illuminate\Support\Str;

class ConversationService
{
    /**
     * Get or create active conversation, retrieve context from pgvector, and stream response.
     */
    public function handleMessage(User $user, ?Conversation $conversation, string $userMessageText)
    {
        $userMessageText = MessageSanitizer::sanitize($userMessageText);

        if (! $conversation) {
            $conversation = Conversation::create([
                'user_id' => $user->id,
                'started_at' => now(),
            ]);
        }

        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $userMessageText,
        ]);

        $relevantTasksText = $this->buildTasksContextForAgent($user, $userMessageText);

        $agent = new TaskAssistantAgent($user, $relevantTasksText);

        $callback = function ($response) use ($user, $userMessage, $conversation) {
            // Update agent conversation ID if it was newly created
            if (! $conversation->agent_conversation_id && isset($response->conversationId)) {
                $conversation->update(['agent_conversation_id' => $response->conversationId]);
            }

            $fullResponseText = $response->text;

            $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $fullResponseText,
            ]);

            $openTasks = $this->buildOpenTasksForExtraction($user);
            app(TaskExtractionService::class)->extractAndProcess($user, $userMessage, $openTasks);
        };

        if ($conversation->agent_conversation_id) {
            $stream = $agent->continue($conversation->agent_conversation_id, as: $user)
                ->stream($userMessageText)
                ->then($callback);
        } else {
            $stream = $agent->forUser($user)
                ->stream($userMessageText)
                ->then($callback);
        }

        return [
            'conversation' => $conversation,
            'userMessage' => $userMessage,
            'stream' => $stream,
        ];
    }

    /**
     * Build open tasks JSON for extraction: include project name so the agent can disambiguate tasks by project.
     */
    protected function buildOpenTasksForExtraction(User $user): string
    {
        $tasks = $user->tasks()
            ->with('project')
            ->where('status', '!=', 'done')
            ->get();

        $payload = $tasks->map(fn (Task $t) => [
            'id' => $t->id,
            'title' => $t->title,
            'project' => $t->project?->name,
            'project_id' => $t->project_id,
            'status' => $t->status,
        ])->values()->all();

        return json_encode($payload);
    }

    /**
     * Build task context for the agent: full list if user asks to list tasks/subtasks, else RAG.
     */
    protected function buildTasksContextForAgent(User $user, string $query): string
    {
        $queryLower = mb_strtolower($query);
        $listTasksPattern = '/\b(list|show|get|what(\'s|\s+are)\s+(my|all)\s+)?(my\s+)?tasks?\b|\bwhat(\'s|\s+is)\s+on\s+my\s+plate\b|\bwhat\s+do\s+i\s+have\b/i';
        $subtasksPattern = '/\bsubtasks?\s+(of|for)\s+(?:task\s+)?#?(\d+)\b|\bsubtasks?\s+of\s+(.+?)(?:\?|$)/i';

        if (preg_match($listTasksPattern, $queryLower)) {
            return $this->formatRootTasksList($user);
        }

        if (preg_match($subtasksPattern, $query, $subtaskMatch)) {
            $taskId = isset($subtaskMatch[2]) && is_numeric($subtaskMatch[2]) ? (int) $subtaskMatch[2] : null;
            $taskTitle = isset($subtaskMatch[3]) ? trim($subtaskMatch[3]) : null;

            return $this->formatSubtasksList($user, $taskId, $taskTitle);
        }

        return $this->retrieveRelevantTasksContext($user, $query);
    }

    protected function formatRootTasksList(User $user): string
    {
        $tasks = Task::where('user_id', $user->id)
            ->whereNull('parent_task_id')
            ->with(['project', 'tags'])
            ->orderBy('updated_at', 'desc')
            ->get();

        if ($tasks->isEmpty()) {
            return 'The user has no tasks yet.';
        }

        $lines = ['Current tasks (root only):'];
        foreach ($tasks as $task) {
            $proj = $task->project ? " | Project: {$task->project->name}" : '';
            $tags = $task->tags->isNotEmpty() ? ' | Tags: '.$task->tags->pluck('name')->implode(', ') : '';
            $lines[] = "- [ID: {$task->id} | Status: {$task->status}] {$task->title}{$proj}{$tags}";
        }

        return implode("\n", $lines);
    }

    protected function formatSubtasksList(User $user, ?int $taskId, ?string $taskTitle): string
    {
        $parent = null;
        if ($taskId !== null) {
            $parent = Task::where('user_id', $user->id)->find($taskId);
        }
        if ($parent === null && $taskTitle !== null && $taskTitle !== '') {
            $parent = Task::where('user_id', $user->id)
                ->whereNull('parent_task_id')
                ->where('title', 'like', '%'.$taskTitle.'%')
                ->orderBy('updated_at', 'desc')
                ->first();
        }
        if ($parent === null) {
            return "Could not find that task. The user can say 'list my tasks' to see task IDs.";
        }

        $subtasks = $parent->subtasks()->with(['project', 'tags'])->orderBy('created_at')->get();
        if ($subtasks->isEmpty()) {
            return "Task \"{$parent->title}\" (ID: {$parent->id}) has no subtasks.";
        }

        $lines = ["Subtasks for \"{$parent->title}\" (ID: {$parent->id}):"];
        foreach ($subtasks as $task) {
            $lines[] = "- [ID: {$task->id} | Status: {$task->status}] {$task->title}";
        }

        return implode("\n", $lines);
    }

    protected function retrieveRelevantTasksContext(User $user, string $query): string
    {
        try {
            $queryEmbedding = Str::of($query)->toEmbeddings();
        } catch (\Exception $e) {
            \Log::error('Embedding failed: '.$e->getMessage());

            return 'No context available (Embedding error).';
        }

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->with('project')
            ->whereNotNull('embedding')
            ->whereVectorSimilarTo('embedding', $queryEmbedding, minSimilarity: 0.2)
            ->limit(10)
            ->get();

        if ($tasks->isEmpty()) {
            return 'No highly relevant tasks found based on semantic match.';
        }

        $context = '';
        foreach ($tasks as $task) {
            $proj = $task->project ? " | Project: {$task->project->name}" : '';
            $context .= "- [ID: {$task->id} | Status: {$task->status}]{$proj} {$task->title}\n";
            if ($task->description) {
                $context .= "  Desc: {$task->description}\n";
            }
        }

        return $context;
    }
}
