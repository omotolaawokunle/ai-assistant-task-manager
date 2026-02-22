<?php

namespace Tests\Feature;

use App\Ai\Agents\TaskAssistantAgent;
use App\Ai\Agents\TaskExtractionAgent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_post_to_chat(): void
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'Hello',
        ]);

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_send_message_and_receives_stream(): void
    {
        TaskAssistantAgent::fake([
            'I created the task "Fix the bug" for you.',
        ]);
        TaskExtractionAgent::fake([
            [
                'tasks' => [
                    [
                        'action' => 'create',
                        'task_title' => 'Fix the bug',
                        'task_note' => null,
                        'status' => 'pending',
                        'project' => null,
                        'tags' => [],
                    ],
                ],
            ],
        ]);
        Embeddings::fake();

        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/api/chat', [
            'message' => 'Add task fix the bug',
        ], [
            'Accept' => 'text/event-stream',
        ]);

        $response->assertStatus(200);
        $response->streamedContent();
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('messages', 2);
        $conversation = Conversation::where('user_id', $user->id)->first();
        $this->assertNotNull($conversation);
        $this->assertSame(2, $conversation->messages()->count());
        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Fix the bug',
        ]);
    }

    public function test_chat_creates_conversation_and_messages_without_task_extraction(): void
    {
        TaskAssistantAgent::fake([
            'Here are your tasks: nothing yet.',
        ]);
        TaskExtractionAgent::fake([
            ['tasks' => [['action' => 'none']]],
        ]);
        Embeddings::fake();

        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/api/chat', [
            'message' => 'List my tasks',
        ], [
            'Accept' => 'text/event-stream',
        ]);

        $response->assertStatus(200);
        $response->streamedContent();
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('messages', 2);
        $this->assertDatabaseCount('tasks', 0);
    }
}
