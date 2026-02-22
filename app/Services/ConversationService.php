<?php

namespace App\Services;

use App\Ai\Agents\TaskAssistantAgent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ConversationService
{
    /**
     * Get or create active conversation, retrieve context from pgvector, and stream response.
     */
    /**
     * Get or create active conversation, retrieve context from pgvector, and stream response.
     */
    public function handleMessage(User $user, ?Conversation $conversation, string $userMessageText)
    {
        if (!$conversation) {
            $conversation = Conversation::create([
                'user_id' => $user->id,
                'started_at' => now(),
            ]);
        }

        // 1. Save User Message
        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $userMessageText,
        ]);

        // 2. Vector Search Context (RAG)
        $relevantTasksText = $this->retrieveRelevantTasksContext($user, $userMessageText);

        // 3. Prepare AI Assistant
        $agent = new TaskAssistantAgent($user, $relevantTasksText);

        $callback = function($response) use ($user, $userMessage, $conversation) {
            // Update agent conversation ID if it was newly created
            if (!$conversation->agent_conversation_id && isset($response->conversationId)) {
                $conversation->update(['agent_conversation_id' => $response->conversationId]);
            }

            $fullResponseText = $response->text;
            
            $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $fullResponseText,
            ]);

            // Run extraction
            $openTasks = $user->tasks()->where('status', '!=', 'done')->get()->toJson();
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

    protected function retrieveRelevantTasksContext(User $user, string $query): string
    {
        try {
            $queryEmbedding = Str::of($query)->toEmbeddings();
        } catch (\Exception $e) {
            \Log::error('Embedding failed: ' . $e->getMessage());
            return "No context available (Embedding error).";
        }

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereNotNull('embedding')
            ->whereVectorSimilarTo('embedding', $queryEmbedding, minSimilarity: 0.2)
            ->limit(10)
            ->get();

        if ($tasks->isEmpty()) {
            return "No highly relevant tasks found based on semantic match.";
        }

        $context = "";
        foreach ($tasks as $task) {
            $context .= "- [ID: {$task->id} | Status: {$task->status}] {$task->title}\n";
            if ($task->description) {
                $context .= "  Desc: {$task->description}\n";
            }
        }

        return $context;
    }
}
