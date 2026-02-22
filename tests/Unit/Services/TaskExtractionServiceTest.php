<?php

namespace Tests\Unit\Services;

use App\Ai\Agents\TaskExtractionAgent;
use App\Models\Task;
use App\Models\User;
use App\Services\TaggingService;
use App\Services\TaskExtractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskExtractionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected TaskExtractionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TaskExtractionService(app(TaggingService::class));
    }

    public function test_extract_and_process_returns_null_when_action_is_none(): void
    {
        TaskExtractionAgent::fake([
            ['tasks' => [['action' => 'none']]],
        ]);

        $user = User::factory()->create();
        $conversation = $user->conversations()->create(['started_at' => now()]);
        $message = $conversation->messages()->create(['role' => 'user', 'content' => 'Hello']);

        $result = $this->service->extractAndProcess($user, $message, null);

        $this->assertNull($result);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_extract_and_process_creates_task_when_action_is_create(): void
    {
        TaskExtractionAgent::fake([
            [
                'tasks' => [
                    [
                        'action' => 'create',
                        'task_title' => 'Fix login bug',
                        'task_note' => 'Due Friday',
                        'status' => 'pending',
                        'project' => 'Website',
                        'tags' => ['urgent'],
                    ],
                ],
            ],
        ]);

        $user = User::factory()->create();
        $conversation = $user->conversations()->create(['started_at' => now()]);
        $message = $conversation->messages()->create(['role' => 'user', 'content' => 'Add task fix login for Website']);

        $result = $this->service->extractAndProcess($user, $message, null);

        $this->assertInstanceOf(Task::class, $result);
        $this->assertSame('Fix login bug', $result->title);
        $this->assertSame('Due Friday', $result->description);
        $this->assertSame('pending', $result->status);
        $this->assertSame($user->id, $result->user_id);
        $this->assertSame($message->id, $result->source_message_id);
        $this->assertNotNull($result->starts_at);
        $this->assertSame(now()->toDateString(), $result->starts_at->toDateString());
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['title' => 'Fix login bug', 'user_id' => $user->id]);
    }

    public function test_extract_and_process_uses_extracted_start_date_when_provided(): void
    {
        TaskExtractionAgent::fake([
            [
                'tasks' => [
                    [
                        'action' => 'create',
                        'task_title' => 'Review docs',
                        'task_note' => null,
                        'status' => 'pending',
                        'project' => null,
                        'tags' => [],
                        'start_date' => '2026-03-15',
                    ],
                ],
            ],
        ]);

        $user = User::factory()->create();
        $conversation = $user->conversations()->create(['started_at' => now()]);
        $message = $conversation->messages()->create(['role' => 'user', 'content' => 'Add task review docs for March 15']);

        $result = $this->service->extractAndProcess($user, $message, null);

        $this->assertInstanceOf(Task::class, $result);
        $this->assertSame('Review docs', $result->title);
        $this->assertSame('2026-03-15', $result->starts_at->toDateString());
    }

    public function test_extract_and_process_completes_task_when_action_is_complete(): void
    {
        $user = User::factory()->create();
        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Existing task',
            'status' => 'in_progress',
        ]);
        $conversation = $user->conversations()->create(['started_at' => now()]);
        $message = $conversation->messages()->create(['role' => 'user', 'content' => 'I finished the existing task']);

        $openTasksJson = json_encode([['id' => $task->id, 'title' => $task->title, 'project' => null, 'status' => $task->status]]);

        TaskExtractionAgent::fake([
            [
                'tasks' => [
                    [
                        'action' => 'complete',
                        'matched_task_id' => $task->id,
                        'task_note' => null,
                        'root_cause' => 'Null reference',
                        'resolution_summary' => 'Added null check',
                    ],
                ],
            ],
        ]);

        $result = $this->service->extractAndProcess($user, $message, $openTasksJson);

        $this->assertInstanceOf(Task::class, $result);
        $result->refresh();
        $this->assertSame('done', $result->status);
        $this->assertNotNull($result->completed_at);
        $this->assertDatabaseCount('task_updates', 1);
        $update = $result->updates()->first();
        $this->assertSame('Null reference', $update->root_cause);
        $this->assertSame('Added null check', $update->resolution_summary);
    }

    public function test_extract_and_process_handles_multiple_tasks_in_one_message(): void
    {
        TaskExtractionAgent::fake([
            [
                'tasks' => [
                    [
                        'action' => 'create',
                        'task_title' => 'Task one',
                        'task_note' => null,
                        'status' => 'pending',
                        'project' => null,
                        'tags' => [],
                    ],
                    [
                        'action' => 'create',
                        'task_title' => 'Task two',
                        'task_note' => null,
                        'status' => 'pending',
                        'project' => null,
                        'tags' => [],
                    ],
                ],
            ],
        ]);

        $user = User::factory()->create();
        $conversation = $user->conversations()->create(['started_at' => now()]);
        $message = $conversation->messages()->create(['role' => 'user', 'content' => 'Add task one and task two']);

        $result = $this->service->extractAndProcess($user, $message, null);

        $this->assertInstanceOf(Task::class, $result);
        $this->assertSame('Task two', $result->title);
        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseHas('tasks', ['title' => 'Task one', 'user_id' => $user->id]);
        $this->assertDatabaseHas('tasks', ['title' => 'Task two', 'user_id' => $user->id]);
    }
}
